import {
  useEffect,
  useMemo,
  useState,
} from "react";

import type {
  FormEvent,
  ReactNode,
} from "react";

import axios from "axios";

import {
  Building2,
  CakeSlice,
  Check,
  ChefHat,
  CircleAlert,
  ClipboardCheck,
  Clock3,
  Coffee,
  Edit3,
  Flame,
  LoaderCircle,
  Monitor,
  PackageCheck,
  Plus,
  Printer,
  RefreshCw,
  Search,
  Settings2,
  Snowflake,
  Trash2,
  Wine,
  X,
} from "lucide-react";

import {
  keepPreviousData,
  useMutation,
  useQuery,
  useQueryClient,
} from "@tanstack/react-query";

import {
  getBranches,
} from "../api/branchesApi";

import {
  createPreparationStation,
  deletePreparationStation,
  getPreparationStations,
  updatePreparationStation,
} from "../api/preparationStationsApi";

import type {
  PreparationStation,
  PreparationStationPayload,
  StationType,
} from "../api/preparationStationsApi";

import { useAuthStore } from "../auth/useAuthStore";

import "./PreparationStationsPage.css";

type ApiErrorResponse = {
  message?: string;
  errors?: Record<string, string[]>;
};

type StationFormState = {
  branch_id: string;
  code: string;
  name: string;
  station_type: StationType;
  description: string;
  target_minutes: string;
  sort_order: string;
  kds_enabled: boolean;
  prints_commands: boolean;
  requires_acceptance: boolean;
  is_active: boolean;
};

type StatusFilter =
  | "ALL"
  | "ACTIVE"
  | "INACTIVE";

const stationTypeOptions: Array<{
  value: StationType;
  label: string;
}> = [
  {
    value: "KITCHEN",
    label: "Cocina general",
  },
  {
    value: "BAR",
    label: "Barra",
  },
  {
    value: "COFFEE",
    label: "Cafetería",
  },
  {
    value: "DESSERT",
    label: "Postres",
  },
  {
    value: "GRILL",
    label: "Parrilla",
  },
  {
    value: "FRYER",
    label: "Freidora / Broaster",
  },
  {
    value: "COLD_KITCHEN",
    label: "Cocina fría",
  },
  {
    value: "DISPATCH",
    label: "Despacho",
  },
  {
    value: "OTHER",
    label: "Otra estación",
  },
];

const emptyForm: StationFormState = {
  branch_id: "",
  code: "",
  name: "",
  station_type: "KITCHEN",
  description: "",
  target_minutes: "15",
  sort_order: "0",
  kds_enabled: true,
  prints_commands: true,
  requires_acceptance: true,
  is_active: true,
};

function nullableText(
  value: string,
): string | null {
  const normalized = value.trim();

  return normalized !== ""
    ? normalized
    : null;
}

function requestErrorMessage(
  error: unknown,
): string {
  if (
    axios.isAxiosError<ApiErrorResponse>(error)
  ) {
    const errors =
      error.response?.data?.errors;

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

function stationTypeLabel(
  type: StationType,
): string {
  return (
    stationTypeOptions.find(
      (option) => option.value === type,
    )?.label ?? type
  );
}

function StationTypeIcon({
  type,
}: {
  type: StationType;
}): ReactNode {
  switch (type) {
    case "BAR":
      return <Wine size={25} />;

    case "COFFEE":
      return <Coffee size={25} />;

    case "DESSERT":
      return <CakeSlice size={25} />;

    case "GRILL":
    case "FRYER":
      return <Flame size={25} />;

    case "COLD_KITCHEN":
      return <Snowflake size={25} />;

    case "DISPATCH":
      return <PackageCheck size={25} />;

    case "OTHER":
      return <Settings2 size={25} />;

    default:
      return <ChefHat size={25} />;
  }
}

function stationToForm(
  station: PreparationStation,
): StationFormState {
  return {
    branch_id: String(station.branch_id),
    code: station.code,
    name: station.name,
    station_type: station.station_type,
    description:
      station.description ?? "",
    target_minutes:
      station.target_minutes !== null
        ? String(station.target_minutes)
        : "",
    sort_order: String(
      station.sort_order,
    ),
    kds_enabled: station.kds_enabled,
    prints_commands:
      station.prints_commands,
    requires_acceptance:
      station.requires_acceptance,
    is_active: station.is_active,
  };
}

function PreparationStationsPage() {
  const queryClient = useQueryClient();

  const hasPermission = useAuthStore(
    (state) => state.hasPermission,
  );

  const canManage = hasPermission(
    "stations.manage",
  );

  const [branchId, setBranchId] =
    useState<number | null>(null);

  const [searchInput, setSearchInput] =
    useState("");

  const [search, setSearch] =
    useState("");

  const [statusFilter, setStatusFilter] =
    useState<StatusFilter>("ALL");

  const [modalOpen, setModalOpen] =
    useState(false);

  const [editingStation, setEditingStation] =
    useState<PreparationStation | null>(
      null,
    );

  const [deleteTarget, setDeleteTarget] =
    useState<PreparationStation | null>(
      null,
    );

  const [form, setForm] =
    useState<StationFormState>(
      emptyForm,
    );

  const [formError, setFormError] =
    useState("");

  const [notice, setNotice] =
    useState("");

  useEffect(() => {
    document.title =
      "Estaciones de preparación | Restaurante Pro";
  }, []);

  useEffect(() => {
    const timeout =
      window.setTimeout(() => {
        setSearch(searchInput.trim());
      }, 350);

    return () => {
      window.clearTimeout(timeout);
    };
  }, [searchInput]);

  const branchesQuery = useQuery({
    queryKey: [
      "branches",
      "station-options",
    ],

    queryFn: () =>
      getBranches({
        per_page: 100,
        is_active: true,
      }),
  });

  const branches =
    branchesQuery.data?.data ?? [];

  useEffect(() => {
    if (
      branchId === null &&
      branches.length > 0
    ) {
      const mainBranch =
        branches.find(
          (branch) => branch.is_main,
        ) ?? branches[0];

      setBranchId(mainBranch.id);
    }
  }, [
    branchId,
    branches,
  ]);

  const queryParams = useMemo(() => {
    return {
      branch_id:
        branchId ?? undefined,

      search:
        search || undefined,

      is_active:
        statusFilter === "ALL"
          ? undefined
          : statusFilter === "ACTIVE",

      per_page: 100,
    };
  }, [
    branchId,
    search,
    statusFilter,
  ]);

  const stationsQuery = useQuery({
    queryKey: [
      "preparation-stations",
      queryParams,
    ],

    queryFn: () =>
      getPreparationStations(
        queryParams,
      ),

    enabled: branchId !== null,
    placeholderData: keepPreviousData,
  });

  const stations =
    stationsQuery.data?.data ?? [];

  const activeStations =
    stations.filter(
      (station) => station.is_active,
    ).length;

  const kdsStations =
    stations.filter(
      (station) =>
        station.kds_enabled &&
        station.is_active,
    ).length;

  const printingStations =
    stations.filter(
      (station) =>
        station.prints_commands &&
        station.is_active,
    ).length;

  const saveMutation = useMutation({
    mutationFn: async ({
      id,
      payload,
    }: {
      id: number | null;
      payload: PreparationStationPayload;
    }) => {
      if (id !== null) {
        return updatePreparationStation(
          id,
          payload,
        );
      }

      return createPreparationStation(
        payload,
      );
    },

    onSuccess: async (response) => {
      setNotice(response.message);
      closeModal();

      await queryClient.invalidateQueries({
        queryKey: [
          "preparation-stations",
        ],
      });
    },

    onError: (error) => {
      setFormError(
        requestErrorMessage(error),
      );
    },
  });

  const deleteMutation = useMutation({
    mutationFn:
      deletePreparationStation,

    onSuccess: async (response) => {
      setNotice(response.message);
      setDeleteTarget(null);

      await queryClient.invalidateQueries({
        queryKey: [
          "preparation-stations",
        ],
      });
    },
  });

  function openCreate(): void {
    const nextOrder =
      stations.length > 0
        ? Math.max(
            ...stations.map(
              (station) =>
                station.sort_order,
            ),
          ) + 1
        : 1;

    setEditingStation(null);

    setForm({
      ...emptyForm,

      branch_id:
        branchId !== null
          ? String(branchId)
          : "",

      sort_order:
        String(nextOrder),
    });

    setFormError("");
    setNotice("");
    setModalOpen(true);
  }

  function openEdit(
    station: PreparationStation,
  ): void {
    setEditingStation(station);
    setForm(stationToForm(station));
    setFormError("");
    setNotice("");
    setModalOpen(true);
  }

  function closeModal(): void {
    if (saveMutation.isPending) {
      return;
    }

    setModalOpen(false);
    setEditingStation(null);
    setForm(emptyForm);
    setFormError("");
  }

  function updateForm<
    K extends keyof StationFormState,
  >(
    key: K,
    value: StationFormState[K],
  ): void {
    setForm((current) => ({
      ...current,
      [key]: value,
    }));

    setFormError("");
  }

  function handleSubmit(
    event: FormEvent<HTMLFormElement>,
  ): void {
    event.preventDefault();

    const parsedBranchId =
      Number(form.branch_id);

    if (
      !Number.isInteger(
        parsedBranchId,
      ) ||
      parsedBranchId <= 0
    ) {
      setFormError(
        "Selecciona una sucursal.",
      );

      return;
    }

    if (!form.code.trim()) {
      setFormError(
        "Ingresa el código de la estación.",
      );

      return;
    }

    if (!form.name.trim()) {
      setFormError(
        "Ingresa el nombre de la estación.",
      );

      return;
    }

    const targetMinutes =
      form.target_minutes.trim() === ""
        ? null
        : Number(
            form.target_minutes,
          );

    if (
      targetMinutes !== null &&
      (
        !Number.isInteger(
          targetMinutes,
        ) ||
        targetMinutes < 1 ||
        targetMinutes > 1440
      )
    ) {
      setFormError(
        "El tiempo objetivo debe estar entre 1 y 1440 minutos.",
      );

      return;
    }

    saveMutation.mutate({
      id:
        editingStation?.id ?? null,

      payload: {
        branch_id:
          parsedBranchId,

        code: form.code
          .trim()
          .toUpperCase(),

        name:
          form.name.trim(),

        station_type:
          form.station_type,

        description:
          nullableText(
            form.description,
          ),

        target_minutes:
          targetMinutes,

        sort_order:
          Number(form.sort_order) ||
          0,

        kds_enabled:
          form.kds_enabled,

        prints_commands:
          form.prints_commands,

        requires_acceptance:
          form.requires_acceptance,

        is_active:
          form.is_active,
      },
    });
  }

  return (
    <section className="stations-page">
      <header className="stations-header">
        <div>
          <span className="stations-header__eyebrow">
            Flujo de preparación
          </span>

          <h1>
            Estaciones de preparación
          </h1>

          <p>
            Define a qué área llegará cada
            producto: cocina, barra,
            cafetería, postres o despacho.
          </p>
        </div>

        {canManage && (
          <button
            type="button"
            className="primary-action"
            onClick={openCreate}
          >
            <Plus size={18} />
            Nueva estación
          </button>
        )}
      </header>

      {notice && (
        <div className="stations-notice stations-notice--success">
          <Check size={18} />

          <span>{notice}</span>

          <button
            type="button"
            onClick={() =>
              setNotice("")
            }
            aria-label="Cerrar mensaje"
          >
            <X size={17} />
          </button>
        </div>
      )}

      {deleteMutation.isError && (
        <div className="stations-notice stations-notice--error">
          <CircleAlert size={18} />

          <span>
            {requestErrorMessage(
              deleteMutation.error,
            )}
          </span>

          <button
            type="button"
            onClick={() =>
              deleteMutation.reset()
            }
            aria-label="Cerrar mensaje"
          >
            <X size={17} />
          </button>
        </div>
      )}

      <section className="stations-branch-bar">
        <div className="stations-branch-select">
          <Building2 size={19} />

          <div>
            <span>Sucursal</span>

            <select
              value={branchId ?? ""}
              onChange={(event) => {
                const value =
                  Number(
                    event.target.value,
                  );

                setBranchId(
                  Number.isInteger(value)
                    ? value
                    : null,
                );
              }}
              disabled={
                branchesQuery.isLoading
              }
            >
              {branches.map(
                (branch) => (
                  <option
                    key={branch.id}
                    value={branch.id}
                  >
                    {branch.name}
                  </option>
                ),
              )}
            </select>
          </div>
        </div>

        <button
          type="button"
          className="stations-refresh"
          onClick={() =>
            void stationsQuery.refetch()
          }
          disabled={
            stationsQuery.isFetching
          }
          aria-label="Actualizar estaciones"
        >
          <RefreshCw
            size={18}
            className={
              stationsQuery.isFetching
                ? "is-spinning"
                : ""
            }
          />
        </button>
      </section>

      <section className="stations-summary">
        <article>
          <ChefHat size={22} />

          <div>
            <span>
              Estaciones registradas
            </span>

            <strong>
              {stations.length}
            </strong>
          </div>
        </article>

        <article>
          <Check size={22} />

          <div>
            <span>
              Estaciones activas
            </span>

            <strong>
              {activeStations}
            </strong>
          </div>
        </article>

        <article>
          <Monitor size={22} />

          <div>
            <span>
              Pantallas KDS
            </span>

            <strong>
              {kdsStations}
            </strong>
          </div>
        </article>

        <article>
          <Printer size={22} />

          <div>
            <span>
              Imprimen comandas
            </span>

            <strong>
              {printingStations}
            </strong>
          </div>
        </article>
      </section>

      <section className="stations-toolbar">
        <div className="stations-search">
          <Search size={18} />

          <input
            type="search"
            value={searchInput}
            onChange={(event) =>
              setSearchInput(
                event.target.value,
              )
            }
            placeholder="Buscar por código, nombre o descripción"
          />

          {searchInput && (
            <button
              type="button"
              onClick={() =>
                setSearchInput("")
              }
              aria-label="Limpiar búsqueda"
            >
              <X size={16} />
            </button>
          )}
        </div>

        <div className="stations-filters">
          <button
            type="button"
            className={
              statusFilter === "ALL"
                ? "active"
                : ""
            }
            onClick={() =>
              setStatusFilter("ALL")
            }
          >
            Todas
          </button>

          <button
            type="button"
            className={
              statusFilter === "ACTIVE"
                ? "active"
                : ""
            }
            onClick={() =>
              setStatusFilter("ACTIVE")
            }
          >
            Activas
          </button>

          <button
            type="button"
            className={
              statusFilter === "INACTIVE"
                ? "active"
                : ""
            }
            onClick={() =>
              setStatusFilter(
                "INACTIVE",
              )
            }
          >
            Inactivas
          </button>
        </div>
      </section>

      {stationsQuery.isLoading && (
        <div className="stations-loading">
          <LoaderCircle
            size={30}
            className="is-spinning"
          />

          <strong>
            Cargando estaciones...
          </strong>
        </div>
      )}

      {stationsQuery.isError && (
        <div className="stations-empty">
          <CircleAlert size={42} />

          <strong>
            No se pudieron cargar las
            estaciones
          </strong>

          <p>
            {requestErrorMessage(
              stationsQuery.error,
            )}
          </p>

          <button
            type="button"
            onClick={() =>
              void stationsQuery.refetch()
            }
          >
            Volver a intentar
          </button>
        </div>
      )}

      {!stationsQuery.isLoading &&
        !stationsQuery.isError &&
        stations.length === 0 && (
          <div className="stations-empty">
            <ChefHat size={44} />

            <strong>
              No encontramos estaciones
            </strong>

            <p>
              Registra las áreas que recibirán
              y prepararán las comandas.
            </p>

            {canManage && (
              <button
                type="button"
                onClick={openCreate}
              >
                Crear estación
              </button>
            )}
          </div>
        )}

      {!stationsQuery.isLoading &&
        !stationsQuery.isError &&
        stations.length > 0 && (
          <div className="stations-grid">
            {stations.map(
              (station) => (
                <article
                  key={station.id}
                  className={
                    station.is_active
                      ? "station-card"
                      : "station-card station-card--inactive"
                  }
                >
                  <header className="station-card__header">
                    <div className="station-card__icon">
                      <StationTypeIcon
                        type={
                          station.station_type
                        }
                      />
                    </div>

                    <span
                      className={
                        station.is_active
                          ? "station-status station-status--active"
                          : "station-status"
                      }
                    >
                      {station.is_active
                        ? "Activa"
                        : "Inactiva"}
                    </span>
                  </header>

                  <div className="station-card__body">
                    <span className="station-card__code">
                      {station.code}
                    </span>

                    <h2>
                      {station.name}
                    </h2>

                    <span className="station-card__type">
                      {stationTypeLabel(
                        station.station_type,
                      )}
                    </span>

                    <p>
                      {station.description ??
                        "Sin descripción registrada."}
                    </p>

                    <div className="station-card__features">
                      <span
                        className={
                          station.kds_enabled
                            ? "enabled"
                            : ""
                        }
                      >
                        <Monitor size={15} />
                        KDS
                      </span>

                      <span
                        className={
                          station.prints_commands
                            ? "enabled"
                            : ""
                        }
                      >
                        <Printer size={15} />
                        Impresión
                      </span>

                      <span
                        className={
                          station.requires_acceptance
                            ? "enabled"
                            : ""
                        }
                      >
                        <ClipboardCheck
                          size={15}
                        />
                        Aceptación
                      </span>
                    </div>

                    <div className="station-card__time">
                      <Clock3 size={16} />

                      <span>
                        Tiempo objetivo
                      </span>

                      <strong>
                        {station.target_minutes !==
                        null
                          ? `${station.target_minutes} min`
                          : "Sin límite"}
                      </strong>
                    </div>
                  </div>

                  {canManage && (
                    <footer className="station-card__actions">
                      <button
                        type="button"
                        onClick={() =>
                          openEdit(
                            station,
                          )
                        }
                      >
                        <Edit3 size={16} />
                        Editar
                      </button>

                      <button
                        type="button"
                        className="station-card__delete"
                        onClick={() =>
                          setDeleteTarget(
                            station,
                          )
                        }
                        aria-label={`Eliminar ${station.name}`}
                      >
                        <Trash2 size={16} />
                      </button>
                    </footer>
                  )}
                </article>
              ),
            )}
          </div>
        )}

      {modalOpen && (
        <div className="stations-modal-backdrop">
          <section
            className="stations-modal"
            role="dialog"
            aria-modal="true"
          >
            <header className="stations-modal__header">
              <div>
                <span>
                  {editingStation
                    ? "Editar estación"
                    : "Nueva estación"}
                </span>

                <h2>
                  {editingStation
                    ? editingStation.name
                    : "Registrar estación"}
                </h2>

                <p>
                  Configura cómo recibirá y
                  procesará las comandas.
                </p>
              </div>

              <button
                type="button"
                onClick={closeModal}
                disabled={
                  saveMutation.isPending
                }
                aria-label="Cerrar formulario"
              >
                <X size={21} />
              </button>
            </header>

            <form
              className="stations-form"
              onSubmit={handleSubmit}
            >
              <div className="stations-form__grid">
                <label className="stations-field stations-field--full">
                  <span>Sucursal *</span>

                  <select
                    value={
                      form.branch_id
                    }
                    onChange={(event) =>
                      updateForm(
                        "branch_id",
                        event.target.value,
                      )
                    }
                    disabled={
                      saveMutation.isPending
                    }
                  >
                    <option value="">
                      Selecciona una sucursal
                    </option>

                    {branches.map(
                      (branch) => (
                        <option
                          key={branch.id}
                          value={branch.id}
                        >
                          {branch.name}
                        </option>
                      ),
                    )}
                  </select>
                </label>

                <label className="stations-field">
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
                    placeholder="COCINA"
                    maxLength={30}
                    disabled={
                      saveMutation.isPending
                    }
                  />
                </label>

                <label className="stations-field">
                  <span>Nombre *</span>

                  <input
                    type="text"
                    value={form.name}
                    onChange={(event) =>
                      updateForm(
                        "name",
                        event.target.value,
                      )
                    }
                    placeholder="Cocina principal"
                    maxLength={120}
                    disabled={
                      saveMutation.isPending
                    }
                  />
                </label>

                <label className="stations-field stations-field--full">
                  <span>
                    Tipo de estación *
                  </span>

                  <select
                    value={
                      form.station_type
                    }
                    onChange={(event) =>
                      updateForm(
                        "station_type",
                        event.target
                          .value as StationType,
                      )
                    }
                    disabled={
                      saveMutation.isPending
                    }
                  >
                    {stationTypeOptions.map(
                      (option) => (
                        <option
                          key={
                            option.value
                          }
                          value={
                            option.value
                          }
                        >
                          {option.label}
                        </option>
                      ),
                    )}
                  </select>
                </label>

                <label className="stations-field stations-field--full">
                  <span>Descripción</span>

                  <textarea
                    value={
                      form.description
                    }
                    onChange={(event) =>
                      updateForm(
                        "description",
                        event.target.value,
                      )
                    }
                    placeholder="Función principal de esta estación"
                    maxLength={255}
                    rows={3}
                    disabled={
                      saveMutation.isPending
                    }
                  />
                </label>

                <label className="stations-field">
                  <span>
                    Tiempo objetivo
                  </span>

                  <input
                    type="number"
                    value={
                      form.target_minutes
                    }
                    onChange={(event) =>
                      updateForm(
                        "target_minutes",
                        event.target.value,
                      )
                    }
                    min={1}
                    max={1440}
                    placeholder="Minutos"
                    disabled={
                      saveMutation.isPending
                    }
                  />
                </label>

                <label className="stations-field">
                  <span>Orden visual</span>

                  <input
                    type="number"
                    value={
                      form.sort_order
                    }
                    onChange={(event) =>
                      updateForm(
                        "sort_order",
                        event.target.value,
                      )
                    }
                    min={0}
                    max={9999}
                    disabled={
                      saveMutation.isPending
                    }
                  />
                </label>
              </div>

              <div className="stations-form__options">
                <label>
                  <input
                    type="checkbox"
                    checked={
                      form.kds_enabled
                    }
                    onChange={(event) =>
                      updateForm(
                        "kds_enabled",
                        event.target.checked,
                      )
                    }
                    disabled={
                      saveMutation.isPending
                    }
                  />

                  <div>
                    <strong>
                      Pantalla KDS
                    </strong>

                    <span>
                      Mostrará los pedidos en
                      una pantalla de cocina.
                    </span>
                  </div>
                </label>

                <label>
                  <input
                    type="checkbox"
                    checked={
                      form.prints_commands
                    }
                    onChange={(event) =>
                      updateForm(
                        "prints_commands",
                        event.target.checked,
                      )
                    }
                    disabled={
                      saveMutation.isPending
                    }
                  />

                  <div>
                    <strong>
                      Imprimir comandas
                    </strong>

                    <span>
                      Enviará automáticamente
                      tickets a la impresora.
                    </span>
                  </div>
                </label>

                <label>
                  <input
                    type="checkbox"
                    checked={
                      form.requires_acceptance
                    }
                    onChange={(event) =>
                      updateForm(
                        "requires_acceptance",
                        event.target.checked,
                      )
                    }
                    disabled={
                      saveMutation.isPending
                    }
                  />

                  <div>
                    <strong>
                      Requiere aceptación
                    </strong>

                    <span>
                      El trabajador debe aceptar
                      el pedido antes de prepararlo.
                    </span>
                  </div>
                </label>

                <label>
                  <input
                    type="checkbox"
                    checked={
                      form.is_active
                    }
                    onChange={(event) =>
                      updateForm(
                        "is_active",
                        event.target.checked,
                      )
                    }
                    disabled={
                      saveMutation.isPending
                    }
                  />

                  <div>
                    <strong>
                      Estación activa
                    </strong>

                    <span>
                      Puede recibir nuevos
                      productos y comandas.
                    </span>
                  </div>
                </label>
              </div>

              {formError && (
                <div className="stations-form__error">
                  <CircleAlert size={18} />
                  <span>{formError}</span>
                </div>
              )}

              <footer className="stations-form__actions">
                <button
                  type="button"
                  className="secondary-action"
                  onClick={closeModal}
                  disabled={
                    saveMutation.isPending
                  }
                >
                  Cancelar
                </button>

                <button
                  type="submit"
                  className="primary-action"
                  disabled={
                    saveMutation.isPending
                  }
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
                      Guardar estación
                    </>
                  )}
                </button>
              </footer>
            </form>
          </section>
        </div>
      )}

      {deleteTarget && (
        <div className="stations-modal-backdrop">
          <section className="stations-delete-dialog">
            <div className="stations-delete-dialog__icon">
              <Trash2 size={25} />
            </div>

            <h2>
              Eliminar estación
            </h2>

            <p>
              Se eliminará{" "}
              <strong>
                {deleteTarget.name}
              </strong>
              . Más adelante esta operación se
              bloqueará cuando tenga productos
              relacionados.
            </p>

            <div className="stations-delete-dialog__actions">
              <button
                type="button"
                className="secondary-action"
                onClick={() =>
                  setDeleteTarget(null)
                }
                disabled={
                  deleteMutation.isPending
                }
              >
                Cancelar
              </button>

              <button
                type="button"
                className="danger-action"
                onClick={() =>
                  deleteMutation.mutate(
                    deleteTarget.id,
                  )
                }
                disabled={
                  deleteMutation.isPending
                }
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

export default PreparationStationsPage;