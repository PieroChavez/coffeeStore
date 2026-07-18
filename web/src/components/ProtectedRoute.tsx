import type { ReactElement } from "react";

import {
  Navigate,
  useLocation,
} from "react-router-dom";

import { useAuthStore } from "../auth/useAuthStore";

type ProtectedRouteProps = {
  children: ReactElement;
};

function ProtectedRoute({
  children,
}: ProtectedRouteProps) {
  const location = useLocation();

  const status = useAuthStore((state) => state.status);

  if (status === "loading") {
    return (
      <main className="auth-loading">
        <div className="auth-loading__spinner" />

        <strong>Validando sesión...</strong>
        <span>Conectando con Restaurante Pro</span>
      </main>
    );
  }

  if (status !== "authenticated") {
    return (
      <Navigate
        to="/login"
        replace
        state={{
          from: location,
        }}
      />
    );
  }

  return children;
}

export default ProtectedRoute;