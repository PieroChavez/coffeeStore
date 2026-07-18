import { Printer, X } from "lucide-react";

import type { SaleDocument } from "../api/operationsApi";
import { COMPANY_INFO } from "../config/company";
import { formatDateTime, formatMoney } from "../utils/format";

import "./ReceiptPrint.css";

type ReceiptPrintProps = {
  document: SaleDocument;
  onClose?: () => void;
  showActions?: boolean;
};

function documentTitle(type: SaleDocument["document_type"]): string {
  if (type === "BOLETA") {
    return "BOLETA DE VENTA";
  }

  if (type === "FACTURA") {
    return "FACTURA";
  }

  return "TICKET DE VENTA";
}

function ReceiptPrint({
  document,
  onClose,
  showActions = true,
}: ReceiptPrintProps) {
  function handlePrint(): void {
    window.print();
  }

  const table = document.table_session?.table;
  const room = document.table_session?.room;
  const waiter = document.table_session?.waiter;
  const payments = document.account?.payments ?? [];

  return (
    <div className="receipt-shell">
      {showActions && (
        <div className="receipt-actions no-print">
          {onClose && (
            <button
              type="button"
              className="op-secondary"
              onClick={onClose}
            >
              <X size={17} />
              Cerrar
            </button>
          )}

          <button
            type="button"
            className="op-primary"
            onClick={handlePrint}
          >
            <Printer size={17} />
            Imprimir
          </button>
        </div>
      )}

      <article className="receipt-print" id="receipt-print-area">
        <header className="receipt-print__header">
          <strong>{COMPANY_INFO.tradeName}</strong>
          <h1>{COMPANY_INFO.legalName}</h1>
          <p>RUC: {COMPANY_INFO.ruc}</p>
          <p>{COMPANY_INFO.address}</p>
          <p>
            {COMPANY_INFO.district} - {COMPANY_INFO.province} - {COMPANY_INFO.department}
          </p>
          <p>Tel.: {COMPANY_INFO.phone}</p>
          <p>{COMPANY_INFO.email}</p>
        </header>

        <div className="receipt-print__divider" />

        <section className="receipt-print__document">
          <strong>{documentTitle(document.document_type)}</strong>
          <span>{document.full_number}</span>
        </section>

        <div className="receipt-print__divider" />

        <section className="receipt-print__meta">
          <p>
            <span>Fecha:</span>
            <strong>{formatDateTime(document.issued_at)}</strong>
          </p>
          <p>
            <span>Moneda:</span>
            <strong>Soles</strong>
          </p>
          {room && table && (
            <p>
              <span>Mesa:</span>
              <strong>{room.name} / {table.name}</strong>
            </p>
          )}
          {waiter && (
            <p>
              <span>Atendido por:</span>
              <strong>{waiter.name}</strong>
            </p>
          )}
        </section>

        <div className="receipt-print__divider" />

        <section className="receipt-print__customer">
          <p>
            <span>Cliente:</span>
            <strong>{document.customer_name}</strong>
          </p>
          {document.customer_document_number && (
            <p>
              <span>{document.customer_document_type}:</span>
              <strong>{document.customer_document_number}</strong>
            </p>
          )}
          {document.customer_address && (
            <p>
              <span>Dirección:</span>
              <strong>{document.customer_address}</strong>
            </p>
          )}
        </section>

        <div className="receipt-print__divider" />

        <section className="receipt-print__items">
          <div className="receipt-print__item receipt-print__item--head">
            <span>Cant.</span>
            <span>Descripción</span>
            <span>Total</span>
          </div>

          {(document.items ?? []).map((item) => (
            <div
              key={item.id}
              className="receipt-print__item"
            >
              <span>{item.quantity}</span>
              <div>
                <strong>{item.description}</strong>
                <small>{formatMoney(item.unit_price)} c/u</small>
              </div>
              <span>{formatMoney(item.total)}</span>
            </div>
          ))}
        </section>

        <div className="receipt-print__divider" />

        <section className="receipt-print__totals">
          <p>
            <span>Op. gravada:</span>
            <strong>{formatMoney(document.subtotal)}</strong>
          </p>
          <p>
            <span>IGV:</span>
            <strong>{formatMoney(document.tax_amount)}</strong>
          </p>
          {document.discount_amount > 0 && (
            <p>
              <span>Descuento:</span>
              <strong>-{formatMoney(document.discount_amount)}</strong>
            </p>
          )}
          <p className="receipt-print__total">
            <span>TOTAL:</span>
            <strong>{formatMoney(document.total)}</strong>
          </p>
        </section>

        {payments.length > 0 && (
          <>
            <div className="receipt-print__divider" />
            <section className="receipt-print__payments">
              <strong>Forma de pago</strong>
              {payments.map((payment) => (
                <p key={payment.id}>
                  <span>{payment.method?.name ?? "Pago"}</span>
                  <span>{formatMoney(payment.amount)}</span>
                </p>
              ))}
              {payments.reduce(
                (total, payment) => total + payment.change_amount,
                0,
              ) > 0 && (
                <p>
                  <span>Vuelto</span>
                  <span>
                    {formatMoney(
                      payments.reduce(
                        (total, payment) => total + payment.change_amount,
                        0,
                      ),
                    )}
                  </span>
                </p>
              )}
            </section>
          </>
        )}

        <div className="receipt-print__divider" />

        <footer className="receipt-print__footer">
          <strong>¡Gracias por su preferencia!</strong>
          <p>Documento generado por Restaurante Pro</p>
          {document.document_type !== "TICKET" &&
            document.sunat_status === "PENDING_INTEGRATION" && (
              <p className="receipt-print__warning">
                Documento interno pendiente de integración electrónica con SUNAT.
              </p>
            )}
        </footer>
      </article>
    </div>
  );
}

export default ReceiptPrint;
