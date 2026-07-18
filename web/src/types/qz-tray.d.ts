export {};

declare global {
  type QzPrinterConfig = unknown;

  type QzTrayApi = {
    security: {
      setCertificatePromise(
        promiseHandler:
          | (() => Promise<string>)
          | Promise<string>
          | ((
              resolve: (certificate: string) => void,
              reject: (reason?: unknown) => void,
            ) => void),
        options?: {
          rejectOnFailure?: boolean;
        },
      ): void;
      setSignatureAlgorithm(
        algorithm: "SHA1" | "SHA256" | "SHA512",
      ): void;
      setSignaturePromise(
        promiseFactory:
          | ((dataToSign: string) => Promise<string>)
          | ((
              dataToSign: string,
            ) => (
              resolve: (signature: string) => void,
              reject: (reason?: unknown) => void,
            ) => void),
      ): void;
    };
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
