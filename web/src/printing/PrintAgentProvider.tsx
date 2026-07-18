import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useRef,
  useState,
} from "react";
import type { ReactNode } from "react";

import {
  claimPrintJob,
  getPrintAgentMe,
  heartbeatPrintAgent,
  markPrintJobFailed,
  markPrintJobSent,
} from "../api/printingApi";
import type { PrintJob, PrintTerminal } from "../api/printingApi";
import { useAuthStore } from "../auth/useAuthStore";
import {
  connectQzTray,
  isQzConnected,
  listLocalPrinters,
  printJobWithQz,
  printLocalTest,
  resolveLocalPrinter,
} from "../services/qzPrinter";
import {
  loadPrintingSettings,
  savePrintingSettings,
} from "../services/printingSettings";
import type {
  LocalPrintingSettings,
  PrintingUserIdentity,
} from "../services/printingSettings";

export type PrintAgentPhase =
  | "DISABLED"
  | "STARTING"
  | "READY"
  | "PRINTING"
  | "WAITING_QZ"
  | "ERROR";

export type PrintAgentLog = {
  id: string;
  level: "INFO" | "SUCCESS" | "ERROR";
  message: string;
  at: string;
};

type PrintAgentContextValue = {
  settings: LocalPrintingSettings | null;
  terminal: PrintTerminal | null;
  phase: PrintAgentPhase;
  isLeaderTab: boolean;
  qzConnected: boolean;
  printerResolved: string | null;
  lastJob: PrintJob | null;
  lastError: string;
  logs: PrintAgentLog[];
  saveSettings: (settings: LocalPrintingSettings) => void;
  reconnect: (settingsOverride?: LocalPrintingSettings) => Promise<void>;
  discoverPrinters: () => Promise<string[]>;
  printTest: (settingsOverride?: LocalPrintingSettings) => Promise<string>;
  refreshTerminal: (tokenOverride?: string) => Promise<void>;
};

const PrintAgentContext = createContext<PrintAgentContextValue | null>(null);

const LEASE_KEY = "restaurante-pro:printing-agent-lease";
const LEASE_DURATION_MS = 10000;

function errorMessage(error: unknown): string {
  if (typeof error === "string") {
    return error;
  }

  if (error instanceof Error) {
    return error.message;
  }

  if (
    error &&
    typeof error === "object" &&
    "response" in error
  ) {
    const response = (error as {
      response?: { data?: { message?: string; errors?: Record<string, string[]> } };
    }).response;

    if (response?.data?.message) {
      return response.data.message;
    }

    const firstError = response?.data?.errors
      ? Object.values(response.data.errors).flat()[0]
      : undefined;

    if (firstError) {
      return firstError;
    }
  }

  return "Ocurrió un error inesperado en el agente de impresión.";
}

function createTabId(): string {
  if (typeof crypto !== "undefined" && "randomUUID" in crypto) {
    return crypto.randomUUID();
  }

  return `${Date.now()}-${Math.random().toString(16).slice(2)}`;
}

function readLease(): { owner: string; expiresAt: number } | null {
  try {
    const raw = window.localStorage.getItem(LEASE_KEY);
    return raw ? (JSON.parse(raw) as { owner: string; expiresAt: number }) : null;
  } catch {
    return null;
  }
}

function writeLease(owner: string): boolean {
  const now = Date.now();
  const current = readLease();

  if (current && current.owner !== owner && current.expiresAt > now) {
    return false;
  }

  window.localStorage.setItem(
    LEASE_KEY,
    JSON.stringify({ owner, expiresAt: now + LEASE_DURATION_MS }),
  );

  return true;
}

function releaseLease(owner: string): void {
  const current = readLease();

  if (current?.owner === owner) {
    window.localStorage.removeItem(LEASE_KEY);
  }
}

function identityFromUser(user: unknown): PrintingUserIdentity | null {
  if (!user || typeof user !== "object") {
    return null;
  }

  const typed = user as {
    id?: number;
    username?: string | null;
    email?: string | null;
    roles?: string[];
  };

  if (!typed.id) {
    return null;
  }

  return {
    id: typed.id,
    username: typed.username,
    email: typed.email,
    roles: typed.roles ?? [],
  };
}

export function PrintAgentProvider({ children }: { children: ReactNode }) {
  const user = useAuthStore((state) => state.user);
  const hasPermission = useAuthStore((state) => state.hasPermission);
  const identity = useMemo(() => identityFromUser(user), [user]);
  const canUsePrinting = hasPermission("printing.view");

  const [settings, setSettings] = useState<LocalPrintingSettings | null>(null);
  const [terminal, setTerminal] = useState<PrintTerminal | null>(null);
  const [phase, setPhase] = useState<PrintAgentPhase>("DISABLED");
  const [isLeaderTab, setIsLeaderTab] = useState(false);
  const [qzConnected, setQzConnected] = useState(false);
  const [printerResolved, setPrinterResolved] = useState<string | null>(null);
  const [lastJob, setLastJob] = useState<PrintJob | null>(null);
  const [lastError, setLastError] = useState("");
  const [logs, setLogs] = useState<PrintAgentLog[]>([]);

  const tabIdRef = useRef(createTabId());
  const printingRef = useRef(false);
  const mountedRef = useRef(true);
  const settingsRef = useRef<LocalPrintingSettings | null>(null);
  const terminalRef = useRef<PrintTerminal | null>(null);

  const addLog = useCallback(
    (level: PrintAgentLog["level"], message: string): void => {
      setLogs((current) => [
        {
          id: `${Date.now()}-${Math.random().toString(16).slice(2)}`,
          level,
          message,
          at: new Date().toISOString(),
        },
        ...current,
      ].slice(0, 30));
    },
    [],
  );

  useEffect(() => {
    mountedRef.current = true;

    return () => {
      mountedRef.current = false;
    };
  }, []);

  useEffect(() => {
    settingsRef.current = settings;
  }, [settings]);

  useEffect(() => {
    terminalRef.current = terminal;
  }, [terminal]);

  useEffect(() => {
    if (!identity || !canUsePrinting) {
      setSettings(null);
      setTerminal(null);
      setPhase("DISABLED");
      return;
    }

    const loaded = loadPrintingSettings(identity);
    setSettings(loaded);
    setPhase(loaded.enabled ? "STARTING" : "DISABLED");
  }, [canUsePrinting, identity]);

  const persistSettings = useCallback(
    (nextSettings: LocalPrintingSettings): void => {
      if (!identity) {
        return;
      }

      savePrintingSettings(identity.id, nextSettings);
      setSettings(nextSettings);
      setLastError("");
      setPhase(nextSettings.enabled ? "STARTING" : "DISABLED");
      addLog(
        "SUCCESS",
        nextSettings.enabled
          ? "Configuración guardada. El agente se iniciará automáticamente."
          : "Impresión automática desactivada en esta PC.",
      );
    },
    [addLog, identity],
  );

  const refreshTerminal = useCallback(async (tokenOverride?: string): Promise<void> => {
    const current = settingsRef.current;
    const terminalToken = tokenOverride?.trim() || current?.terminalToken;

    if (!terminalToken) {
      throw new Error("Falta configurar el token de esta terminal.");
    }

    const response = await getPrintAgentMe(terminalToken);

    if (!mountedRef.current) {
      return;
    }

    setTerminal(response.data);
    setLastError("");
    addLog("SUCCESS", `${response.data.name} autenticada correctamente.`);

    if (current && !current.printerName.trim() && response.data.printer_name) {
      const next = { ...current, printerName: response.data.printer_name };
      settingsRef.current = next;
      setSettings(next);

      if (identity) {
        savePrintingSettings(identity.id, next);
      }
    }
  }, [addLog, identity]);

  const reconnect = useCallback(async (settingsOverride?: LocalPrintingSettings): Promise<void> => {
    setPhase("STARTING");
    setLastError("");

    try {
      await connectQzTray();
      const current = settingsOverride ?? settingsRef.current;
      const printer = await resolveLocalPrinter(current?.printerName ?? "Basic 200");

      if (!mountedRef.current) {
        return;
      }

      setQzConnected(true);
      setPrinterResolved(printer);
      setPhase("READY");
      addLog("SUCCESS", `QZ Tray conectado con ${printer}.`);
    } catch (error) {
      const message = errorMessage(error);

      if (!mountedRef.current) {
        return;
      }

      setQzConnected(false);
      setPrinterResolved(null);
      setPhase("WAITING_QZ");
      setLastError(message);
      addLog("ERROR", message);
      throw error;
    }
  }, [addLog]);

  const discoverPrinters = useCallback(async (): Promise<string[]> => {
    const printers = await listLocalPrinters();

    if (mountedRef.current) {
      setQzConnected(true);
      addLog(
        "INFO",
        printers.length > 0
          ? `Se detectaron ${printers.length} impresora(s).`
          : "QZ Tray no encontró impresoras instaladas.",
      );
    }

    return printers;
  }, [addLog]);

  const printTest = useCallback(async (settingsOverride?: LocalPrintingSettings): Promise<string> => {
    const current = settingsOverride ?? settingsRef.current;

    if (!current) {
      throw new Error("No existe configuración local de impresión.");
    }

    const printer = await printLocalTest(current);

    if (mountedRef.current) {
      setQzConnected(true);
      setPrinterResolved(printer);
      setLastError("");
      addLog("SUCCESS", `Prueba enviada correctamente a ${printer}.`);
    }

    return printer;
  }, [addLog]);

  useEffect(() => {
    const owner = tabIdRef.current;

    if (!settings?.enabled || !identity || !canUsePrinting) {
      setIsLeaderTab(false);
      releaseLease(owner);
      return;
    }

    const renew = (): void => {
      setIsLeaderTab(writeLease(owner));
    };

    renew();
    const interval = window.setInterval(renew, 4000);

    const handleStorage = (event: StorageEvent): void => {
      if (event.key === LEASE_KEY) {
        renew();
      }
    };

    window.addEventListener("storage", handleStorage);

    return () => {
      window.clearInterval(interval);
      window.removeEventListener("storage", handleStorage);
      releaseLease(owner);
    };
  }, [canUsePrinting, identity, settings?.enabled]);

  useEffect(() => {
    if (
      !settings?.enabled ||
      !settings.terminalToken ||
      !canUsePrinting ||
      !isLeaderTab
    ) {
      return;
    }

    let cancelled = false;

    const start = async (): Promise<void> => {
      setPhase("STARTING");

      try {
        const terminalResponse = await getPrintAgentMe(settings.terminalToken);

        if (cancelled) {
          return;
        }

        setTerminal(terminalResponse.data);
        addLog("SUCCESS", `Agente vinculado a ${terminalResponse.data.name}.`);

        await connectQzTray();
        const printer = await resolveLocalPrinter(settings.printerName);

        if (cancelled) {
          return;
        }

        setQzConnected(true);
        setPrinterResolved(printer);
        setLastError("");
        setPhase("READY");
        addLog("SUCCESS", `Impresión automática activa en ${printer}.`);
      } catch (error) {
        if (cancelled) {
          return;
        }

        const message = errorMessage(error);
        setQzConnected(isQzConnected());
        setLastError(message);
        setPhase(isQzConnected() ? "ERROR" : "WAITING_QZ");
        addLog("ERROR", message);
      }
    };

    void start();

    return () => {
      cancelled = true;
    };
  }, [addLog, canUsePrinting, isLeaderTab, settings]);

  useEffect(() => {
    if (
      !settings?.enabled ||
      !settings.terminalToken ||
      !canUsePrinting ||
      !isLeaderTab
    ) {
      return;
    }

    let cancelled = false;

    const heartbeat = async (): Promise<void> => {
      try {
        await heartbeatPrintAgent(settings.terminalToken);
      } catch (error) {
        if (!cancelled) {
          const message = errorMessage(error);
          setLastError(message);
          addLog("ERROR", `Heartbeat: ${message}`);
        }
      }
    };

    void heartbeat();
    const interval = window.setInterval(() => void heartbeat(), 20000);

    return () => {
      cancelled = true;
      window.clearInterval(interval);
    };
  }, [addLog, canUsePrinting, isLeaderTab, settings]);

  useEffect(() => {
    if (
      !settings?.enabled ||
      !settings.terminalToken ||
      !canUsePrinting ||
      !isLeaderTab
    ) {
      return;
    }

    let cancelled = false;

    const processNext = async (): Promise<void> => {
      if (cancelled || printingRef.current) {
        return;
      }

      if (!isQzConnected()) {
        setQzConnected(false);
        setPhase("WAITING_QZ");

        try {
          await connectQzTray();
          const printer = await resolveLocalPrinter(settings.printerName);

          if (cancelled) {
            return;
          }

          setQzConnected(true);
          setPrinterResolved(printer);
          setPhase("READY");
        } catch {
          return;
        }
      }

      printingRef.current = true;

      try {
        const claimed = await claimPrintJob(settings.terminalToken);
        const job = claimed.data;

        if (!job) {
          setPhase("READY");
          return;
        }

        if (!job.claim_token) {
          throw new Error(`El trabajo #${job.id} no recibió claim_token.`);
        }

        setPhase("PRINTING");
        setLastJob(job);
        addLog("INFO", `Imprimiendo trabajo #${job.id}: ${job.job_type}.`);

        try {
          const printer = await printJobWithQz(job, settings);
          await markPrintJobSent(
            settings.terminalToken,
            job.id,
            job.claim_token,
          );

          if (!cancelled) {
            setPrinterResolved(printer);
            setLastError("");
            setPhase("READY");
            addLog("SUCCESS", `Trabajo #${job.id} enviado a ${printer}.`);
          }
        } catch (printError) {
          const message = errorMessage(printError);

          try {
            await markPrintJobFailed(
              settings.terminalToken,
              job.id,
              job.claim_token,
              message,
            );
          } catch (reportError) {
            addLog(
              "ERROR",
              `No se pudo reportar el fallo del trabajo #${job.id}: ${errorMessage(reportError)}`,
            );
          }

          if (!cancelled) {
            setLastError(message);
            setPhase("ERROR");
            setQzConnected(isQzConnected());
            addLog("ERROR", `Trabajo #${job.id}: ${message}`);
          }
        }
      } catch (error) {
        if (!cancelled) {
          const message = errorMessage(error);
          setLastError(message);
          setPhase(isQzConnected() ? "ERROR" : "WAITING_QZ");
        }
      } finally {
        printingRef.current = false;
      }
    };

    void processNext();
    const interval = window.setInterval(
      () => void processNext(),
      settings.pollIntervalMs,
    );

    return () => {
      cancelled = true;
      window.clearInterval(interval);
    };
  }, [addLog, canUsePrinting, isLeaderTab, settings]);

  const value = useMemo<PrintAgentContextValue>(
    () => ({
      settings,
      terminal,
      phase,
      isLeaderTab,
      qzConnected,
      printerResolved,
      lastJob,
      lastError,
      logs,
      saveSettings: persistSettings,
      reconnect,
      discoverPrinters,
      printTest,
      refreshTerminal,
    }),
    [
      settings,
      terminal,
      phase,
      isLeaderTab,
      qzConnected,
      printerResolved,
      lastJob,
      lastError,
      logs,
      persistSettings,
      reconnect,
      discoverPrinters,
      printTest,
      refreshTerminal,
    ],
  );

  return (
    <PrintAgentContext.Provider value={value}>
      {children}
    </PrintAgentContext.Provider>
  );
}

export function usePrintAgent(): PrintAgentContextValue {
  const context = useContext(PrintAgentContext);

  if (!context) {
    throw new Error("usePrintAgent debe usarse dentro de PrintAgentProvider.");
  }

  return context;
}
