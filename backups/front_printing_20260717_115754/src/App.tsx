import { useEffect } from "react";
import { Navigate, Route, Routes } from "react-router-dom";

import { AUTH_EXPIRED_EVENT } from "./auth/authStorage";
import { useAuthStore } from "./auth/useAuthStore";
import PermissionRoute from "./components/PermissionRoute";
import ProtectedRoute from "./components/ProtectedRoute";
import AppLayout from "./layout/AppLayout";
import { PrintAgentProvider } from "./printing/PrintAgentProvider";

import BranchesPage from "./pages/BranchesPage";
import CashPage from "./pages/CashPage";
import DashboardPage from "./pages/DashboardPage";
import DispatchPage from "./pages/DispatchPage";
import KitchenKdsPage from "./pages/KitchenKdsPage";
import LoginPage from "./pages/LoginPage";
import MenuCategoriesPage from "./pages/MenuCategoriesPage";
import MenuItemsPage from "./pages/MenuItemsPage";
import OrdersPage from "./pages/OrdersPage";
import PreparationStationsPage from "./pages/PreparationStationsPage";
import PrintingAdminPage from "./pages/PrintingAdminPage";
import PrintingTerminalPage from "./pages/PrintingTerminalPage";
import SaleDocumentsPage from "./pages/SaleDocumentsPage";
import SeatingPage from "./pages/SeatingPage";

import "./App.css";
import "./styles/operational.css";

function App() {
  const initialize = useAuthStore((state) => state.initialize);
  const forceLogout = useAuthStore((state) => state.forceLogout);

  useEffect(() => {
    void initialize();
  }, [initialize]);

  useEffect(() => {
    function handleExpiredSession(): void {
      forceLogout();
    }

    window.addEventListener(AUTH_EXPIRED_EVENT, handleExpiredSession);

    return () => {
      window.removeEventListener(AUTH_EXPIRED_EVENT, handleExpiredSession);
    };
  }, [forceLogout]);

  return (
    <Routes>
      <Route path="/login" element={<LoginPage />} />

      <Route
        path="/app"
        element={
          <ProtectedRoute>
            <PrintAgentProvider>
              <AppLayout />
            </PrintAgentProvider>
          </ProtectedRoute>
        }
      >
        <Route index element={<Navigate to="dashboard" replace />} />
        <Route path="dashboard" element={<DashboardPage />} />

        <Route
          path="orders"
          element={
            <PermissionRoute permission="orders.view">
              <OrdersPage />
            </PermissionRoute>
          }
        />
        <Route
          path="kitchen"
          element={
            <PermissionRoute permission="kitchen.view">
              <KitchenKdsPage />
            </PermissionRoute>
          }
        />
        <Route
          path="dispatch"
          element={
            <PermissionRoute permission="dispatch.view">
              <DispatchPage />
            </PermissionRoute>
          }
        />
        <Route
          path="cash"
          element={
            <PermissionRoute permission="cash.view">
              <CashPage />
            </PermissionRoute>
          }
        />
        <Route
          path="documents"
          element={
            <PermissionRoute permission="documents.view">
              <SaleDocumentsPage />
            </PermissionRoute>
          }
        />

        <Route
          path="printing-terminal"
          element={
            <PermissionRoute permission="printing.view">
              <PrintingTerminalPage />
            </PermissionRoute>
          }
        />
        <Route
          path="printing-admin"
          element={
            <PermissionRoute permission="printing.manage">
              <PrintingAdminPage />
            </PermissionRoute>
          }
        />

        <Route
          path="branches"
          element={
            <PermissionRoute permission="branches.view">
              <BranchesPage />
            </PermissionRoute>
          }
        />
        <Route
          path="seating"
          element={
            <PermissionRoute permission="tables.view">
              <SeatingPage />
            </PermissionRoute>
          }
        />
        <Route
          path="preparation-stations"
          element={
            <PermissionRoute permission="stations.view">
              <PreparationStationsPage />
            </PermissionRoute>
          }
        />
        <Route
          path="menu-categories"
          element={
            <PermissionRoute permission="catalog.view">
              <MenuCategoriesPage />
            </PermissionRoute>
          }
        />
        <Route
          path="menu-items"
          element={
            <PermissionRoute permission="catalog.view">
              <MenuItemsPage />
            </PermissionRoute>
          }
        />
      </Route>

      <Route path="/" element={<Navigate to="/app/dashboard" replace />} />
      <Route path="*" element={<Navigate to="/app/dashboard" replace />} />
    </Routes>
  );
}

export default App;
