export {};

declare global {
  type QzPrinterConfig = unknown;

  type QzTrayApi = {
    websocket: {
      connect(options?: Record<string, unknown>): Promise<void>;
      disconnect(): Promise<void>;
      isActive(): boolean;
    };
    printers: {
      find(query?: string): Promise<string | string[]>;
      getDefault(): Promise<string>;
      details(): Promise<unknown>;
    };
    configs: {
      create(
        printerName: string,
        options?: Record<string, unknown>,
      ): QzPrinterConfig;
    };
    print(
      config: QzPrinterConfig,
      data: Array<string | Record<string, unknown>>,
    ): Promise<void>;
  };

  interface Window {
    qz?: QzTrayApi;
  }
}
