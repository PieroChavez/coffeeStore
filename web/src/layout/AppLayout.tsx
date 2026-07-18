import {
  Building2,
  ChefHat,
  FileText,
  Grid2X2,
  LayoutDashboard,
  LogOut,
  Menu,
  MonitorCog,
  Package,
  PackageCheck,
  Printer,
  ShoppingBag,
  Tags,
  Utensils,
  WalletCards,
  X,
} from "lucide-react";

import { NavLink, Outlet } from "react-router-dom";
import { useState } from "react";

import { useAuthStore } from "../auth/useAuthStore";
import { usePrintAgent } from "../printing/PrintAgentProvider";

function AppLayout() {
  const [menuOpen, setMenuOpen] = useState(false);
  const [loggingOut, setLoggingOut] = useState(false);

  const user = useAuthStore((state) => state.user);
  const logout = useAuthStore((state) => state.logout);
  const hasPermission = useAuthStore((state) => state.hasPermission);
  const printAgent = usePrintAgent();

  async function handleLogout(): Promise<void> {
    if (loggingOut) return;

    setLoggingOut(true);

    try {
      await logout();
    } finally {
      setLoggingOut(false);
    }
  }

  const principalRole = user?.roles[0]?.replaceAll("_", " ") ?? "SIN ROL";
  const initials =
    user?.name
      ?.trim()
      .split(/\s+/)
      .slice(0, 2)
      .map((part) => part.charAt(0))
      .join("")
      .toUpperCase() || "RP";

  const canViewOperation =
    hasPermission("orders.view") ||
    hasPermission("kitchen.view") ||
    hasPermission("dispatch.view") ||
    hasPermission("cash.view") ||
    hasPermission("documents.view");

  const canViewAdministration =
    hasPermission("branches.view") ||
    hasPermission("tables.view") ||
    hasPermission("stations.view");

  const canViewCatalog = hasPermission("catalog.view");
  const canViewPrinting = hasPermission("printing.view");
  const canManagePrinting = hasPermission("printing.manage");

  const closeMenu = (): void => setMenuOpen(false);

  const printStateLabel =
    printAgent.phase === "READY"
      ? "Impresión activa"
      : printAgent.phase === "PRINTING"
        ? "Imprimiendo"
        : printAgent.phase === "DISABLED"
          ? "Impresión desactivada"
          : "Revisar impresora";

  const printStateClass =
    printAgent.phase === "READY"
      ? "app-header__print-status--ready"
      : printAgent.phase === "PRINTING" || printAgent.phase === "STARTING"
        ? "app-header__print-status--busy"
        : "app-header__print-status--error";

  return (
    <div className="app-shell">
      <aside className={`app-sidebar ${menuOpen ? "app-sidebar--open" : ""}`}>
        <div className="app-sidebar__brand">
          <div className="app-sidebar__logo">
            <Utensils size={24} />
          </div>
          <div>
            <strong>Restaurante Pro</strong>
            <span>Flor y Canela</span>
          </div>
          <button
            type="button"
            className="app-sidebar__close"
            onClick={closeMenu}
            aria-label="Cerrar menú"
          >
            <X size={21} />
          </button>
        </div>

        <nav className="app-sidebar__navigation">
          <span className="app-sidebar__section">Principal</span>

          {hasPermission("dashboard.view") && (
            <NavLink to="/app/dashboard" onClick={closeMenu}>
              <LayoutDashboard size={20} />
              <span>Dashboard</span>
            </NavLink>
          )}

          {canViewOperation && (
            <span className="app-sidebar__section">Operación</span>
          )}

          {hasPermission("orders.view") && (
            <NavLink to="/app/orders" onClick={closeMenu}>
              <ShoppingBag size={20} />
              <span>Pedidos</span>
            </NavLink>
          )}

          {hasPermission("kitchen.view") && (
            <NavLink to="/app/kitchen" onClick={closeMenu}>
              <ChefHat size={20} />
              <span>Cocina KDS</span>
            </NavLink>
          )}

          {hasPermission("dispatch.view") && (
            <NavLink to="/app/dispatch" onClick={closeMenu}>
              <PackageCheck size={20} />
              <span>Despacho</span>
            </NavLink>
          )}

          {hasPermission("cash.view") && (
            <NavLink to="/app/cash" onClick={closeMenu}>
              <WalletCards size={20} />
              <span>Caja y POS</span>
            </NavLink>
          )}

          {hasPermission("documents.view") && (
            <NavLink to="/app/documents" onClick={closeMenu}>
              <FileText size={20} />
              <span>Comprobantes</span>
            </NavLink>
          )}

          {canViewPrinting && (
            <span className="app-sidebar__section">Impresión</span>
          )}

          {canViewPrinting && (
            <NavLink to="/app/printing-terminal" onClick={closeMenu}>
              <Printer size={20} />
              <span>Terminal local</span>
            </NavLink>
          )}

          {canManagePrinting && (
            <NavLink to="/app/printing-admin" onClick={closeMenu}>
              <MonitorCog size={20} />
              <span>Administrar impresión</span>
            </NavLink>
          )}

          {canViewAdministration && (
            <span className="app-sidebar__section">Administración</span>
          )}

          {hasPermission("branches.view") && (
            <NavLink to="/app/branches" onClick={closeMenu}>
              <Building2 size={20} />
              <span>Sucursales</span>
            </NavLink>
          )}

          {hasPermission("tables.view") && (
            <NavLink to="/app/seating" onClick={closeMenu}>
              <Grid2X2 size={20} />
              <span>Salones y mesas</span>
            </NavLink>
          )}

          {hasPermission("stations.view") && (
            <NavLink to="/app/preparation-stations" onClick={closeMenu}>
              <ChefHat size={20} />
              <span>Estaciones</span>
            </NavLink>
          )}

          {canViewCatalog && (
            <span className="app-sidebar__section">Carta</span>
          )}

          {canViewCatalog && (
            <NavLink to="/app/menu-categories" onClick={closeMenu}>
              <Tags size={20} />
              <span>Categorías</span>
            </NavLink>
          )}

          {canViewCatalog && (
            <NavLink to="/app/menu-items" onClick={closeMenu}>
              <Package size={20} />
              <span>Productos</span>
            </NavLink>
          )}
        </nav>

        <div className="app-sidebar__user">
          <div className="app-sidebar__avatar">{initials}</div>
          <div>
            <strong>{user?.name ?? "Usuario"}</strong>
            <span>{principalRole}</span>
          </div>
        </div>
      </aside>

      {menuOpen && (
        <button
          type="button"
          className="app-sidebar-overlay"
          onClick={closeMenu}
          aria-label="Cerrar menú"
        />
      )}

      <section className="app-content">
        <header className="app-header">
          <button
            type="button"
            className="app-header__menu"
            onClick={() => setMenuOpen(true)}
            aria-label="Abrir menú"
          >
            <Menu size={23} />
          </button>
          <div className="app-header__identity">
            <strong>{user?.name ?? "Usuario"}</strong>
            <span>{user?.email ?? user?.username ?? principalRole}</span>
          </div>

          {canViewPrinting && (
            <NavLink
              to="/app/printing-terminal"
              className={`app-header__print-status ${printStateClass}`}
              title={printAgent.lastError || printStateLabel}
            >
              <span />
              <Printer size={16} />
              <strong>{printStateLabel}</strong>
            </NavLink>
          )}

          <button
            type="button"
            className="app-header__logout"
            onClick={() => void handleLogout()}
            disabled={loggingOut}
          >
            <LogOut size={18} />
            <span>{loggingOut ? "Saliendo..." : "Cerrar sesión"}</span>
          </button>
        </header>

        <main className="app-main">
          <Outlet />
        </main>
      </section>
    </div>
  );
}

export default AppLayout;
