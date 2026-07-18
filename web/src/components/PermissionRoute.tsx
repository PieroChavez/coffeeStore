import type { ReactElement } from "react";

import {
  LockKeyhole,
  MoveLeft,
} from "lucide-react";

import { Link } from "react-router-dom";

import { useAuthStore } from "../auth/useAuthStore";

type PermissionRouteProps = {
  permission: string;
  children: ReactElement;
};

function PermissionRoute({
  permission,
  children,
}: PermissionRouteProps) {
  const hasPermission = useAuthStore(
    (state) => state.hasPermission,
  );

  if (!hasPermission(permission)) {
    return (
      <section className="access-denied">
        <div className="access-denied__icon">
          <LockKeyhole size={30} />
        </div>

        <span>Acceso restringido</span>

        <h1>No tienes permiso para ingresar</h1>

        <p>
          Tu usuario no cuenta con autorización para consultar
          este módulo.
        </p>

        <Link to="/app/dashboard">
          <MoveLeft size={18} />
          Volver al dashboard
        </Link>
      </section>
    );
  }

  return children;
}

export default PermissionRoute;