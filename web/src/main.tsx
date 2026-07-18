import {
  StrictMode,
} from "react";

import {
  createRoot,
} from "react-dom/client";

import {
  QueryClient,
  QueryClientProvider,
} from "@tanstack/react-query";

import {
  BrowserRouter,
} from "react-router-dom";

import App from "./App";

import "./index.css";

/*
|--------------------------------------------------------------------------
| Evitar que Chrome Translate modifique el DOM de React
|--------------------------------------------------------------------------
|
| La traducción automática puede alterar elementos internos renderizados
| por React y provocar errores como:
|
| Failed to execute 'insertBefore' on 'Node'
|
*/

document.documentElement.lang = "es";
document.documentElement.setAttribute(
  "translate",
  "no",
);
document.documentElement.classList.add(
  "notranslate",
);

document.body.setAttribute(
  "translate",
  "no",
);
document.body.classList.add(
  "notranslate",
);

const rootElement =
  document.getElementById("root");

if (!rootElement) {
  throw new Error(
    "No se encontró el elemento raíz de React.",
  );
}

rootElement.setAttribute(
  "translate",
  "no",
);
rootElement.classList.add(
  "notranslate",
);

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      retry: 1,
      refetchOnWindowFocus: false,
      staleTime: 30_000,
    },
  },
});

createRoot(rootElement).render(
  <StrictMode>
    <QueryClientProvider
      client={queryClient}
    >
      <BrowserRouter>
        <App />
      </BrowserRouter>
    </QueryClientProvider>
  </StrictMode>,
);