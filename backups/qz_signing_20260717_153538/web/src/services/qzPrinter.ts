import type { PrintJob } from "../api/printingApi";
import { buildEscPosData } from "./escposFormatter";
import type { LocalPrintingSettings } from "./printingSettings";

const QZ_SCRIPT_ID = "restaurante-pro-qz-tray";
const QZ_SCRIPT_URL = "/vendor/qz-tray.js";

let scriptPromise: Promise<QzTrayApi> | null = null;
let connectionPromise: Promise<void> | null = null;
let connectionReady = false;

function qzApi(): QzTrayApi {
  if (!window.qz) {
    throw new Error("La librería QZ Tray todavía no está disponible.");
  }

  return window.qz;
}

export function loadQzTrayScript(): Promise<QzTrayApi> {
  if (window.qz) {
    return Promise.resolve(window.qz);
  }

  if (scriptPromise) {
    return scriptPromise;
  }

  scriptPromise = new Promise<QzTrayApi>((resolve, reject) => {
    const existing = document.getElementById(
      QZ_SCRIPT_ID,
    ) as HTMLScriptElement | null;

    if (existing) {
      existing.addEventListener("load", () => {
        try {
          resolve(qzApi());
        } catch (error) {
          reject(error);
        }
      });

      existing.addEventListener("error", () => {
        reject(new Error("No se pudo cargar qz-tray.js."));
      });

      return;
    }

    const script = document.createElement("script");
    script.id = QZ_SCRIPT_ID;
    script.src = QZ_SCRIPT_URL;
    script.async = true;

    script.onload = () => {
      try {
        resolve(qzApi());
      } catch (error) {
        reject(error);
      }
    };

    script.onerror = () => {
      reject(
        new Error(
          "No se pudo cargar la integración local de QZ Tray.",
        ),
      );
    };

    document.head.appendChild(script);
  });

  return scriptPromise;
}

/**
 * Mantiene una única promesa de conexión para toda la aplicación.
 *
 * QZ considera activa una conexión que todavía está en estado CONNECTING.
 * Si varias partes del frontend intentan imprimir durante ese instante,
 * la conexión interna aún no tiene disponible sendData y se produce:
 * "qz.websocket.connection.sendData is not a function".
 *
 * Esta función evita ese problema haciendo que todas las llamadas esperen
 * la misma conexión completamente resuelta antes de buscar o imprimir.
 */
export async function connectQzTray(): Promise<void> {
  const qz = await loadQzTrayScript();

  if (connectionReady && qz.websocket.isActive()) {
    return;
  }

  if (connectionPromise) {
    return connectionPromise;
  }

  connectionPromise = (async (): Promise<void> => {
    connectionReady = false;

    /*
     * Puede quedar un WebSocket en CONNECTING por una recarga rápida,
     * React StrictMode o una conexión anterior incompleta. Lo cerramos
     * antes de iniciar una conexión limpia y totalmente esperable.
     */
    if (qz.websocket.isActive()) {
      try {
        await qz.websocket.disconnect();
      } catch {
        // Continuamos: el objetivo es iniciar una conexión limpia.
      }
    }

    await qz.websocket.connect({
      retries: 3,
      delay: 1,
    });

    connectionReady = true;
  })();

  try {
    await connectionPromise;
  } catch (error) {
    connectionReady = false;
    throw error;
  } finally {
    connectionPromise = null;
  }
}

export async function disconnectQzTray(): Promise<void> {
  const qz = await loadQzTrayScript();

  connectionReady = false;
  connectionPromise = null;

  if (qz.websocket.isActive()) {
    await qz.websocket.disconnect();
  }
}

export async function listLocalPrinters(): Promise<string[]> {
  await connectQzTray();

  const result = await qzApi().printers.find();

  if (Array.isArray(result)) {
    return result;
  }

  return result ? [result] : [];
}

export async function resolveLocalPrinter(
  requestedName: string,
): Promise<string> {
  await connectQzTray();

  const qz = qzApi();
  const trimmed = requestedName.trim();

  if (trimmed) {
    const result = await qz.printers.find(trimmed);

    if (typeof result === "string" && result) {
      return result;
    }

    if (Array.isArray(result) && result.length > 0) {
      const exact = result.find(
        (printer) =>
          printer.toLowerCase() === trimmed.toLowerCase(),
      );

      return exact ?? result[0];
    }
  }

  const defaultPrinter = await qz.printers.getDefault();

  if (!defaultPrinter) {
    throw new Error(
      "No se encontró ninguna impresora instalada en esta PC.",
    );
  }

  return defaultPrinter;
}

export function isQzConnected(): boolean {
  return Boolean(
    connectionReady && window.qz?.websocket.isActive(),
  );
}

export async function printJobWithQz(
  job: PrintJob,
  settings: LocalPrintingSettings,
): Promise<string> {
  const printer = await resolveLocalPrinter(
    settings.printerName,
  );

  const qz = qzApi();

  const config = qz.configs.create(printer, {
    encoding: settings.encoding,
    copies: Math.max(1, Number(job.copies || 1)),
    jobName: `RestaurantePro-${job.job_type}-${job.id}`,
  });

  const data = buildEscPosData(job, settings);

  await qz.print(config, data);

  return printer;
}

export async function printLocalTest(
  settings: LocalPrintingSettings,
): Promise<string> {
  const now = new Date().toISOString();

  const job: PrintJob = {
    id: 0,
    branch_id: 0,
    print_terminal_id: 0,
    table_session_id: null,
    dining_account_id: null,
    preparation_ticket_id: null,
    order_command_id: null,
    sale_document_id: null,
    job_type: "TEST",
    status: "CLAIMED",
    priority: 0,
    payload: {
      version: 1,
      kind: "TEST",
      title: "PRUEBA DE IMPRESIÓN",
      paper_width_mm: settings.paperWidthMm,
      lines: [
        "FLOR Y CANELA LOUNGE BAR S.A.C.",
        `Impresora local: ${
          settings.printerName || "Predeterminada"
        }`,
        "QZ Tray está conectado correctamente.",
      ],
      generated_at: now,
    },
    copies: 1,
    attempts: 0,
    max_attempts: 3,
    available_at: now,
    claim_token: "local-test",
    claimed_at: now,
    claimed_until: null,
    sent_at: null,
    failed_at: null,
    last_error: null,
    created_at: now,
    updated_at: now,
  };

  return printJobWithQz(job, settings);
}
