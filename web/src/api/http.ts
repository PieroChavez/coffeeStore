import axios from "axios";

import {
  AUTH_EXPIRED_EVENT,
  clearAuthStorage,
  getStoredToken,
} from "../auth/authStorage";

const baseURL = import.meta.env.VITE_API_URL;

if (!baseURL) {
  throw new Error(
    "No se encontró VITE_API_URL. Revisa el archivo .env del frontend.",
  );
}

const api = axios.create({
  baseURL,
  timeout: 15000,
  headers: {
    Accept: "application/json",
    "Content-Type": "application/json",
  },
});

api.interceptors.request.use((config) => {
  const token = getStoredToken();

  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }

  return config;
});

api.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error.response?.status;
    const requestUrl = String(error.config?.url ?? "");
    const isLoginRequest = requestUrl.includes("/auth/login");
    const hadToken = Boolean(getStoredToken());

    if (status === 401 && !isLoginRequest && hadToken) {
      clearAuthStorage();

      if (typeof window !== "undefined") {
        window.dispatchEvent(new Event(AUTH_EXPIRED_EVENT));
      }
    }

    return Promise.reject(error);
  },
);

export default api;