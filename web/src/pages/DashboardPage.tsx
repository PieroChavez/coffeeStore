import {
  ChefHat,
  CircleDollarSign,
  ClipboardList,
  ShieldCheck,
  Store,
  UsersRound,
} from "lucide-react";

import { useEffect } from "react";

import { useAuthStore } from "../auth/useAuthStore";

function DashboardPage() {
  const user = useAuthStore((state) => state.user);

  useEffect(() => {
    document.title = "Dashboard | Restaurante Pro";
  }, []);

  return (
    <section className="dashboard-page">
      <header className="dashboard-welcome">
        <div>
          <span>Panel principal</span>

          <h1>
            Bienvenido, {user?.name.split(" ")[0]}
          </h1>

          <p>
            El sistema base está conectado y preparado para
            comenzar con la operación del restaurante.
          </p>
        </div>

        <div className="dashboard-welcome__status">
          <span />
          Sistema operativo
        </div>
      </header>

      <div className="dashboard-stats">
        <article>
          <div className="dashboard-stat__icon">
            <ShieldCheck size={23} />
          </div>

          <div>
            <span>Rol principal</span>
            <strong>{user?.roles[0] ?? "Sin rol"}</strong>
          </div>
        </article>

        <article>
          <div className="dashboard-stat__icon">
            <ClipboardList size={23} />
          </div>

          <div>
            <span>Permisos activos</span>
            <strong>{user?.permissions.length ?? 0}</strong>
          </div>
        </article>

        <article>
          <div className="dashboard-stat__icon">
            <UsersRound size={23} />
          </div>

          <div>
            <span>Usuario</span>
            <strong>{user?.username ?? "-"}</strong>
          </div>
        </article>
      </div>

      <div className="dashboard-section-heading">
        <div>
          <span>Próximos módulos</span>
          <h2>Operación del restaurante</h2>
        </div>
      </div>

      <div className="dashboard-modules">
        <article>
          <Store size={25} />

          <div>
            <strong>Sucursales</strong>
            <span>
              Organización de locales, áreas y configuración.
            </span>
          </div>
        </article>

        <article>
          <ClipboardList size={25} />

          <div>
            <strong>Pedidos</strong>
            <span>
              Mesas, comandas y seguimiento de atención.
            </span>
          </div>
        </article>

        <article>
          <ChefHat size={25} />

          <div>
            <strong>Cocina KDS</strong>
            <span>
              Recepción, preparación y salida de pedidos.
            </span>
          </div>
        </article>

        <article>
          <CircleDollarSign size={25} />

          <div>
            <strong>Caja y POS</strong>
            <span>
              Cobros, pagos, comprobantes y cierres.
            </span>
          </div>
        </article>
      </div>
    </section>
  );
}

export default DashboardPage;