import { useEffect, useMemo, useState } from "react";

import {
  CalendarDays,
  Check,
  CircleAlert,
  Eye,
  FileText,
  LoaderCircle,
  RefreshCw,
  Search,
  X,
} from "lucide-react";

import { useQuery } from "@tanstack/react-query";

import { getBranches } from "../api/branchesApi";
import {
  getSaleDocument,
  getSaleDocuments,
} from "../api/operationsApi";
import type {
  DocumentType,
  SaleDocument,
} from "../api/operationsApi";
import ReceiptPrint from "../components/ReceiptPrint";
import { apiErrorMessage } from "../utils/apiError";
import { formatDateTime, formatMoney } from "../utils/format";

import "./SaleDocumentsPage.css";

type TypeFilter = "ALL" | DocumentType;

function todayIso(): string {
  const now = new Date();
  const local = new Date(now.getTime() - now.getTimezoneOffset() * 60000);
  return local.toISOString().slice(0, 10);
}

function SaleDocumentsPage() {
  const [branchId, setBranchId] = useState<number | null>(null);
  const [typeFilter, setTypeFilter] = useState<TypeFilter>("ALL");
  const [searchInput, setSearchInput] = useState("");
  const [search, setSearch] = useState("");
  const [dateFrom, setDateFrom] = useState(todayIso());
  const [dateTo, setDateTo] = useState(todayIso());
  const [page, setPage] = useState(1);
  const [selectedDocument, setSelectedDocument] = useState<SaleDocument | null>(null);

  useEffect(() => {
    document.title = "Comprobantes | Restaurante Pro";
  }, []);

  useEffect(() => {
    const timeout = window.setTimeout(() => {
      setSearch(searchInput.trim());
      setPage(1);
    }, 350);

    return () => window.clearTimeout(timeout);
  }, [searchInput]);

  const branchesQuery = useQuery({
    queryKey: ["branches", "documents"],
    queryFn: () => getBranches({ is_active: true, per_page: 100 }),
  });

  const branches = branchesQuery.data?.data ?? [];

  useEffect(() => {
    if (branchId === null && branches.length > 0) {
      setBranchId((branches.find((branch) => branch.is_main) ?? branches[0]).id);
    }
  }, [branchId, branches]);

  const queryParams = useMemo(
    () => ({
      branch_id: branchId ?? undefined,
      document_type: typeFilter === "ALL" ? undefined : typeFilter,
      search: search || undefined,
      date_from: dateFrom || undefined,
      date_to: dateTo || undefined,
      page,
    }),
    [branchId, dateFrom, dateTo, page, search, typeFilter],
  );

  const documentsQuery = useQuery({
    queryKey: ["sale-documents", queryParams],
    queryFn: () => getSaleDocuments(queryParams),
    enabled: branchId !== null,
  });

  const documents = documentsQuery.data?.data ?? [];
  const meta = documentsQuery.data?.meta;

  const detailQuery = useQuery({
    queryKey: ["sale-document", selectedDocument?.id],
    queryFn: () => getSaleDocument(selectedDocument?.id as number),
    enabled: selectedDocument !== null,
  });

  const detailedDocument = detailQuery.data?.data ?? selectedDocument;

  const total = documents.reduce((sum, document) => sum + document.total, 0);

  return (
    <section className="op-page documents-page">
      <header className="op-page-header">
        <div>
          <span className="op-page-header__eyebrow">Historial de ventas</span>
          <h1>Comprobantes</h1>
          <p>
            Consulta tickets, boletas y facturas emitidas, revisa el detalle e imprime una copia.
          </p>
        </div>

        <button
          type="button"
          className="op-secondary"
          onClick={() => void documentsQuery.refetch()}
        >
          <RefreshCw
            size={17}
            className={documentsQuery.isFetching ? "op-spinner" : ""}
          />
          Actualizar
        </button>
      </header>

      <section className="documents-summary">
        <article>
          <FileText size={22} />
          <div><span>Comprobantes</span><strong>{meta?.total ?? documents.length}</strong></div>
        </article>
        <article>
          <Check size={22} />
          <div><span>Total de la página</span><strong>{formatMoney(total)}</strong></div>
        </article>
        <article>
          <CalendarDays size={22} />
          <div><span>Rango consultado</span><strong>{dateFrom} / {dateTo}</strong></div>
        </article>
      </section>

      <div className="op-toolbar documents-toolbar">
        <select
          className="op-select"
          value={branchId ?? ""}
          onChange={(event) => {
            setBranchId(Number(event.target.value));
            setPage(1);
          }}
        >
          {branches.map((branch) => (
            <option key={branch.id} value={branch.id}>{branch.name}</option>
          ))}
        </select>

        <div className="op-search">
          <Search size={17} />
          <input
            value={searchInput}
            onChange={(event) => setSearchInput(event.target.value)}
            placeholder="Serie, cliente o documento"
          />
        </div>

        <input
          className="op-input"
          type="date"
          value={dateFrom}
          onChange={(event) => {
            setDateFrom(event.target.value);
            setPage(1);
          }}
        />

        <input
          className="op-input"
          type="date"
          value={dateTo}
          onChange={(event) => {
            setDateTo(event.target.value);
            setPage(1);
          }}
        />
      </div>

      <div className="op-tabs documents-tabs">
        {(["ALL", "TICKET", "BOLETA", "FACTURA"] as TypeFilter[]).map((type) => (
          <button
            key={type}
            type="button"
            className={typeFilter === type ? "active" : ""}
            onClick={() => {
              setTypeFilter(type);
              setPage(1);
            }}
          >
            {type === "ALL" ? "Todos" : type === "TICKET" ? "Tickets" : type === "BOLETA" ? "Boletas" : "Facturas"}
          </button>
        ))}
      </div>

      {documentsQuery.isLoading && (
        <div className="op-loading">
          <LoaderCircle size={30} className="op-spinner" />
          <strong>Cargando comprobantes...</strong>
        </div>
      )}

      {documentsQuery.isError && (
        <div className="op-empty">
          <CircleAlert size={44} />
          <strong>No se pudieron cargar los comprobantes</strong>
          <p>{apiErrorMessage(documentsQuery.error)}</p>
        </div>
      )}

      {!documentsQuery.isLoading && !documentsQuery.isError && documents.length === 0 && (
        <div className="op-empty">
          <FileText size={44} />
          <strong>No encontramos comprobantes</strong>
          <p>Cambia el rango de fechas o los filtros para ampliar la búsqueda.</p>
        </div>
      )}

      {documents.length > 0 && (
        <section className="documents-table-card op-card">
          <div className="documents-table-wrap">
            <table className="documents-table">
              <thead>
                <tr>
                  <th>Comprobante</th>
                  <th>Fecha</th>
                  <th>Cliente</th>
                  <th>Documento</th>
                  <th>Estado</th>
                  <th>Total</th>
                  <th />
                </tr>
              </thead>
              <tbody>
                {documents.map((document) => (
                  <tr key={document.id}>
                    <td><strong>{document.full_number}</strong><span>{document.document_type}</span></td>
                    <td>{formatDateTime(document.issued_at)}</td>
                    <td>{document.customer_name}</td>
                    <td>{document.customer_document_number ?? "—"}</td>
                    <td><span className="op-badge op-badge--success">{document.status}</span></td>
                    <td><strong>{formatMoney(document.total)}</strong></td>
                    <td>
                      <button
                        type="button"
                        onClick={() => setSelectedDocument(document)}
                        title="Ver e imprimir"
                      >
                        <Eye size={17} />
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {meta && meta.last_page > 1 && (
            <footer className="documents-pagination">
              <span>Página {meta.current_page} de {meta.last_page}</span>
              <div>
                <button type="button" disabled={page <= 1} onClick={() => setPage((current) => current - 1)}>Anterior</button>
                <button type="button" disabled={page >= meta.last_page} onClick={() => setPage((current) => current + 1)}>Siguiente</button>
              </div>
            </footer>
          )}
        </section>
      )}

      {selectedDocument && (
        <div className="op-modal-backdrop documents-receipt-backdrop">
          <section className="op-modal op-modal--wide documents-receipt-modal">
            <header className="op-modal__header no-print">
              <div>
                <span>Vista del comprobante</span>
                <h2>{selectedDocument.full_number}</h2>
                <p>Revisa los datos antes de imprimir.</p>
              </div>
              <button type="button" className="op-modal__close" onClick={() => setSelectedDocument(null)}>
                <X size={20} />
              </button>
            </header>

            <div className="op-modal__body">
              {detailQuery.isLoading || !detailedDocument ? (
                <div className="op-loading"><LoaderCircle size={28} className="op-spinner" /><strong>Cargando detalle...</strong></div>
              ) : (
                <ReceiptPrint document={detailedDocument} onClose={() => setSelectedDocument(null)} />
              )}
            </div>
          </section>
        </div>
      )}
    </section>
  );
}

export default SaleDocumentsPage;
