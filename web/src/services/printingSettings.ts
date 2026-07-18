export type PrinterEncoding = "Cp1252" | "Cp850";

export type LocalPrintingSettings = {
  enabled: boolean;
  terminalToken: string;
  printerName: string;
  paperWidthMm: 58 | 80;
  encoding: PrinterEncoding;
  cutPaper: boolean;
  openCashDrawer: boolean;
  pollIntervalMs: number;
};

export type PrintingUserIdentity = {
  id: number;
  username?: string | null;
  email?: string | null;
  roles?: string[];
};

const STORAGE_PREFIX = "restaurante-pro:printing:";

const DEFAULT_SETTINGS: LocalPrintingSettings = {
  enabled: false,
  terminalToken: "",
  printerName: "Basic 200",
  paperWidthMm: 80,
  encoding: "Cp1252",
  cutPaper: true,
  openCashDrawer: false,
  pollIntervalMs: 1500,
};

function credentials(user: PrintingUserIdentity): string[] {
  return [user.username, user.email]
    .filter((value): value is string => Boolean(value))
    .map((value) => value.trim().toLowerCase());
}

export function defaultPrintingSettings(
  user: PrintingUserIdentity,
): LocalPrintingSettings {
  const values = credentials(user);
  const roles = user.roles ?? [];

  if (values.includes("cocina@florycanela.com")) {
    return {
      ...DEFAULT_SETTINGS,
      enabled: true,
      terminalToken: "FC-COCINA-LOCAL-2026",
    };
  }

  if (values.includes("barra@florycanela.com")) {
    return {
      ...DEFAULT_SETTINGS,
      enabled: true,
      terminalToken: "FC-BARRA-LOCAL-2026",
    };
  }

  if (
    values.includes("admin") ||
    values.includes("admin@restaurantepro.local") ||
    roles.includes("SUPER_ADMIN") ||
    roles.includes("ADMIN") ||
    roles.includes("CAJERO")
  ) {
    return {
      ...DEFAULT_SETTINGS,
      enabled: true,
      terminalToken: "FC-CAJA-LOCAL-2026",
      openCashDrawer: false,
    };
  }

  return { ...DEFAULT_SETTINGS };
}

function storageKey(userId: number): string {
  return `${STORAGE_PREFIX}${userId}`;
}

export function loadPrintingSettings(
  user: PrintingUserIdentity,
): LocalPrintingSettings {
  const defaults = defaultPrintingSettings(user);

  try {
    const raw = window.localStorage.getItem(storageKey(user.id));

    if (!raw) {
      return defaults;
    }

    const parsed = JSON.parse(raw) as Partial<LocalPrintingSettings>;

    return {
      ...defaults,
      ...parsed,
      paperWidthMm: parsed.paperWidthMm === 58 ? 58 : 80,
      encoding: parsed.encoding === "Cp850" ? "Cp850" : "Cp1252",
      pollIntervalMs: Math.min(
        10000,
        Math.max(1000, Number(parsed.pollIntervalMs ?? defaults.pollIntervalMs)),
      ),
    };
  } catch {
    return defaults;
  }
}

export function savePrintingSettings(
  userId: number,
  settings: LocalPrintingSettings,
): void {
  window.localStorage.setItem(storageKey(userId), JSON.stringify(settings));
}

export function removePrintingSettings(userId: number): void {
  window.localStorage.removeItem(storageKey(userId));
}
