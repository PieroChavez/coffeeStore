import { useEffect, useMemo, useState } from "react";

import {
  CheckCircle2,
  CircleAlert,
  Clock3,
  FileText,
  LoaderCircle,
  MonitorCog,
  Printer,
  RefreshCw,
  RotateCcw,
  TestTube2,
  UserRound,
  Wifi,
  WifiOff,
} from "lucide-react";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";

import {
  createTerminalTestJob,
  getPrintJobs,
  getPrintTerminals,
  retryPrintJob,
} from "../api/printingApi";
import type { PrintJobStatus } from "../api/printingApi";
import { apiErrorMessage } from "../utils/apiError";

import "./PrintingAdminPage.css";

function formatDateTime(value: string | null | undefined): string {
  if (!value) return "—";
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return value;

  return new Intl.DateTimeFormat("es-PE", {
    day: "2-digit",
    month: "2-digit",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
    second: "2-digit",
    hour12: false,
  }).format(date);
}

function jobLabel(type: string): string {
  switch (type) {
    case "PREPARATION": return "Comanda";
    case "DISPATCH_SUMMARY": return "Resumen de despacho";
    case "PRE_BILL": return "Precuenta";
    case "SALE_DOCUMENT": return "Comprobante";
    case "TEST": return "Prueba";
    default: return type;
  }
}

function statusLabel(status: string): string {
  switch (status) {
    case "PENDING": return "Pendiente";
    case "CLAIMED": return "Reservado";
    case "SENT": return "Enviado";
    case "FAILED": return "Fallido";
    case "CANCELLED": return "Cancelado";
    default: return status;
  }
}

function PrintingAdminPage() {
  const queryClient = useQueryClient();
  const [status, setStatus] = useState<"ALL" | PrintJobStatus>("ALL");
  const [terminalId, setTerminalId] = useState<number | null>(null);
  const [notice, setNotice] = useState("");
  const [error, setError] = useState("");

  useEffect(() => {
    document.title = "Administración de impresión | Restaurante Pro";
  }, []);

  const terminalsQuery = useQuery({
    queryKey: ["print-terminals"],
    queryFn: getPrintTerminals,
    refetchInterval: 10000,
  });

  const terminals = terminalsQuery.data?.data ?? [];

  const jobsFilters = useMemo(
    () => ({
      print_terminal_id: terminalId ?? undefined,
      status: status === "ALL" ? undefined : status,
      per_page: 50,
    }),
    [status, terminalId],
  );

  const jobsQuery = useQuery({
    queryKey: ["print-jobs", jobsFilters],
    queryFn: () => getPrintJobs(jobsFilters),
    refetchInterval: 5000,
  });

  const jobs = jobsQuery.data?.data ?? [];

  const testMutation = useMutation({
    mutationFn: createTerminalTestJob,
    onSuccess: async (response) => {
      setNotice(response.message);
      setError("");
      await queryClient.invalidateQueries({ queryKey: ["print-jobs"] });
    },
    onError: (mutationError) => setError(apiErrorMessage(mutationError)),
  });

  const retryMutation = useMutation({
    mutationFn: retryPrintJob,
    onSuccess: async (response) => {
      setNotice(response.message);
      setError("");
      await queryClient.invalidateQueries({ queryKey: ["print-jobs"] });
    },
    onError: (mutationError) => setError(apiErrorMessage(mutationError)),
  });

  const online = terminals.filter((terminal) => terminal.is_online).length;
  const pending = terminals.reduce(
    (total, terminal) => total + Number(terminal.pending_jobs_count ?? 0),
    0,
  );

  return (
    <section className="op-page printing-admin-page">
      <header className="op-page-header">
        <div>
          <span className="op-page-header__eyebrow">Supervisión central</span>
          <h1>Impresoras y trabajos</h1>
          <p>
            Revisa el estado de Caja, Cocina y Barra, envía pruebas y reintenta
            trabajos fallidos sin tocar las comandas originales.
          </p>
        </div>

        <button
          type="button"
          className="op-secondary"
          onClick={() => {
            void terminalsQuery.refetch();
            void jobsQuery.refetch();
          }}
        >
          <RefreshCw
            size={17}
            className={terminalsQuery.isFetching || jobsQuery.isFetching ? "op-spinner" : ""}
          />
          Actualizar
        </button>
      </header>

      {(notice || error) && (
        <div className={`printing-admin-message ${error ? "printing-admin-message--error" : "printing-admin-message--success"}`}>
          {error ? <CircleAlert size={19} /> : <CheckCircle2 size={19} />}
          <span>{error || notice}</span>
        </div>
      )}

      <section className="printing-admin-summary">
        <article>
          <MonitorCog size={22} />
          <div><span>Terminales</span><strong>{terminals.length}</strong></div>
        </article>
        <article>
          <Wifi size={22} />
          <div><span>En línea</span><strong>{online}</strong></div>
        </article>
        <article>
          <Printer size={22} />
          <div><span>Pendientes / fallidos</span><strong>{pending}</strong></div>
        </article>
        <article>
          <FileText size={22} />
          <div><span>Trabajos mostrados</span><strong>{jobs.length}</strong></div>
        </article>
      </section>

      {terminalsQuery.isLoading ? (
        <div className="op-loading">
          <LoaderCircle size={28} className="op-spinner" />
          <strong>Cargando terminales...</strong>
        </div>
      ) : terminalsQuery.isError ? (
        <div className="op-empty">
          <CircleAlert size={42} />
          <strong>No se pudieron cargar las terminales</strong>
          <p>{apiErrorMessage(terminalsQuery.error)}</p>
        </div>
      ) : (
        <section className="printing-terminal-cards">
          {terminals.map((terminal) => (
            <article key={terminal.id} className="printing-terminal-card">
              <header>
                <div className={`printing-terminal-card__status ${terminal.is_online ? "online" : "offline"}`}>
                  {terminal.is_online ? <Wifi size={18} /> : <WifiOff size={18} />}
                </div>
                <div>
                  <strong>{terminal.name}</strong>
                  <span>{terminal.code}</span>
                </div>
                <span className={`printing-online-badge ${terminal.is_online ? "online" : "offline"}`}>
                  {terminal.is_online ? "En línea" : "Fuera de línea"}
                </span>
              </header>

              <div className="printing-terminal-card__details">
                <p><Printer size={16} /><span>{terminal.printer_name || "Sin impresora"}</span></p>
                <p><UserRound size={16} /><span>{terminal.assigned_user?.name || "Sin usuario"}</span></p>
                <p><Clock3 size={16} /><span>{formatDateTime(terminal.last_seen_at)}</span></p>
              </div>

              <footer>
                <div>
                  <span>Trabajos pendientes</span>
                  <strong>{terminal.pending_jobs_count ?? 0}</strong>
                </div>
                <button
                  type="button"
                  className="op-secondary"
                  onClick={() => testMutation.mutate(terminal.id)}
                  disabled={testMutation.isPending}
                >
                  <TestTube2 size={16} />
                  Probar
                </button>
              </footer>
            </article>
          ))}
        </section>
      )}

      <section className="printing-jobs-panel">
        <header>
          <div>
            <span>Cola histórica</span>
            <h2>Trabajos de impresión</h2>
          </div>

          <div className="printing-jobs-filters">
            <select
              value={terminalId ?? ""}
              onChange={(event) => setTerminalId(event.target.value ? Number(event.target.value) : null)}
            >
              <option value="">Todas las terminales</option>
              {terminals.map((terminal) => (
                <option key={terminal.id} value={terminal.id}>{terminal.name}</option>
              ))}
            </select>

            <select
              value={status}
              onChange={(event) => setStatus(event.target.value as "ALL" | PrintJobStatus)}
            >
              <option value="ALL">Todos los estados</option>
              <option value="PENDING">Pendientes</option>
              <option value="CLAIMED">Reservados</option>
              <option value="SENT">Enviados</option>
              <option value="FAILED">Fallidos</option>
              <option value="CANCELLED">Cancelados</option>
            </select>
          </div>
        </header>

        {jobsQuery.isLoading ? (
          <div className="op-loading">
            <LoaderCircle size={28} className="op-spinner" />
            <strong>Cargando trabajos...</strong>
          </div>
        ) : jobsQuery.isError ? (
          <div className="op-empty">
            <CircleAlert size={42} />
            <strong>No se pudieron cargar los trabajos</strong>
            <p>{apiErrorMessage(jobsQuery.error)}</p>
          </div>
        ) : jobs.length === 0 ? (
          <div className="op-empty">
            <Printer size={42} />
            <strong>No hay trabajos con estos filtros</strong>
          </div>
        ) : (
          <div className="printing-jobs-table-wrap">
            <table className="printing-jobs-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Terminal</th>
                  <th>Tipo</th>
                  <th>Estado</th>
                  <th>Intentos</th>
                  <th>Creado</th>
                  <th>Error</th>
                  <th />
                </tr>
              </thead>
              <tbody>
                {jobs.map((job) => (
                  <tr key={job.id}>
                    <td><strong>#{job.id}</strong></td>
                    <td>{job.terminal?.name ?? `Terminal ${job.print_terminal_id}`}</td>
                    <td>{jobLabel(job.job_type)}</td>
                    <td>
                      <span className={`printing-job-status printing-job-status--${job.status.toLowerCase()}`}>
                        {statusLabel(job.status)}
                      </span>
                    </td>
                    <td>{job.attempts} / {job.max_attempts}</td>
                    <td>{formatDateTime(job.created_at)}</td>
                    <td className="printing-job-error">{job.last_error || "—"}</td>
                    <td>
                      {(job.status === "FAILED" || job.status === "CANCELLED") && (
                        <button
                          type="button"
                          className="printing-retry-button"
                          onClick={() => retryMutation.mutate(job.id)}
                          disabled={retryMutation.isPending}
                          title="Reintentar trabajo"
                        >
                          <RotateCcw size={16} />
                        </button>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </section>
    </section>
  );
}

export default PrintingAdminPage;
