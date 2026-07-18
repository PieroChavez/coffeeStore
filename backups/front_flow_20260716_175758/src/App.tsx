import { useEffect } from "react";

import {
  Navigate,
  Route,
  Routes,
} from "react-router-dom";

import {
  AUTH_EXPIRED_EVENT,
} from "./auth/authStorage";

import {
  useAuthStore,
} from "./auth/useAuthStore";

import PermissionRoute from "./components/PermissionRoute";
import ProtectedRoute from "./components/ProtectedRoute";

import AppLayout from "./layout/AppLayout";

import BranchesPage from "./pages/BranchesPage";
import DashboardPage from "./pages/DashboardPage";
import LoginPage from "./pages/LoginPage";
import MenuCategoriesPage from "./pages/MenuCategoriesPage";
import PreparationStationsPage from "./pages/PreparationStationsPage";
import SeatingPage from "./pages/SeatingPage";

import "./App.css";

function App() {
  const initialize = useAuthStore(
    (state) => state.initialize,
  );

  const forceLogout = useAuthStore(
    (state) => state.forceLogout,
  );

  useEffect(() => {
    void initialize();
  }, [initialize]);

  useEffect(() => {
    function handleExpiredSession(): void {
      forceLogout();
    }

    window.addEventListener(
      AUTH_EXPIRED_EVENT,
      handleExpiredSession,
    );

    return () => {
      window.removeEventListener(
        AUTH_EXPIRED_EVENT,
        handleExpiredSession,
      );
    };
  }, [forceLogout]);

  return (
    <Routes>
      <Route
        path="/login"
        element={<LoginPage />}
      />

      <Route
        path="/app"
        element={
          <ProtectedRoute>
            <AppLayout />
          </ProtectedRoute>
        }
      >
        <Route
          index
          element={
            <Navigate
              to="dashboard"
              replace
            />
          }
        />

        <Route
          path="dashboard"
          element={<DashboardPage />}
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
      </Route>

      <Route
        path="/"
        element={
          <Navigate
            to="/app/dashboard"
            replace
          />
        }
      />

      <Route
        path="*"
        element={
          <Navigate
            to="/app/dashboard"
            replace
          />
        }
      />
    </Routes>
  );
}

export default App;