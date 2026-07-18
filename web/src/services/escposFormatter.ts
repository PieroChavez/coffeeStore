import type {
  PreparationPayloadItem,
  PreBillPayloadItem,
  PrintJob,
  PrintPayload,
  SalePayloadItem,
} from "../api/printingApi";
import type { LocalPrintingSettings } from "./printingSettings";

const ESC = "\x1B";
const GS = "\x1D";

const INIT = `${ESC}@`;
const ALIGN_LEFT = `${ESC}a\x00`;
const ALIGN_CENTER = `${ESC}a\x01`;
const BOLD_ON = `${ESC}E\x01`;
const BOLD_OFF = `${ESC}E\x00`;
const DOUBLE_ON = `${GS}!\x11`;
const NORMAL_SIZE = `${GS}!\x00`;
const CUT_PARTIAL = `${GS}V\x42\x00`;
const OPEN_DRAWER = `${ESC}p\x00\x19\xFA`;

function widthForPaper(widthMm: number): number {
  return widthMm <= 58 ? 32 : 48;
}

function clean(value: unknown): string {
  return String(value ?? "")
    .replace(/\r/g, "")
    .replace(/[\t\u0000-\u0008\u000B\u000C\u000E-\u001F\u007F]/g, " ")
    .trim();
}

function line(char: string, width: number): string {
  return char.repeat(width).slice(0, width);
}

function center(value: string, width: number): string {
  const text = clean(value).slice(0, width);
  const left = Math.max(0, Math.floor((width - text.length) / 2));
  return `${" ".repeat(left)}${text}`;
}

function pair(leftValue: string, rightValue: string, width: number): string {
  const left = clean(leftValue);
  const rightText = clean(rightValue);
  const availableLeft = Math.max(1, width - rightText.length - 1);
  const leftText = left.slice(0, availableLeft);
  const spaces = Math.max(1, width - leftText.length - rightText.length);
  return `${leftText}${" ".repeat(spaces)}${rightText}`;
}

function wrap(value: unknown, width: number): string[] {
  const source = clean(value);

  if (!source) {
    return [];
  }

  const result: string[] = [];
  const paragraphs = source.split(/\n+/);

  for (const paragraph of paragraphs) {
    const words = paragraph.split(/\s+/).filter(Boolean);
    let current = "";

    for (const word of words) {
      if (word.length > width) {
        if (current) {
          result.push(current);
          current = "";
        }

        for (let index = 0; index < word.length; index += width) {
          result.push(word.slice(index, index + width));
        }

        continue;
      }

      const candidate = current ? `${current} ${word}` : word;

      if (candidate.length <= width) {
        current = candidate;
      } else {
        result.push(current);
        current = word;
      }
    }

    if (current) {
      result.push(current);
    }
  }

  return result;
}

function formatDateTime(value: string | null | undefined): string {
  if (!value) {
    return "-";
  }

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return clean(value);
  }

  return new Intl.DateTimeFormat("es-PE", {
    day: "2-digit",
    month: "2-digit",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
    hour12: false,
  }).format(date);
}

function money(value: number | null | undefined): string {
  return `S/ ${Number(value ?? 0).toFixed(2)}`;
}

function quantity(value: number): string {
  return Number.isInteger(value) ? String(value) : value.toFixed(2);
}

function codePageCommand(encoding: LocalPrintingSettings["encoding"]): string {
  return encoding === "Cp850" ? `${ESC}t\x02` : `${ESC}t\x10`;
}

function issuerHeader(payload: PrintPayload, width: number): string[] {
  const issuer = payload.issuer;

  if (!issuer) {
    return [];
  }

  const output: string[] = [];
  const name = issuer.legal_name || issuer.branch_name || "FLOR Y CANELA";

  output.push(BOLD_ON, center(name, width), "\n", BOLD_OFF);

  if (issuer.ruc) {
    output.push(center(`RUC: ${issuer.ruc}`, width), "\n");
  }

  if (issuer.address) {
    for (const row of wrap(issuer.address, width)) {
      output.push(center(row, width), "\n");
    }
  }

  const location = [issuer.district, issuer.province, issuer.department]
    .filter(Boolean)
    .join(" - ");

  if (location) {
    for (const row of wrap(location, width)) {
      output.push(center(row, width), "\n");
    }
  }

  if (issuer.phone) {
    output.push(center(`Tel: ${issuer.phone}`, width), "\n");
  }

  if (issuer.email) {
    output.push(center(issuer.email, width), "\n");
  }

  return output;
}

function tableLabel(payload: PrintPayload): string {
  return clean(payload.table?.name || payload.table?.code || "SIN MESA");
}

function preparationData(payload: PrintPayload, width: number): string[] {
  const output: string[] = [];
  const items = (payload.items ?? []) as PreparationPayloadItem[];

  output.push(ALIGN_CENTER, BOLD_ON, DOUBLE_ON);
  output.push(center(payload.title || "COMANDA", Math.floor(width / 2)), "\n");
  output.push(NORMAL_SIZE, BOLD_OFF, ALIGN_LEFT);
  output.push(line("=", width), "\n");
  output.push(BOLD_ON, pair("MESA", tableLabel(payload), width), "\n", BOLD_OFF);

  if (payload.table?.room) {
    output.push(pair("SALON", payload.table.room, width), "\n");
  }

  if (payload.command?.number !== undefined) {
    output.push(pair("COMANDA", `#${payload.command.number}`, width), "\n");
  }

  output.push(
    pair(
      "HORA",
      formatDateTime(payload.command?.sent_at || payload.generated_at),
      width,
    ),
    "\n",
  );

  if (payload.waiter?.name) {
    output.push(pair("MOZO", payload.waiter.name, width), "\n");
  }

  if (payload.table?.guest_count) {
    output.push(pair("PERSONAS", String(payload.table.guest_count), width), "\n");
  }

  output.push(line("-", width), "\n");

  for (const item of items) {
    const prefix = `${quantity(item.quantity)} x `;
    const available = Math.max(10, width - prefix.length);
    const nameLines = wrap(item.name, available);

    output.push(BOLD_ON);
    output.push(`${prefix}${nameLines[0] ?? clean(item.name)}\n`);

    for (const continuation of nameLines.slice(1)) {
      output.push(`${" ".repeat(prefix.length)}${continuation}\n`);
    }

    output.push(BOLD_OFF);

    if (item.notes) {
      for (const note of wrap(`OBS: ${item.notes}`, width - 2)) {
        output.push(`  ${note}\n`);
      }
    }

    output.push("\n");
  }

  if (payload.command?.notes) {
    output.push(line("-", width), "\n", BOLD_ON, "OBSERVACION GENERAL\n", BOLD_OFF);

    for (const note of wrap(payload.command.notes, width)) {
      output.push(`${note}\n`);
    }
  }

  output.push(line("=", width), "\n");

  for (const footerLine of payload.footer ?? []) {
    for (const row of wrap(footerLine, width)) {
      output.push(center(row, width), "\n");
    }
  }

  return output;
}

function dispatchData(payload: PrintPayload, width: number): string[] {
  const output: string[] = [];
  const items = (payload.items ?? []) as PreparationPayloadItem[];

  output.push(ALIGN_CENTER, BOLD_ON, DOUBLE_ON);
  output.push(center("PEDIDO LISTO", Math.floor(width / 2)), "\n");
  output.push(NORMAL_SIZE, BOLD_OFF);
  output.push(center("PARA DESPACHO", width), "\n", ALIGN_LEFT);
  output.push(line("=", width), "\n");
  output.push(BOLD_ON, pair("MESA", tableLabel(payload), width), "\n", BOLD_OFF);
  output.push(pair("COMANDA", `#${payload.command?.number ?? "-"}`, width), "\n");
  output.push(pair("MOZO", payload.waiter?.name ?? "Sin asignar", width), "\n");
  output.push(pair("HORA", formatDateTime(payload.generated_at), width), "\n");
  output.push(line("-", width), "\n");

  for (const item of items) {
    const station = item.station ? ` [${clean(item.station)}]` : "";
    const label = `${quantity(item.quantity)} x ${clean(item.name)}${station}`;

    for (const row of wrap(label, width)) {
      output.push(`${row}\n`);
    }

    if (item.notes) {
      for (const row of wrap(`OBS: ${item.notes}`, width - 2)) {
        output.push(`  ${row}\n`);
      }
    }
  }

  output.push(line("=", width), "\n");

  for (const footerLine of payload.footer ?? []) {
    output.push(BOLD_ON, center(footerLine, width), "\n", BOLD_OFF);
  }

  return output;
}


function preBillData(payload: PrintPayload, width: number): string[] {
  const output: string[] = [];
  const items = (payload.items ?? []) as PreBillPayloadItem[];

  output.push(ALIGN_CENTER, ...issuerHeader(payload, width));
  output.push(line("=", width), "\n", BOLD_ON, DOUBLE_ON);
  output.push(center("PRECUENTA", Math.floor(width / 2)), "\n");
  output.push(NORMAL_SIZE, BOLD_OFF);
  output.push(BOLD_ON, center("NO ES COMPROBANTE DE PAGO", width), "\n", BOLD_OFF);

  if (payload.pre_bill?.reference) {
    output.push(center(payload.pre_bill.reference, width), "\n");
  }

  output.push(ALIGN_LEFT, line("=", width), "\n");
  output.push(
    pair(
      "FECHA",
      formatDateTime(payload.pre_bill?.requested_at || payload.generated_at),
      width,
    ),
    "\n",
  );
  output.push(BOLD_ON, pair("MESA", tableLabel(payload), width), "\n", BOLD_OFF);

  if (payload.table?.room) {
    output.push(pair("SALON", payload.table.room, width), "\n");
  }

  if (payload.table?.waiter || payload.waiter?.name) {
    output.push(
      pair("MOZO", payload.table?.waiter || payload.waiter?.name || "-", width),
      "\n",
    );
  }

  if (payload.table?.guest_count) {
    output.push(pair("PERSONAS", String(payload.table.guest_count), width), "\n");
  }

  output.push(line("-", width), "\n");

  for (const item of items) {
    for (const row of wrap(item.description, width)) {
      output.push(`${row}\n`);
    }

    output.push(
      pair(
        `${quantity(item.quantity)} x ${money(item.unit_price)}`,
        money(item.total),
        width,
      ),
      "\n",
    );

    if (item.notes) {
      for (const row of wrap(`OBS: ${item.notes}`, width - 2)) {
        output.push(`  ${row}\n`);
      }
    }
  }

  output.push(line("-", width), "\n");

  if (Number(payload.totals?.discount_amount ?? 0) > 0) {
    output.push(
      pair("DESCUENTO", money(payload.totals?.discount_amount), width),
      "\n",
    );
  }

  output.push(BOLD_ON, DOUBLE_ON);
  output.push(
    pair("TOTAL", money(payload.totals?.total), Math.floor(width / 2)),
    "\n",
  );
  output.push(NORMAL_SIZE, BOLD_OFF);
  output.push(line("=", width), "\n", ALIGN_CENTER);

  for (const footerLine of payload.footer ?? []) {
    for (const row of wrap(footerLine, width)) {
      output.push(`${center(row, width)}\n`);
    }
  }

  output.push(ALIGN_LEFT);

  return output;
}

function saleDocumentData(payload: PrintPayload, width: number): string[] {
  const output: string[] = [];
  const items = (payload.items ?? []) as SalePayloadItem[];

  output.push(ALIGN_CENTER, ...issuerHeader(payload, width));
  output.push(line("=", width), "\n", BOLD_ON, DOUBLE_ON);
  output.push(center(payload.title || "COMPROBANTE", Math.floor(width / 2)), "\n");
  output.push(NORMAL_SIZE, BOLD_OFF);

  if (payload.document?.full_number) {
    output.push(center(payload.document.full_number, width), "\n");
  }

  output.push(ALIGN_LEFT, line("=", width), "\n");
  output.push(
    pair("FECHA", formatDateTime(payload.document?.issued_at), width),
    "\n",
  );

  if (payload.table?.name || payload.table?.code) {
    output.push(pair("MESA", tableLabel(payload), width), "\n");
  }

  if (payload.table?.waiter) {
    output.push(pair("MOZO", payload.table.waiter, width), "\n");
  }

  const customerName = clean(payload.customer?.name);

  if (customerName) {
    output.push(line("-", width), "\n");
    output.push(BOLD_ON, "CLIENTE\n", BOLD_OFF);

    for (const row of wrap(customerName, width)) {
      output.push(`${row}\n`);
    }

    const documentNumber = clean(payload.customer?.document_number);

    if (documentNumber) {
      output.push(
        `${clean(payload.customer?.document_type || "DOC")}: ${documentNumber}\n`,
      );
    }

    if (payload.customer?.address) {
      for (const row of wrap(payload.customer.address, width)) {
        output.push(`${row}\n`);
      }
    }
  }

  output.push(line("-", width), "\n");

  for (const item of items) {
    for (const row of wrap(item.description, width)) {
      output.push(`${row}\n`);
    }

    output.push(
      pair(
        `${quantity(item.quantity)} x ${money(item.unit_price)}`,
        money(item.total),
        width,
      ),
      "\n",
    );
  }

  output.push(line("-", width), "\n");

  if (Number(payload.totals?.discount_amount ?? 0) > 0) {
    output.push(
      pair("DESCUENTO", money(payload.totals?.discount_amount), width),
      "\n",
    );
  }

  output.push(pair("OP. GRAVADA", money(payload.totals?.subtotal), width), "\n");
  output.push(pair("IGV", money(payload.totals?.tax_amount), width), "\n");
  output.push(BOLD_ON, DOUBLE_ON);
  output.push(
    pair("TOTAL", money(payload.totals?.total), Math.floor(width / 2)),
    "\n",
  );
  output.push(NORMAL_SIZE, BOLD_OFF);

  if ((payload.payments ?? []).length > 0) {
    output.push(line("-", width), "\n", BOLD_ON, "PAGOS\n", BOLD_OFF);

    for (const payment of payload.payments ?? []) {
      output.push(
        pair(
          payment.method_name || payment.method_code || "PAGO",
          money(payment.amount),
          width,
        ),
        "\n",
      );

      if (payment.reference) {
        output.push(`Ref: ${clean(payment.reference)}\n`);
      }

      if (Number(payment.change_amount) > 0) {
        output.push(pair("VUELTO", money(payment.change_amount), width), "\n");
      }
    }
  }

  output.push(line("=", width), "\n", ALIGN_CENTER);

  for (const footerLine of payload.footer ?? []) {
    for (const row of wrap(footerLine, width)) {
      output.push(`${center(row, width)}\n`);
    }
  }

  output.push(ALIGN_LEFT);

  return output;
}

function testData(payload: PrintPayload, width: number): string[] {
  const output: string[] = [];

  output.push(ALIGN_CENTER, BOLD_ON, DOUBLE_ON);
  output.push(center("PRUEBA OK", Math.floor(width / 2)), "\n");
  output.push(NORMAL_SIZE, BOLD_OFF, line("=", width), "\n");

  for (const value of payload.lines ?? ["Conexión de impresión correcta."]) {
    for (const row of wrap(value, width)) {
      output.push(center(row, width), "\n");
    }
  }

  output.push(line("=", width), "\n");
  output.push(center(formatDateTime(payload.generated_at), width), "\n");
  output.push(ALIGN_LEFT);

  return output;
}

export function buildEscPosData(
  job: PrintJob,
  settings: LocalPrintingSettings,
): string[] {
  const payload = job.payload;
  const width = widthForPaper(settings.paperWidthMm || payload.paper_width_mm);
  const output: string[] = [INIT, codePageCommand(settings.encoding)];

  switch (payload.kind) {
    case "PREPARATION":
      output.push(...preparationData(payload, width));
      break;
    case "DISPATCH_SUMMARY":
      output.push(...dispatchData(payload, width));
      break;
    case "PRE_BILL":
      output.push(...preBillData(payload, width));
      break;
    case "SALE_DOCUMENT":
      output.push(...saleDocumentData(payload, width));
      break;
    case "TEST":
    default:
      output.push(...testData(payload, width));
      break;
  }

  output.push("\n\n\n");

  if (settings.openCashDrawer && payload.kind === "SALE_DOCUMENT") {
    output.push(OPEN_DRAWER);
  }

  if (settings.cutPaper) {
    output.push(CUT_PARTIAL);
  }

  return output;
}
