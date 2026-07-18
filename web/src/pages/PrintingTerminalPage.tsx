import { useEffect, useMemo, useState } from "react";

import {
  CheckCircle2,
  CircleAlert,
  Clock3,
  LoaderCircle,
  MonitorCog,
  PlugZap,
  Printer,
  RefreshCw,
  Save,
  Search,
  ShieldCheck,
  TestTube2,
  Wifi,
  WifiOff,
} from "lucide-react";

import { useAuthStore } from "../auth/useAuthStore";
import { usePrintAgent } from "../printing/PrintAgentProvider";
import type { LocalPrintingSettings } from "../services/printingSettings";

import "./PrintingTerminalPage.css";

function statusLabel(phase: ReturnType<typeof usePrintAgent>["phase"]): string {
  switch (phase) {
    case "READY":
      return "Lista para imprimir";
    case "PRINTING":
      return "Imprimiendo";
    case "STARTING":
      return "Iniciando";
    case "WAITING_QZ":
      return "Esperando QZ Tray";
    case "ERROR":
      return "Requiere atención";
    default:
      return "Desactivada";
  }
}

function formatDateTime(value: string | null | undefined): string {
  if (!value) return "Sin registro";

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

function PrintingTerminalPage() {
  const user = useAuthStore((state) => state.user);
  const agent = usePrintAgent();

  const [form, setForm] = useState<LocalPrintingSettings | null>(agent.settings);
  const [printers, setPrinters] = useState<string[]>([]);
  const [busy, setBusy] = useState<"" | "connect" | "discover" | "test" | "save">("");
  const [notice, setNotice] = useState("");
  const [error, setError] = useState("");

  useEffect(() => {
    document.title = "Terminal de impresión | Restaurante Pro";
  }, []);

  useEffect(() => {
    setForm(agent.settings);
  }, [agent.settings]);

  const phaseClass = useMemo(() => {
    if (agent.phase === "READY") return "printing-status--success";
    if (agent.phase === "PRINTING" || agent.phase === "STARTING") {
      return "printing-status--warning";
    }
    if (agent.phase === "DISABLED") return "printing-status--muted";
    return "printing-status--danger";
  }, [agent.phase]);

  function update<K extends keyof LocalPrintingSettings>(
    key: K,
    value: LocalPrintingSettings[K],
  ): void {
    setForm((current) => current ? { ...current, [key]: value } : current);
  }

  async function handleDiscover(): Promise<void> {
    setBusy("discover");
    setError("");
    setNotice("");

    try {
      const found = await agent.discoverPrinters();
      setPrinters(found);
      setNotice(
        found.length > 0
          ? `Se detectaron ${found.length} impresora(s) en esta computadora.`
          : "QZ Tray está conectado, pero no encontró impresoras.",
      );
    } catch (discoverError) {
      setError(discoverError instanceof Error ? discoverError.message : "No se pudieron detectar las impresoras.");
    } finally {
      setBusy("");
    }
  }

  async function handleConnect(): Promise<void> {
    setBusy("connect");
    setError("");
    setNotice("");

    try {
      if (form) {
        agent.saveSettings(form);
      }
      await agent.reconnect(form ?? undefined);
      await agent.refreshTerminal(form?.terminalToken);
      setNotice("Terminal, QZ Tray e impresora conectados correctamente.");
    } catch (connectError) {
      setError(connectError instanceof Error ? connectError.message : "No se pudo conectar la terminal.");
    } finally {
      setBusy("");
    }
  }

  async function handleTest(): Promise<void> {
    if (!form) return;

    agent.saveSettings(form);
    setBusy("test");
    setError("");
    setNotice("");

    try {
      const printer = await agent.printTest(form);
      setNotice(`La prueba fue enviada a ${printer}.`);
    } catch (testError) {
      setError(testError instanceof Error ? testError.message : "No se pudo imprimir la prueba.");
    } finally {
      setBusy("");
    }
  }

  function handleSave(): void {
    if (!form) return;

    setBusy("save");
    setError("");
    agent.saveSettings({
      ...form,
      terminalToken: form.terminalToken.trim(),
      printerName: form.printerName.trim() || "Basic 200",
      pollIntervalMs: Math.min(10000, Math.max(1000, Number(form.pollIntervalMs))),
    });
    setNotice("Configuración guardada en esta computadora.");
    window.setTimeout(() => setBusy(""), 250);
  }

  if (!form) {
    return (
      <section className="op-page printing-terminal-page">
        <div className="op-empty">
          <CircleAlert size={42} />
          <strong>Este usuario no tiene acceso a impresión</strong>
          <p>Inicia sesión con Caja, Cocina, Barra o un administrador.</p>
        </div>
      </section>
    );
  }

  return (
    <section className="op-page printing-terminal-page">
      <header className="op-page-header">
        <div>
          <span className="op-page-header__eyebrow">Impresión automática local</span>
          <h1>Terminal de impresión</h1>
          <p>
            Esta pantalla configura la impresora conectada físicamente a esta PC.
            El agente continúa trabajando aunque navegues a Cocina, Barra o Caja.
          </p>
        </div>

        <button
          type="button"
          className="op-secondary"
          onClick={() => void handleConnect()}
          disabled={busy !== ""}
        >
          {busy === "connect" ? (
            <LoaderCircle size={17} className="op-spinner" />
          ) : (
            <RefreshCw size={17} />
          )}
          Reconectar
        </button>
      </header>

      {(notice || error || agent.lastError) && (
        <div className={`printing-message ${error || agent.lastError ? "printing-message--error" : "printing-message--success"}`}>
          {error || agent.lastError ? <CircleAlert size={19} /> : <CheckCircle2 size={19} />}
          <span>{error || agent.lastError || notice}</span>
        </div>
      )}

      <section className="printing-status-grid">
        <article className={`printing-status ${phaseClass}`}>
          <div className="printing-status__icon"><PlugZap size={23} /></div>
          <div>
            <span>Agente automático</span>
            <strong>{statusLabel(agent.phase)}</strong>
            <small>{agent.isLeaderTab ? "Esta pestaña controla la cola" : "Otra pestaña de esta PC controla la cola"}</small>
          </div>
        </article>

        <article className={`printing-status ${agent.qzConnected ? "printing-status--success" : "printing-status--danger"}`}>
          <div className="printing-status__icon">{agent.qzConnected ? <Wifi size={23} /> : <WifiOff size={23} />}</div>
          <div>
            <span>QZ Tray</span>
            <strong>{agent.qzConnected ? "Conectado" : "Desconectado"}</strong>
            <small>Servicio local de impresión directa</small>
          </div>
        </article>

        <article className={`printing-status ${agent.printerResolved ? "printing-status--success" : "printing-status--warning"}`}>
          <div className="printing-status__icon"><Printer size={23} /></div>
          <div>
            <span>Impresora local</span>
            <strong>{agent.printerResolved ?? form.printerName}</strong>
            <small>Papel térmico de {form.paperWidthMm} mm</small>
          </div>
        </article>

        <article className={`printing-status ${agent.terminal ? "printing-status--success" : "printing-status--warning"}`}>
          <div className="printing-status__icon"><MonitorCog size={23} /></div>
          <div>
            <span>Terminal API</span>
            <strong>{agent.terminal?.name ?? "Sin validar"}</strong>
            <small>{agent.terminal?.code ?? user?.email ?? user?.username}</small>
          </div>
        </article>
      </section>

      <div className="printing-layout">
        <section className="printing-panel">
          <header>
            <div>
              <span>Configuración de esta PC</span>
              <h2>Conexión local</h2>
            </div>
            <ShieldCheck size={24} />
          </header>

          <div className="printing-form-grid">
            <label className="printing-field printing-field--full">
              <span>Token de terminal</span>
              <input
                type="password"
                value={form.terminalToken}
                onChange={(event) => update("terminalToken", event.target.value)}
                placeholder="Token asignado a Caja, Cocina o Barra"
                autoComplete="off"
              />
              <small>Se guarda únicamente en el navegador de esta computadora.</small>
            </label>

            <label className="printing-field printing-field--full">
              <span>Impresora instalada en Windows</span>
              <div className="printing-printer-input">
                <select
                  value={form.printerName}
                  onChange={(event) => update("printerName", event.target.value)}
                >
                  <option value={form.printerName}>{form.printerName || "Basic 200"}</option>
                  {printers
                    .filter((printer) => printer !== form.printerName)
                    .map((printer) => (
                      <option key={printer} value={printer}>{printer}</option>
                    ))}
                </select>
                <button
                  type="button"
                  className="op-secondary"
                  onClick={() => void handleDiscover()}
                  disabled={busy !== ""}
                >
                  {busy === "discover" ? <LoaderCircle size={17} className="op-spinner" /> : <Search size={17} />}
                  Detectar
                </button>
              </div>
            </label>

            <label className="printing-field">
              <span>Ancho de papel</span>
              <select
                value={form.paperWidthMm}
                onChange={(event) => update("paperWidthMm", Number(event.target.value) === 58 ? 58 : 80)}
              >
                <option value={80}>80 mm</option>
                <option value={58}>58 mm</option>
              </select>
            </label>

            <label className="printing-field">
              <span>Codificación</span>
              <select
                value={form.encoding}
                onChange={(event) => update("encoding", event.target.value === "Cp850" ? "Cp850" : "Cp1252")}
              >
                <option value="Cp1252">Cp1252 — Español</option>
                <option value="Cp850">Cp850 — Alternativa</option>
              </select>
            </label>

            <label className="printing-field">
              <span>Consulta de comandas</span>
              <select
                value={form.pollIntervalMs}
                onChange={(event) => update("pollIntervalMs", Number(event.target.value))}
              >
                <option value={1000}>Cada 1 segundo</option>
                <option value={1500}>Cada 1.5 segundos</option>
                <option value={2000}>Cada 2 segundos</option>
                <option value={3000}>Cada 3 segundos</option>
              </select>
            </label>

            <div className="printing-switches">
              <label>
                <input
                  type="checkbox"
                  checked={form.enabled}
                  onChange={(event) => update("enabled", event.target.checked)}
                />
                <span><strong>Impresión automática</strong><small>Recoge comandas sin pulsar botones.</small></span>
              </label>

              <label>
                <input
                  type="checkbox"
                  checked={form.cutPaper}
                  onChange={(event) => update("cutPaper", event.target.checked)}
                />
                <span><strong>Cortar papel</strong><small>Envía el comando ESC/POS de corte.</small></span>
              </label>

              <label>
                <input
                  type="checkbox"
                  checked={form.openCashDrawer}
                  onChange={(event) => update("openCashDrawer", event.target.checked)}
                />
                <span><strong>Abrir gaveta</strong><small>Solo para comprobantes de Caja.</small></span>
              </label>
            </div>
          </div>

          <footer className="printing-actions">
            <button
              type="button"
              className="op-primary"
              onClick={handleSave}
              disabled={busy !== ""}
            >
              {busy === "save" ? <LoaderCircle size={17} className="op-spinner" /> : <Save size={17} />}
              Guardar configuración
            </button>

            <button
              type="button"
              className="op-secondary"
              onClick={() => void handleTest()}
              disabled={busy !== ""}
            >
              {busy === "test" ? <LoaderCircle size={17} className="op-spinner" /> : <TestTube2 size={17} />}
              Imprimir prueba local
            </button>
          </footer>
        </section>

        <aside className="printing-panel printing-activity">
          <header>
            <div>
              <span>Seguimiento</span>
              <h2>Actividad reciente</h2>
            </div>
            <Clock3 size={24} />
          </header>

          {agent.lastJob && (
            <div className="printing-last-job">
              <span>Último trabajo</span>
              <strong>#{agent.lastJob.id} · {agent.lastJob.job_type}</strong>
              <small>{agent.lastJob.payload.title}</small>
            </div>
          )}

          <div className="printing-log-list">
            {agent.logs.length === 0 ? (
              <div className="printing-log-empty">
                <Printer size={30} />
                <p>Aún no hay actividad en esta sesión.</p>
              </div>
            ) : (
              agent.logs.map((log) => (
                <article key={log.id} className={`printing-log printing-log--${log.level.toLowerCase()}`}>
                  <span>{formatDateTime(log.at)}</span>
                  <p>{log.message}</p>
                </article>
              ))
            )}
          </div>
        </aside>
      </div>

      <section className="printing-help">
        <Printer size={24} />
        <div>
          <strong>Configuración física de esta computadora</strong>
          <p>
            Instala el controlador de la Basic 200, confirma que Windows imprime una página de prueba,
            instala QZ Tray y déjalo abierto junto al reloj. La primera conexión puede pedir autorización;
            marca la opción para recordar la decisión.
          </p>
        </div>
      </section>
    </section>
  );
}

export default PrintingTerminalPage;
