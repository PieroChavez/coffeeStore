import {
  useEffect,
  useMemo,
  useState,
} from "react";

import type {
  FormEvent,
} from "react";

import axios from "axios";

import {
  Building2,
  Check,
  ChevronLeft,
  ChevronRight,
  CircleAlert,
  Edit3,
  LoaderCircle,
  MapPin,
  Plus,
  RefreshCw,
  Search,
  Star,
  Trash2,
  X,
} from "lucide-react";

import {
  keepPreviousData,
  useMutation,
  useQuery,
  useQueryClient,
} from "@tanstack/react-query";

import {
  createBranch,
  deleteBranch,
  getBranches,
  updateBranch,
} from "../api/branchesApi";

import type {
  Branch,
  BranchPayload,
} from "../api/branchesApi";

import "./BranchesPage.css";

type StatusFilter =
  | "all"
  | "active"
  | "inactive";

type BranchFormState = {
  code: string;
  name: string;
  legal_name: string;
  ruc: string;
  phone: string;
  email: string;
  address: string;
  district: string;
  province: string;
  department: string;
  timezone: string;
  currency_code: string;
  is_main: boolean;
  is_active: boolean;
};

type ApiErrorResponse = {
  message?: string;
  errors?: Record<string, string[]>;
};

type SaveBranchVariables = {
  id: number | null;
  payload: BranchPayload;
};

const emptyForm: BranchFormState = {
  code: "",
  name: "",
  legal_name: "",
  ruc: "",
  phone: "",
  email: "",
  address: "",
  district: "Huancayo",
  province: "Huancayo",
  department: "Junín",
  timezone: "America/Lima",
  currency_code: "PEN",
  is_main: false,
  is_active: true,
};

function nullableValue(value: string): string | null {
  const normalized = value.trim();

  return normalized !== ""
    ? normalized
    : null;
}

function formToPayload(
  form: BranchFormState,
): BranchPayload {
  return {
    code: form.code.trim().toUpperCase(),
    name: form.name.trim(),
    legal_name: nullableValue(form.legal_name),
    ruc: nullableValue(form.ruc),
    phone: nullableValue(form.phone),
    email: nullableValue(form.email)?.toLowerCase() ?? null,
    address: nullableValue(form.address),
    district: nullableValue(form.district),
    province: nullableValue(form.province),
    department: nullableValue(form.department),
    timezone: form.timezone,
    currency_code: form.currency_code,
    is_main: form.is_main,
    is_active: form.is_active,
  };
}

function branchToForm(
  branch: Branch,
): BranchFormState {
  return {
    code: branch.code,
    name: branch.name,
    legal_name: branch.legal_name ?? "",
    ruc: branch.ruc ?? "",
    phone: branch.phone ?? "",
    email: branch.email ?? "",
    address: branch.address ?? "",
    district: branch.district ?? "",
    province: branch.province ?? "",
    department: branch.department ?? "",
    timezone: branch.timezone,
    currency_code: branch.currency_code,
    is_main: branch.is_main,
    is_active: branch.is_active,
  };
}

function requestErrorMessage(
  error: unknown,
): string {
  if (
    axios.isAxiosError<ApiErrorResponse>(error)
  ) {
    const errors = error.response?.data?.errors;

    if (errors) {
      const firstError = Object.values(errors)
        .flat()
        .find(Boolean);

      if (firstError) {
        return firstError;
      }
    }

    return (
      error.response?.data?.message ??
      "No se pudo completar la operación."
    );
  }

  return "Ocurrió un error inesperado.";
}

function formatLocation(
  branch: Branch,
): string {
  const location = [
    branch.district,
    branch.province,
    branch.department,
  ].filter(Boolean);

  return location.length > 0
    ? location.join(", ")
    : "Ubicación no registrada";
}

function BranchesPage() {
  const queryClient = useQueryClient();

  const [page, setPage] = useState(1);
  const [searchInput, setSearchInput] = useState("");
  const [search, setSearch] = useState("");
  const [statusFilter, setStatusFilter] =
    useState<StatusFilter>("all");

  const [modalOpen, setModalOpen] = useState(false);
  const [editingBranch, setEditingBranch] =
    useState<Branch | null>(null);

  const [form, setForm] =
    useState<BranchFormState>(emptyForm);

  const [formError, setFormError] = useState("");
  const [notice, setNotice] = useState("");

  const [deleteTarget, setDeleteTarget] =
    useState<Branch | null>(null);

  useEffect(() => {
    document.title = "Sucursales | Restaurante Pro";
  }, []);

  useEffect(() => {
    const timeout = window.setTimeout(() => {
      setSearch(searchInput.trim());
      setPage(1);
    }, 350);

    return () => {
      window.clearTimeout(timeout);
    };
  }, [searchInput]);

  const queryParams = useMemo(() => {
    return {
      page,
      per_page: 10,
      search: search || undefined,

      is_active:
        statusFilter === "all"
          ? undefined
          : statusFilter === "active",
    };
  }, [
    page,
    search,
    statusFilter,
  ]);

  const branchesQuery = useQuery({
    queryKey: [
      "branches",
      queryParams,
    ],

    queryFn: () => getBranches(queryParams),

    placeholderData: keepPreviousData,
  });

  const saveMutation = useMutation({
    mutationFn: async ({
      id,
      payload,
    }: SaveBranchVariables) => {
      if (id !== null) {
        return updateBranch(id, payload);
      }

      return createBranch(payload);
    },

    onSuccess: async (response) => {
      setNotice(response.message);
      closeModal();

      await queryClient.invalidateQueries({
        queryKey: ["branches"],
      });
    },

    onError: (error) => {
      setFormError(requestErrorMessage(error));
    },
  });

  const deleteMutation = useMutation({
    mutationFn: deleteBranch,

    onSuccess: async (response) => {
      setNotice(response.message);
      setDeleteTarget(null);

      await queryClient.invalidateQueries({
        queryKey: ["branches"],
      });
    },
  });

  const branches =
    branchesQuery.data?.data ?? [];

  const meta = branchesQuery.data?.meta;

  function openCreate(): void {
    setEditingBranch(null);
    setForm(emptyForm);
    setFormError("");
    setNotice("");
    setModalOpen(true);
  }

  function openEdit(branch: Branch): void {
    setEditingBranch(branch);
    setForm(branchToForm(branch));
    setFormError("");
    setNotice("");
    setModalOpen(true);
  }

  function closeModal(): void {
    if (saveMutation.isPending) {
      return;
    }

    setModalOpen(false);
    setEditingBranch(null);
    setForm(emptyForm);
    setFormError("");
  }

  function updateForm<K extends keyof BranchFormState>(
    key: K,
    value: BranchFormState[K],
  ): void {
    setForm((current) => ({
      ...current,
      [key]: value,
    }));

    setFormError("");
  }

  function validateForm(): string | null {
    if (!form.code.trim()) {
      return "Ingresa el código de la sucursal.";
    }

    if (
      !/^[A-Z0-9_-]+$/.test(
        form.code.trim().toUpperCase(),
      )
    ) {
      return "El código solo puede contener letras, números, guiones y guiones bajos.";
    }

    if (!form.name.trim()) {
      return "Ingresa el nombre de la sucursal.";
    }

    if (
      form.ruc.trim() !== "" &&
      !/^\d{11}$/.test(form.ruc.trim())
    ) {
      return "El RUC debe contener exactamente 11 números.";
    }

    return null;
  }

  function handleSubmit(
    event: FormEvent<HTMLFormElement>,
  ): void {
    event.preventDefault();

    const validationError = validateForm();

    if (validationError) {
      setFormError(validationError);
      return;
    }

    saveMutation.mutate({
      id: editingBranch?.id ?? null,
      payload: formToPayload(form),
    });
  }

  function handleStatusFilter(
    value: StatusFilter,
  ): void {
    setStatusFilter(value);
    setPage(1);
  }

  return (
    <section className="branches-page">
      <header className="module-header">
        <div>
          <span className="module-header__eyebrow">
            Configuración organizacional
          </span>

          <h1>Sucursales</h1>

          <p>
            Administra los locales donde funcionarán las mesas,
            cajas, cocinas, almacenes e impresoras.
          </p>
        </div>

        <button
          type="button"
          className="primary-action"
          onClick={openCreate}
        >
          <Plus size={19} />
          Nueva sucursal
        </button>
      </header>

      {notice && (
        <div className="module-notice module-notice--success">
          <Check size={18} />
          <span>{notice}</span>

          <button
            type="button"
            onClick={() => setNotice("")}
            aria-label="Cerrar mensaje"
          >
            <X size={17} />
          </button>
        </div>
      )}

      {deleteMutation.isError && (
        <div className="module-notice module-notice--error">
          <CircleAlert size={18} />

          <span>
            {requestErrorMessage(deleteMutation.error)}
          </span>

          <button
            type="button"
            onClick={() => deleteMutation.reset()}
            aria-label="Cerrar mensaje"
          >
            <X size={17} />
          </button>
        </div>
      )}

      <section className="branches-toolbar">
        <div className="branches-search">
          <Search size={19} />

          <input
            type="search"
            value={searchInput}
            onChange={(event) =>
              setSearchInput(event.target.value)
            }
            placeholder="Buscar por código, nombre, RUC o dirección"
          />

          {searchInput && (
            <button
              type="button"
              onClick={() => setSearchInput("")}
              aria-label="Limpiar búsqueda"
            >
              <X size={17} />
            </button>
          )}
        </div>

        <div className="branches-filters">
          <button
            type="button"
            className={
              statusFilter === "all"
                ? "active"
                : ""
            }
            onClick={() => handleStatusFilter("all")}
          >
            Todas
          </button>

          <button
            type="button"
            className={
              statusFilter === "active"
                ? "active"
                : ""
            }
            onClick={() =>
              handleStatusFilter("active")
            }
          >
            Activas
          </button>

          <button
            type="button"
            className={
              statusFilter === "inactive"
                ? "active"
                : ""
            }
            onClick={() =>
              handleStatusFilter("inactive")
            }
          >
            Inactivas
          </button>
        </div>

        <button
          type="button"
          className="refresh-button"
          onClick={() =>
            void branchesQuery.refetch()
          }
          disabled={branchesQuery.isFetching}
          aria-label="Actualizar sucursales"
        >
          <RefreshCw
            size={18}
            className={
              branchesQuery.isFetching
                ? "is-spinning"
                : ""
            }
          />
        </button>
      </section>

      <section className="branches-card">
        <header className="branches-card__header">
          <div>
            <strong>Locales registrados</strong>

            <span>
              {meta?.total ?? 0} sucursal
              {(meta?.total ?? 0) === 1 ? "" : "es"}
            </span>
          </div>

          {branchesQuery.isFetching &&
            !branchesQuery.isLoading && (
              <span className="table-updating">
                Actualizando...
              </span>
            )}
        </header>

        {branchesQuery.isLoading && (
          <div className="module-loading">
            <LoaderCircle
              size={30}
              className="is-spinning"
            />

            <strong>Cargando sucursales...</strong>
          </div>
        )}

        {branchesQuery.isError && (
          <div className="module-empty">
            <CircleAlert size={40} />

            <strong>
              No se pudieron cargar las sucursales
            </strong>

            <p>
              {requestErrorMessage(
                branchesQuery.error,
              )}
            </p>

            <button
              type="button"
              onClick={() =>
                void branchesQuery.refetch()
              }
            >
              Volver a intentar
            </button>
          </div>
        )}

        {!branchesQuery.isLoading &&
          !branchesQuery.isError &&
          branches.length === 0 && (
            <div className="module-empty">
              <Building2 size={42} />

              <strong>
                No encontramos sucursales
              </strong>

              <p>
                Cambia los filtros o registra un nuevo
                local.
              </p>

              <button
                type="button"
                onClick={openCreate}
              >
                Crear sucursal
              </button>
            </div>
          )}

        {!branchesQuery.isLoading &&
          !branchesQuery.isError &&
          branches.length > 0 && (
            <>
              <div className="branches-table-wrapper">
                <table className="branches-table">
                  <thead>
                    <tr>
                      <th>Sucursal</th>
                      <th>Ubicación</th>
                      <th>Contacto</th>
                      <th>Estado</th>
                      <th aria-label="Acciones" />
                    </tr>
                  </thead>

                  <tbody>
                    {branches.map((branch) => (
                      <tr key={branch.id}>
                        <td data-label="Sucursal">
                          <div className="branch-identity">
                            <div className="branch-identity__icon">
                              <Building2 size={20} />
                            </div>

                            <div>
                              <div className="branch-identity__name">
                                <strong>
                                  {branch.name}
                                </strong>

                                {branch.is_main && (
                                  <span className="main-badge">
                                    <Star size={12} />
                                    Principal
                                  </span>
                                )}
                              </div>

                              <span>
                                Código: {branch.code}
                              </span>

                              {branch.ruc && (
                                <span>
                                  RUC: {branch.ruc}
                                </span>
                              )}
                            </div>
                          </div>
                        </td>

                        <td data-label="Ubicación">
                          <div className="branch-location">
                            <MapPin size={16} />

                            <div>
                              <strong>
                                {formatLocation(branch)}
                              </strong>

                              <span>
                                {branch.address ??
                                  "Sin dirección"}
                              </span>
                            </div>
                          </div>
                        </td>

                        <td data-label="Contacto">
                          <div className="branch-contact">
                            <strong>
                              {branch.phone ??
                                "Sin teléfono"}
                            </strong>

                            <span>
                              {branch.email ??
                                "Sin correo"}
                            </span>
                          </div>
                        </td>

                        <td data-label="Estado">
                          <span
                            className={`status-badge ${
                              branch.is_active
                                ? "status-badge--active"
                                : "status-badge--inactive"
                            }`}
                          >
                            {branch.is_active
                              ? "Activa"
                              : "Inactiva"}
                          </span>
                        </td>

                        <td data-label="Acciones">
                          <div className="row-actions">
                            <button
                              type="button"
                              onClick={() =>
                                openEdit(branch)
                              }
                              title="Editar sucursal"
                            >
                              <Edit3 size={17} />
                            </button>

                            <button
                              type="button"
                              className="row-actions__delete"
                              onClick={() =>
                                setDeleteTarget(branch)
                              }
                              disabled={branch.is_main}
                              title={
                                branch.is_main
                                  ? "La sede principal no se puede eliminar"
                                  : "Eliminar sucursal"
                              }
                            >
                              <Trash2 size={17} />
                            </button>
                          </div>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>

              <footer className="branches-pagination">
                <span>
                  Mostrando {meta?.from ?? 0}–{meta?.to ?? 0} de{" "}
                  {meta?.total ?? 0}
                </span>

                <div>
                  <button
                    type="button"
                    onClick={() =>
                      setPage((current) =>
                        Math.max(1, current - 1),
                      )
                    }
                    disabled={
                      !meta ||
                      meta.current_page <= 1
                    }
                  >
                    <ChevronLeft size={18} />
                  </button>

                  <strong>
                    Página {meta?.current_page ?? 1} de{" "}
                    {meta?.last_page ?? 1}
                  </strong>

                  <button
                    type="button"
                    onClick={() =>
                      setPage((current) =>
                        Math.min(
                          meta?.last_page ?? current,
                          current + 1,
                        ),
                      )
                    }
                    disabled={
                      !meta ||
                      meta.current_page >= meta.last_page
                    }
                  >
                    <ChevronRight size={18} />
                  </button>
                </div>
              </footer>
            </>
          )}
      </section>

      {modalOpen && (
        <div
          className="modal-backdrop"
          role="presentation"
        >
          <section
            className="branch-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="branch-modal-title"
          >
            <header className="branch-modal__header">
              <div>
                <span>
                  {editingBranch
                    ? "Editar local"
                    : "Nuevo local"}
                </span>

                <h2 id="branch-modal-title">
                  {editingBranch
                    ? editingBranch.name
                    : "Registrar sucursal"}
                </h2>

                <p>
                  Completa los datos administrativos y la
                  ubicación del restaurante.
                </p>
              </div>

              <button
                type="button"
                onClick={closeModal}
                disabled={saveMutation.isPending}
                aria-label="Cerrar formulario"
              >
                <X size={21} />
              </button>
            </header>

            <form
              className="branch-form"
              onSubmit={handleSubmit}
            >
              <div className="branch-form__grid">
                <label className="branch-field">
                  <span>Código *</span>

                  <input
                    type="text"
                    value={form.code}
                    onChange={(event) =>
                      updateForm(
                        "code",
                        event.target.value
                          .toUpperCase()
                          .replace(
                            /[^A-Z0-9_-]/g,
                            "",
                          ),
                      )
                    }
                    placeholder="Ejemplo: PRINCIPAL"
                    maxLength={30}
                    disabled={saveMutation.isPending}
                  />
                </label>

                <label className="branch-field">
                  <span>Nombre comercial *</span>

                  <input
                    type="text"
                    value={form.name}
                    onChange={(event) =>
                      updateForm(
                        "name",
                        event.target.value,
                      )
                    }
                    placeholder="Sucursal Principal"
                    maxLength={120}
                    disabled={saveMutation.isPending}
                  />
                </label>

                <label className="branch-field branch-field--full">
                  <span>Razón social</span>

                  <input
                    type="text"
                    value={form.legal_name}
                    onChange={(event) =>
                      updateForm(
                        "legal_name",
                        event.target.value,
                      )
                    }
                    placeholder="Razón social de la empresa"
                    maxLength={180}
                    disabled={saveMutation.isPending}
                  />
                </label>

                <label className="branch-field">
                  <span>RUC</span>

                  <input
                    type="text"
                    inputMode="numeric"
                    value={form.ruc}
                    onChange={(event) =>
                      updateForm(
                        "ruc",
                        event.target.value
                          .replace(/\D/g, "")
                          .slice(0, 11),
                      )
                    }
                    placeholder="11 dígitos"
                    maxLength={11}
                    disabled={saveMutation.isPending}
                  />
                </label>

                <label className="branch-field">
                  <span>Teléfono</span>

                  <input
                    type="tel"
                    value={form.phone}
                    onChange={(event) =>
                      updateForm(
                        "phone",
                        event.target.value,
                      )
                    }
                    placeholder="+51 999 999 999"
                    maxLength={20}
                    disabled={saveMutation.isPending}
                  />
                </label>

                <label className="branch-field branch-field--full">
                  <span>Correo electrónico</span>

                  <input
                    type="email"
                    value={form.email}
                    onChange={(event) =>
                      updateForm(
                        "email",
                        event.target.value,
                      )
                    }
                    placeholder="sucursal@restaurante.com"
                    disabled={saveMutation.isPending}
                  />
                </label>

                <label className="branch-field branch-field--full">
                  <span>Dirección</span>

                  <input
                    type="text"
                    value={form.address}
                    onChange={(event) =>
                      updateForm(
                        "address",
                        event.target.value,
                      )
                    }
                    placeholder="Av., calle, número y referencia"
                    maxLength={255}
                    disabled={saveMutation.isPending}
                  />
                </label>

                <label className="branch-field">
                  <span>Distrito</span>

                  <input
                    type="text"
                    value={form.district}
                    onChange={(event) =>
                      updateForm(
                        "district",
                        event.target.value,
                      )
                    }
                    placeholder="Huancayo"
                    maxLength={100}
                    disabled={saveMutation.isPending}
                  />
                </label>

                <label className="branch-field">
                  <span>Provincia</span>

                  <input
                    type="text"
                    value={form.province}
                    onChange={(event) =>
                      updateForm(
                        "province",
                        event.target.value,
                      )
                    }
                    placeholder="Huancayo"
                    maxLength={100}
                    disabled={saveMutation.isPending}
                  />
                </label>

                <label className="branch-field">
                  <span>Departamento</span>

                  <input
                    type="text"
                    value={form.department}
                    onChange={(event) =>
                      updateForm(
                        "department",
                        event.target.value,
                      )
                    }
                    placeholder="Junín"
                    maxLength={100}
                    disabled={saveMutation.isPending}
                  />
                </label>

                <label className="branch-field">
                  <span>Moneda</span>

                  <select
                    value={form.currency_code}
                    onChange={(event) =>
                      updateForm(
                        "currency_code",
                        event.target.value,
                      )
                    }
                    disabled={saveMutation.isPending}
                  >
                    <option value="PEN">
                      Sol peruano (PEN)
                    </option>
                  </select>
                </label>

                <label className="branch-field branch-field--full">
                  <span>Zona horaria</span>

                  <select
                    value={form.timezone}
                    onChange={(event) =>
                      updateForm(
                        "timezone",
                        event.target.value,
                      )
                    }
                    disabled={saveMutation.isPending}
                  >
                    <option value="America/Lima">
                      America/Lima
                    </option>
                  </select>
                </label>
              </div>

              <div className="branch-form__switches">
                <label>
                  <input
                    type="checkbox"
                    checked={form.is_active}
                    onChange={(event) =>
                      updateForm(
                        "is_active",
                        event.target.checked,
                      )
                    }
                    disabled={
                      saveMutation.isPending ||
                      Boolean(editingBranch?.is_main)
                    }
                  />

                  <div>
                    <strong>Sucursal activa</strong>
                    <span>
                      Permite operar pedidos, caja y cocina.
                    </span>
                  </div>
                </label>

                <label>
                  <input
                    type="checkbox"
                    checked={form.is_main}
                    onChange={(event) =>
                      updateForm(
                        "is_main",
                        event.target.checked,
                      )
                    }
                    disabled={
                      saveMutation.isPending ||
                      Boolean(editingBranch?.is_main)
                    }
                  />

                  <div>
                    <strong>Sede principal</strong>
                    <span>
                      Será el local principal de la empresa.
                    </span>
                  </div>
                </label>
              </div>

              {formError && (
                <div className="branch-form__error">
                  <CircleAlert size={18} />
                  <span>{formError}</span>
                </div>
              )}

              <footer className="branch-form__actions">
                <button
                  type="button"
                  className="secondary-action"
                  onClick={closeModal}
                  disabled={saveMutation.isPending}
                >
                  Cancelar
                </button>

                <button
                  type="submit"
                  className="primary-action"
                  disabled={saveMutation.isPending}
                >
                  {saveMutation.isPending ? (
                    <>
                      <LoaderCircle
                        size={18}
                        className="is-spinning"
                      />
                      Guardando...
                    </>
                  ) : (
                    <>
                      <Check size={18} />
                      {editingBranch
                        ? "Guardar cambios"
                        : "Crear sucursal"}
                    </>
                  )}
                </button>
              </footer>
            </form>
          </section>
        </div>
      )}

      {deleteTarget && (
        <div className="modal-backdrop">
          <section
            className="delete-dialog"
            role="dialog"
            aria-modal="true"
          >
            <div className="delete-dialog__icon">
              <Trash2 size={25} />
            </div>

            <h2>Eliminar sucursal</h2>

            <p>
              Se eliminará{" "}
              <strong>{deleteTarget.name}</strong>. Esta
              acción no estará disponible si la sucursal ya
              tiene operaciones relacionadas.
            </p>

            <div className="delete-dialog__actions">
              <button
                type="button"
                className="secondary-action"
                onClick={() => setDeleteTarget(null)}
                disabled={deleteMutation.isPending}
              >
                Cancelar
              </button>

              <button
                type="button"
                className="danger-action"
                onClick={() =>
                  deleteMutation.mutate(deleteTarget.id)
                }
                disabled={deleteMutation.isPending}
              >
                {deleteMutation.isPending ? (
                  <>
                    <LoaderCircle
                      size={18}
                      className="is-spinning"
                    />
                    Eliminando...
                  </>
                ) : (
                  <>
                    <Trash2 size={18} />
                    Eliminar
                  </>
                )}
              </button>
            </div>
          </section>
        </div>
      )}
    </section>
  );
}

export default BranchesPage;