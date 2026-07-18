import {
  useEffect,
  useState,
} from "react";

import axios from "axios";

import {
  Eye,
  EyeOff,
  LockKeyhole,
  LogIn,
  ShieldCheck,
  UserRound,
  UtensilsCrossed,
} from "lucide-react";

import {
  Navigate,
  useLocation,
  useNavigate,
} from "react-router-dom";

import { useAuthStore } from "../auth/useAuthStore";

type LocationState = {
  from?: {
    pathname?: string;
  };
};

type ValidationErrorResponse = {
  message?: string;
  errors?: Record<string, string[]>;
};

function LoginPage() {
  const navigate = useNavigate();
  const location = useLocation();

  const status = useAuthStore((state) => state.status);
  const login = useAuthStore((state) => state.login);

  const [loginValue, setLoginValue] = useState("");
  const [password, setPassword] = useState("");
  const [showPassword, setShowPassword] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState("");

  useEffect(() => {
    document.title = "Iniciar sesión | Restaurante Pro";
  }, []);

  if (status === "authenticated") {
    return (
      <Navigate
        to="/app/dashboard"
        replace
      />
    );
  }

  async function handleSubmit(
    event: React.FormEvent<HTMLFormElement>,
  ): Promise<void> {
    event.preventDefault();

    const normalizedLogin = loginValue.trim();

    if (!normalizedLogin || !password) {
      setError(
        "Ingresa tu usuario o correo y tu contraseña.",
      );

      return;
    }

    setSubmitting(true);
    setError("");

    try {
      await login({
        login: normalizedLogin,
        password,
        device_name: "panel-web-desarrollo",
      });

      const state = location.state as LocationState | null;

      const destination =
        state?.from?.pathname &&
        state.from.pathname !== "/login"
          ? state.from.pathname
          : "/app/dashboard";

      navigate(destination, {
        replace: true,
      });
    } catch (requestError: unknown) {
      if (axios.isAxiosError<ValidationErrorResponse>(
        requestError,
      )) {
        const validationMessage =
          requestError.response?.data?.errors?.login?.[0];

        const generalMessage =
          requestError.response?.data?.message;

        setError(
          validationMessage ??
            generalMessage ??
            "No se pudo iniciar sesión. Revisa tus credenciales.",
        );
      } else {
        setError(
          "Ocurrió un error inesperado al iniciar sesión.",
        );
      }
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <main className="login-page">
      <section className="login-presentation">
        <div className="login-presentation__content">
          <div className="login-brand">
            <div className="login-brand__icon">
              <UtensilsCrossed size={29} />
            </div>

            <div>
              <strong>Restaurante Pro</strong>
              <span>Gestión integral del restaurante</span>
            </div>
          </div>

          <div className="login-presentation__message">
            <span className="login-presentation__tag">
              Operación conectada
            </span>

            <h1>
              Pedidos, cocina y caja trabajando como un solo
              equipo.
            </h1>

            <p>
              Administra mesas, comandas, preparación, despacho,
              pagos e inventario desde una plataforma central.
            </p>
          </div>

          <div className="login-features">
            <article>
              <ShieldCheck size={22} />

              <div>
                <strong>Acceso seguro</strong>
                <span>
                  Roles y permisos para cada trabajador.
                </span>
              </div>
            </article>

            <article>
              <LogIn size={22} />

              <div>
                <strong>Control centralizado</strong>
                <span>
                  Administración, caja, cocina y despacho.
                </span>
              </div>
            </article>
          </div>
        </div>

        <footer>
          Laravel · React · MySQL · Flutter
        </footer>
      </section>

      <section className="login-form-section">
        <form
          className="login-card"
          onSubmit={handleSubmit}
        >
          <header className="login-card__header">
            <span>Acceso al sistema</span>

            <h2>Bienvenido</h2>

            <p>
              Ingresa con tu usuario o correo electrónico.
            </p>
          </header>

          <div className="login-card__fields">
            <label className="form-field">
              <span>Usuario o correo</span>

              <div className="form-field__control">
                <UserRound size={19} />

                <input
                  type="text"
                  value={loginValue}
                  onChange={(event) => {
                    setLoginValue(event.target.value);
                    setError("");
                  }}
                  placeholder="Ejemplo: admin"
                  autoComplete="username"
                  disabled={submitting}
                  autoFocus
                />
              </div>
            </label>

            <label className="form-field">
              <span>Contraseña</span>

              <div className="form-field__control">
                <LockKeyhole size={19} />

                <input
                  type={showPassword ? "text" : "password"}
                  value={password}
                  onChange={(event) => {
                    setPassword(event.target.value);
                    setError("");
                  }}
                  placeholder="Ingresa tu contraseña"
                  autoComplete="current-password"
                  disabled={submitting}
                />

                <button
                  type="button"
                  className="password-toggle"
                  onClick={() => {
                    setShowPassword((current) => !current);
                  }}
                  aria-label={
                    showPassword
                      ? "Ocultar contraseña"
                      : "Mostrar contraseña"
                  }
                  tabIndex={-1}
                >
                  {showPassword ? (
                    <EyeOff size={19} />
                  ) : (
                    <Eye size={19} />
                  )}
                </button>
              </div>
            </label>
          </div>

          {error && (
            <div
              className="login-error"
              role="alert"
            >
              {error}
            </div>
          )}

          <button
            type="submit"
            className="login-submit"
            disabled={submitting}
          >
            {submitting ? (
              <>
                <span className="button-spinner" />
                Ingresando...
              </>
            ) : (
              <>
                <LogIn size={19} />
                Iniciar sesión
              </>
            )}
          </button>

          <div className="login-card__demo">
            <span>Acceso inicial</span>
            <strong>Usuario: admin</strong>
            <strong>Contraseña: Admin12345*</strong>
          </div>
        </form>
      </section>
    </main>
  );
}

export default LoginPage;