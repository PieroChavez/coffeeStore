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
  Circle,
  CircleAlert,
  Edit3,
  Grid2X2,
  Layers3,
  LoaderCircle,
  Plus,
  RectangleHorizontal,
  RefreshCw,
  Search,
  Square,
  Trash2,
  UsersRound,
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
  createDiningRoom,
  createRestaurantTable,
  deleteDiningRoom,
  deleteRestaurantTable,
  getDiningRooms,
  getRestaurantTables,
  updateDiningRoom,
  updateRestaurantTable,
} from "../api/seatingApi";

import type {
  DiningRoom,
  DiningRoomPayload,
  RestaurantTable,
  RestaurantTablePayload,
  RestaurantTableShape,
} from "../api/seatingApi";

import { useAuthStore } from "../auth/useAuthStore";

import "./SeatingPage.css";

type ApiErrorResponse = {
  message?: string;
  errors?: Record<string, string[]>;
};

type RoomFormState = {
  branch_id: string;
  code: string;
  name: string;
  description: string;
  floor: string;
  sort_order: string;
  is_active: boolean;
};

type TableFormState = {
  dining_room_id: string;
  code: string;
  name: string;
  capacity: string;
  shape: RestaurantTableShape;
  sort_order: string;
  is_active: boolean;
};

type DeleteTarget =
  | {
      type: "room";
      item: DiningRoom;
    }
  | {
      type: "table";
      item: RestaurantTable;
    }
  | null;

const emptyRoomForm: RoomFormState = {
  branch_id: "",
  code: "",
  name: "",
  description: "",
  floor: "1",
  sort_order: "0",
  is_active: true,
};

const emptyTableForm: TableFormState = {
  dining_room_id: "",
  code: "",
  name: "",
  capacity: "4",
  shape: "SQUARE",
  sort_order: "0",
  is_active: true,
};

function nullableText(value: string): string | null {
  const normalized = value.trim();

  return normalized !== ""
    ? normalized
    : null;
}

function requestErrorMessage(error: unknown): string {
  if (axios.isAxiosError<ApiErrorResponse>(error)) {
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

function roomToForm(room: DiningRoom): RoomFormState {
  return {
    branch_id: String(room.branch_id),
    code: room.code,
    name: room.name,
    description: room.description ?? "",
    floor:
      room.floor !== null
        ? String(room.floor)
        : "",
    sort_order: String(room.sort_order),
    is_active: room.is_active,
  };
}

function tableToForm(
  table: RestaurantTable,
): TableFormState {
  return {
    dining_room_id: String(table.dining_room_id),
    code: table.code,
    name: table.name,
    capacity: String(table.capacity),
    shape: table.shape,
    sort_order: String(table.sort_order),
    is_active: table.is_active,
  };
}

function tableShapeLabel(
  shape: RestaurantTableShape,
): string {
  switch (shape) {
    case "ROUND":
      return "Redonda";

    case "RECTANGULAR":
      return "Rectangular";

    default:
      return "Cuadrada";
  }
}

function TableShapeIcon({
  shape,
}: {
  shape: RestaurantTableShape;
}) {
  if (shape === "ROUND") {
    return <Circle size={26} />;
  }

  if (shape === "RECTANGULAR") {
    return <RectangleHorizontal size={29} />;
  }

  return <Square size={26} />;
}

function SeatingPage() {
  const queryClient = useQueryClient();

  const hasPermission = useAuthStore(
    (state) => state.hasPermission,
  );

  const canManage = hasPermission("tables.manage");

  const [branchId, setBranchId] =
    useState<number | null>(null);

  const [selectedRoomId, setSelectedRoomId] =
    useState<number | null>(null);

  const [search, setSearch] = useState("");

  const [roomModalOpen, setRoomModalOpen] =
    useState(false);

  const [tableModalOpen, setTableModalOpen] =
    useState(false);

  const [editingRoom, setEditingRoom] =
    useState<DiningRoom | null>(null);

  const [editingTable, setEditingTable] =
    useState<RestaurantTable | null>(null);

  const [roomForm, setRoomForm] =
    useState<RoomFormState>(emptyRoomForm);

  const [tableForm, setTableForm] =
    useState<TableFormState>(emptyTableForm);

  const [formError, setFormError] = useState("");
  const [notice, setNotice] = useState("");

  const [deleteTarget, setDeleteTarget] =
    useState<DeleteTarget>(null);

  useEffect(() => {
    document.title =
      "Salones y mesas | Restaurante Pro";
  }, []);

  const branchesQuery = useQuery({
    queryKey: ["branches", "seating-options"],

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
        branches.find((branch) => branch.is_main) ??
        branches[0];

      setBranchId(mainBranch.id);
    }
  }, [
    branchId,
    branches,
  ]);

  const roomsQuery = useQuery({
    queryKey: [
      "dining-rooms",
      branchId,
    ],

    queryFn: () =>
      getDiningRooms({
        branch_id: branchId ?? undefined,
        per_page: 100,
      }),

    enabled: branchId !== null,
    placeholderData: keepPreviousData,
  });

  const rooms =
    roomsQuery.data?.data ?? [];

  useEffect(() => {
    if (rooms.length === 0) {
      setSelectedRoomId(null);
      return;
    }

    const selectedStillExists = rooms.some(
      (room) => room.id === selectedRoomId,
    );

    if (!selectedStillExists) {
      setSelectedRoomId(rooms[0].id);
    }
  }, [
    rooms,
    selectedRoomId,
  ]);

  const tablesQuery = useQuery({
    queryKey: [
      "restaurant-tables",
      selectedRoomId,
    ],

    queryFn: () =>
      getRestaurantTables({
        dining_room_id:
          selectedRoomId ?? undefined,

        per_page: 200,
      }),

    enabled: selectedRoomId !== null,
    placeholderData: keepPreviousData,
  });

  const tables =
    tablesQuery.data?.data ?? [];

  const selectedRoom =
    rooms.find(
      (room) => room.id === selectedRoomId,
    ) ?? null;

  const filteredTables = useMemo(() => {
    const normalizedSearch = search
      .trim()
      .toLowerCase();

    if (!normalizedSearch) {
      return tables;
    }

    return tables.filter((table) => {
      return (
        table.code
          .toLowerCase()
          .includes(normalizedSearch) ||
        table.name
          .toLowerCase()
          .includes(normalizedSearch)
      );
    });
  }, [
    search,
    tables,
  ]);

  const activeTables = tables.filter(
    (table) => table.is_active,
  ).length;

  const totalCapacity = tables.reduce(
    (total, table) =>
      total +
      (table.is_active ? table.capacity : 0),
    0,
  );

  const saveRoomMutation = useMutation({
    mutationFn: async ({
      id,
      payload,
    }: {
      id: number | null;
      payload: DiningRoomPayload;
    }) => {
      if (id !== null) {
        return updateDiningRoom(id, payload);
      }

      return createDiningRoom(payload);
    },

    onSuccess: async (response) => {
      setNotice(response.message);
      setRoomModalOpen(false);
      setEditingRoom(null);
      setRoomForm(emptyRoomForm);
      setFormError("");

      await queryClient.invalidateQueries({
        queryKey: ["dining-rooms"],
      });

      setSelectedRoomId(response.data.id);
    },

    onError: (error) => {
      setFormError(requestErrorMessage(error));
    },
  });

  const saveTableMutation = useMutation({
    mutationFn: async ({
      id,
      payload,
    }: {
      id: number | null;
      payload: RestaurantTablePayload;
    }) => {
      if (id !== null) {
        return updateRestaurantTable(
          id,
          payload,
        );
      }

      return createRestaurantTable(payload);
    },

    onSuccess: async (response) => {
      setNotice(response.message);
      setTableModalOpen(false);
      setEditingTable(null);
      setTableForm(emptyTableForm);
      setFormError("");

      await Promise.all([
        queryClient.invalidateQueries({
          queryKey: ["restaurant-tables"],
        }),

        queryClient.invalidateQueries({
          queryKey: ["dining-rooms"],
        }),
      ]);
    },

    onError: (error) => {
      setFormError(requestErrorMessage(error));
    },
  });

  const deleteRoomMutation = useMutation({
    mutationFn: deleteDiningRoom,

    onSuccess: async (response) => {
      setNotice(response.message);
      setDeleteTarget(null);
      setSelectedRoomId(null);

      await queryClient.invalidateQueries({
        queryKey: ["dining-rooms"],
      });
    },
  });

  const deleteTableMutation = useMutation({
    mutationFn: deleteRestaurantTable,

    onSuccess: async (response) => {
      setNotice(response.message);
      setDeleteTarget(null);

      await Promise.all([
        queryClient.invalidateQueries({
          queryKey: ["restaurant-tables"],
        }),

        queryClient.invalidateQueries({
          queryKey: ["dining-rooms"],
        }),
      ]);
    },
  });

  function openCreateRoom(): void {
    setEditingRoom(null);

    setRoomForm({
      ...emptyRoomForm,

      branch_id:
        branchId !== null
          ? String(branchId)
          : "",
    });

    setFormError("");
    setRoomModalOpen(true);
  }

  function openEditRoom(room: DiningRoom): void {
    setEditingRoom(room);
    setRoomForm(roomToForm(room));
    setFormError("");
    setRoomModalOpen(true);
  }

  function openCreateTable(): void {
    if (selectedRoomId === null) {
      return;
    }

    const nextOrder =
      tables.length > 0
        ? Math.max(
            ...tables.map(
              (table) => table.sort_order,
            ),
          ) + 1
        : 1;

    const nextNumber =
      tables.length + 1;

    setEditingTable(null);

    setTableForm({
      ...emptyTableForm,

      dining_room_id:
        String(selectedRoomId),

      code: `MESA-${String(
        nextNumber,
      ).padStart(2, "0")}`,

      name: `Mesa ${String(
        nextNumber,
      ).padStart(2, "0")}`,

      sort_order: String(nextOrder),
    });

    setFormError("");
    setTableModalOpen(true);
  }

  function openEditTable(
    table: RestaurantTable,
  ): void {
    setEditingTable(table);
    setTableForm(tableToForm(table));
    setFormError("");
    setTableModalOpen(true);
  }

  function handleRoomSubmit(
    event: FormEvent<HTMLFormElement>,
  ): void {
    event.preventDefault();

    const parsedBranchId = Number(
      roomForm.branch_id,
    );

    if (
      !Number.isInteger(parsedBranchId) ||
      parsedBranchId <= 0
    ) {
      setFormError(
        "Selecciona una sucursal.",
      );

      return;
    }

    if (!roomForm.code.trim()) {
      setFormError(
        "Ingresa el código del salón.",
      );

      return;
    }

    if (!roomForm.name.trim()) {
      setFormError(
        "Ingresa el nombre del salón.",
      );

      return;
    }

    saveRoomMutation.mutate({
      id: editingRoom?.id ?? null,

      payload: {
        branch_id: parsedBranchId,

        code: roomForm.code
          .trim()
          .toUpperCase(),

        name: roomForm.name.trim(),

        description:
          nullableText(roomForm.description),

        floor:
          roomForm.floor.trim() !== ""
            ? Number(roomForm.floor)
            : null,

        sort_order:
          Number(roomForm.sort_order) || 0,

        is_active:
          roomForm.is_active,
      },
    });
  }

  function handleTableSubmit(
    event: FormEvent<HTMLFormElement>,
  ): void {
    event.preventDefault();

    const diningRoomId = Number(
      tableForm.dining_room_id,
    );

    const capacity = Number(
      tableForm.capacity,
    );

    if (
      !Number.isInteger(diningRoomId) ||
      diningRoomId <= 0
    ) {
      setFormError(
        "Selecciona un salón.",
      );

      return;
    }

    if (!tableForm.code.trim()) {
      setFormError(
        "Ingresa el código de la mesa.",
      );

      return;
    }

    if (!tableForm.name.trim()) {
      setFormError(
        "Ingresa el nombre de la mesa.",
      );

      return;
    }

    if (
      !Number.isInteger(capacity) ||
      capacity < 1 ||
      capacity > 30
    ) {
      setFormError(
        "La capacidad debe estar entre 1 y 30 personas.",
      );

      return;
    }

    saveTableMutation.mutate({
      id: editingTable?.id ?? null,

      payload: {
        dining_room_id: diningRoomId,

        code: tableForm.code
          .trim()
          .toUpperCase(),

        name: tableForm.name.trim(),

        capacity,

        shape: tableForm.shape,

        sort_order:
          Number(tableForm.sort_order) || 0,

        is_active:
          tableForm.is_active,
      },
    });
  }

  function confirmDelete(): void {
    if (!deleteTarget) {
      return;
    }

    if (deleteTarget.type === "room") {
      deleteRoomMutation.mutate(
        deleteTarget.item.id,
      );

      return;
    }

    deleteTableMutation.mutate(
      deleteTarget.item.id,
    );
  }

  const deleting =
    deleteRoomMutation.isPending ||
    deleteTableMutation.isPending;

  const deleteError =
    deleteRoomMutation.error ??
    deleteTableMutation.error;

  return (
    <section className="seating-page">
      <header className="seating-header">
        <div>
          <span className="seating-header__eyebrow">
            Organización del restaurante
          </span>

          <h1>Salones y mesas</h1>

          <p>
            Organiza las áreas donde los mozos
            registrarán los pedidos y atenderán a
            los clientes.
          </p>
        </div>

        {canManage && (
          <button
            type="button"
            className="primary-action"
            onClick={openCreateRoom}
          >
            <Plus size={18} />
            Nuevo salón
          </button>
        )}
      </header>

      {notice && (
        <div className="seating-notice seating-notice--success">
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

      {deleteError && (
        <div className="seating-notice seating-notice--error">
          <CircleAlert size={18} />

          <span>
            {requestErrorMessage(deleteError)}
          </span>

          <button
            type="button"
            onClick={() => {
              deleteRoomMutation.reset();
              deleteTableMutation.reset();
            }}
            aria-label="Cerrar mensaje"
          >
            <X size={17} />
          </button>
        </div>
      )}

      <section className="seating-branch-bar">
        <div className="seating-branch-select">
          <Building2 size={18} />

          <div>
            <span>Sucursal</span>

            <select
              value={branchId ?? ""}
              onChange={(event) => {
                const value =
                  Number(event.target.value);

                setBranchId(
                  Number.isInteger(value)
                    ? value
                    : null,
                );

                setSelectedRoomId(null);
              }}
              disabled={branchesQuery.isLoading}
            >
              {branches.map((branch) => (
                <option
                  key={branch.id}
                  value={branch.id}
                >
                  {branch.name}
                </option>
              ))}
            </select>
          </div>
        </div>

        <button
          type="button"
          className="seating-refresh"
          onClick={() => {
            void roomsQuery.refetch();
            void tablesQuery.refetch();
          }}
          disabled={
            roomsQuery.isFetching ||
            tablesQuery.isFetching
          }
          aria-label="Actualizar información"
        >
          <RefreshCw
            size={18}
            className={
              roomsQuery.isFetching ||
              tablesQuery.isFetching
                ? "is-spinning"
                : ""
            }
          />
        </button>
      </section>

      <div className="seating-layout">
        <aside className="rooms-panel">
          <header className="rooms-panel__header">
            <div>
              <span>Áreas de atención</span>
              <strong>Salones</strong>
            </div>

            <span className="rooms-count">
              {rooms.length}
            </span>
          </header>

          {roomsQuery.isLoading && (
            <div className="rooms-panel__loading">
              <LoaderCircle
                size={25}
                className="is-spinning"
              />

              <span>Cargando salones...</span>
            </div>
          )}

          {!roomsQuery.isLoading &&
            rooms.length === 0 && (
              <div className="rooms-panel__empty">
                <Layers3 size={34} />

                <strong>
                  No hay salones registrados
                </strong>

                <span>
                  Crea el primer salón de esta
                  sucursal.
                </span>

                {canManage && (
                  <button
                    type="button"
                    onClick={openCreateRoom}
                  >
                    Crear salón
                  </button>
                )}
              </div>
            )}

          <div className="rooms-list">
            {rooms.map((room) => (
              <button
                key={room.id}
                type="button"
                className={
                  room.id === selectedRoomId
                    ? "room-item room-item--active"
                    : "room-item"
                }
                onClick={() =>
                  setSelectedRoomId(room.id)
                }
              >
                <div className="room-item__icon">
                  <Grid2X2 size={19} />
                </div>

                <div className="room-item__content">
                  <strong>{room.name}</strong>

                  <span>
                    {room.tables_count} mesa
                    {room.tables_count === 1
                      ? ""
                      : "s"}
                  </span>
                </div>

                <span
                  className={
                    room.is_active
                      ? "room-item__status room-item__status--active"
                      : "room-item__status"
                  }
                />
              </button>
            ))}
          </div>
        </aside>

        <section className="tables-panel">
          {!selectedRoom && (
            <div className="tables-panel__empty">
              <Grid2X2 size={44} />

              <strong>
                Selecciona un salón
              </strong>

              <p>
                Elige un salón para visualizar y
                administrar sus mesas.
              </p>
            </div>
          )}

          {selectedRoom && (
            <>
              <header className="tables-panel__header">
                <div>
                  <span>
                    {selectedRoom.code}
                  </span>

                  <h2>{selectedRoom.name}</h2>

                  <p>
                    {selectedRoom.description ??
                      "Sin descripción registrada."}
                  </p>
                </div>

                <div className="tables-panel__actions">
                  {canManage && (
                    <>
                      <button
                        type="button"
                        className="secondary-action"
                        onClick={() =>
                          openEditRoom(
                            selectedRoom,
                          )
                        }
                      >
                        <Edit3 size={17} />
                        Editar salón
                      </button>

                      <button
                        type="button"
                        className="primary-action"
                        onClick={openCreateTable}
                      >
                        <Plus size={18} />
                        Nueva mesa
                      </button>
                    </>
                  )}
                </div>
              </header>

              <div className="seating-summary">
                <article>
                  <Grid2X2 size={21} />

                  <div>
                    <span>Total de mesas</span>
                    <strong>{tables.length}</strong>
                  </div>
                </article>

                <article>
                  <Check size={21} />

                  <div>
                    <span>Mesas activas</span>
                    <strong>
                      {activeTables}
                    </strong>
                  </div>
                </article>

                <article>
                  <UsersRound size={21} />

                  <div>
                    <span>
                      Capacidad total
                    </span>

                    <strong>
                      {totalCapacity} personas
                    </strong>
                  </div>
                </article>
              </div>

              <div className="tables-toolbar">
                <div className="tables-search">
                  <Search size={18} />

                  <input
                    type="search"
                    value={search}
                    onChange={(event) =>
                      setSearch(
                        event.target.value,
                      )
                    }
                    placeholder="Buscar mesa por nombre o código"
                  />

                  {search && (
                    <button
                      type="button"
                      onClick={() =>
                        setSearch("")
                      }
                      aria-label="Limpiar búsqueda"
                    >
                      <X size={16} />
                    </button>
                  )}
                </div>
              </div>

              {tablesQuery.isLoading && (
                <div className="tables-panel__loading">
                  <LoaderCircle
                    size={28}
                    className="is-spinning"
                  />

                  <strong>
                    Cargando mesas...
                  </strong>
                </div>
              )}

              {!tablesQuery.isLoading &&
                filteredTables.length === 0 && (
                  <div className="tables-panel__empty">
                    <Square size={42} />

                    <strong>
                      No encontramos mesas
                    </strong>

                    <p>
                      Registra una nueva mesa o
                      cambia el término de búsqueda.
                    </p>

                    {canManage && (
                      <button
                        type="button"
                        onClick={openCreateTable}
                      >
                        Crear mesa
                      </button>
                    )}
                  </div>
                )}

              {!tablesQuery.isLoading &&
                filteredTables.length > 0 && (
                  <div className="tables-grid">
                    {filteredTables.map(
                      (table) => (
                        <article
                          key={table.id}
                          className={
                            table.is_active
                              ? "table-card"
                              : "table-card table-card--inactive"
                          }
                        >
                          <header className="table-card__header">
                            <div className="table-card__shape">
                              <TableShapeIcon
                                shape={table.shape}
                              />
                            </div>

                            <span
                              className={
                                table.is_active
                                  ? "table-status table-status--active"
                                  : "table-status"
                              }
                            >
                              {table.is_active
                                ? "Activa"
                                : "Inactiva"}
                            </span>
                          </header>

                          <div className="table-card__body">
                            <span>
                              {table.code}
                            </span>

                            <h3>
                              {table.name}
                            </h3>

                            <div className="table-card__details">
                              <span>
                                <UsersRound
                                  size={15}
                                />

                                {table.capacity}{" "}
                                persona
                                {table.capacity === 1
                                  ? ""
                                  : "s"}
                              </span>

                              <span>
                                <Grid2X2
                                  size={15}
                                />

                                {tableShapeLabel(
                                  table.shape,
                                )}
                              </span>
                            </div>
                          </div>

                          {canManage && (
                            <footer className="table-card__actions">
                              <button
                                type="button"
                                onClick={() =>
                                  openEditTable(
                                    table,
                                  )
                                }
                                title="Editar mesa"
                              >
                                <Edit3
                                  size={16}
                                />
                                Editar
                              </button>

                              <button
                                type="button"
                                className="table-card__delete"
                                onClick={() =>
                                  setDeleteTarget({
                                    type: "table",
                                    item: table,
                                  })
                                }
                                title="Eliminar mesa"
                              >
                                <Trash2
                                  size={16}
                                />
                              </button>
                            </footer>
                          )}
                        </article>
                      ),
                    )}
                  </div>
                )}

              {canManage &&
                selectedRoom.tables_count === 0 && (
                  <button
                    type="button"
                    className="delete-room-action"
                    onClick={() =>
                      setDeleteTarget({
                        type: "room",
                        item: selectedRoom,
                      })
                    }
                  >
                    <Trash2 size={17} />
                    Eliminar salón vacío
                  </button>
                )}
            </>
          )}
        </section>
      </div>

      {roomModalOpen && (
        <div className="seating-modal-backdrop">
          <section className="seating-modal">
            <header className="seating-modal__header">
              <div>
                <span>
                  {editingRoom
                    ? "Editar salón"
                    : "Nuevo salón"}
                </span>

                <h2>
                  {editingRoom
                    ? editingRoom.name
                    : "Registrar salón"}
                </h2>

                <p>
                  Define un área física donde se
                  ubicarán las mesas.
                </p>
              </div>

              <button
                type="button"
                onClick={() =>
                  setRoomModalOpen(false)
                }
                disabled={
                  saveRoomMutation.isPending
                }
                aria-label="Cerrar formulario"
              >
                <X size={21} />
              </button>
            </header>

            <form
              className="seating-form"
              onSubmit={handleRoomSubmit}
            >
              <div className="seating-form__grid">
                <label className="seating-field seating-field--full">
                  <span>Sucursal *</span>

                  <select
                    value={roomForm.branch_id}
                    onChange={(event) =>
                      setRoomForm(
                        (current) => ({
                          ...current,

                          branch_id:
                            event.target.value,
                        }),
                      )
                    }
                    disabled={
                      saveRoomMutation.isPending
                    }
                  >
                    <option value="">
                      Selecciona una sucursal
                    </option>

                    {branches.map((branch) => (
                      <option
                        key={branch.id}
                        value={branch.id}
                      >
                        {branch.name}
                      </option>
                    ))}
                  </select>
                </label>

                <label className="seating-field">
                  <span>Código *</span>

                  <input
                    type="text"
                    value={roomForm.code}
                    onChange={(event) =>
                      setRoomForm(
                        (current) => ({
                          ...current,

                          code: event.target.value
                            .toUpperCase()
                            .replace(
                              /[^A-Z0-9_-]/g,
                              "",
                            ),
                        }),
                      )
                    }
                    placeholder="SALON-PRINCIPAL"
                    maxLength={30}
                    disabled={
                      saveRoomMutation.isPending
                    }
                  />
                </label>

                <label className="seating-field">
                  <span>Nombre *</span>

                  <input
                    type="text"
                    value={roomForm.name}
                    onChange={(event) =>
                      setRoomForm(
                        (current) => ({
                          ...current,

                          name:
                            event.target.value,
                        }),
                      )
                    }
                    placeholder="Salón Principal"
                    maxLength={120}
                    disabled={
                      saveRoomMutation.isPending
                    }
                  />
                </label>

                <label className="seating-field seating-field--full">
                  <span>Descripción</span>

                  <textarea
                    value={roomForm.description}
                    onChange={(event) =>
                      setRoomForm(
                        (current) => ({
                          ...current,

                          description:
                            event.target.value,
                        }),
                      )
                    }
                    placeholder="Descripción o ubicación del salón"
                    maxLength={255}
                    rows={3}
                    disabled={
                      saveRoomMutation.isPending
                    }
                  />
                </label>

                <label className="seating-field">
                  <span>Piso</span>

                  <input
                    type="number"
                    value={roomForm.floor}
                    onChange={(event) =>
                      setRoomForm(
                        (current) => ({
                          ...current,

                          floor:
                            event.target.value,
                        }),
                      )
                    }
                    min={-10}
                    max={100}
                    disabled={
                      saveRoomMutation.isPending
                    }
                  />
                </label>

                <label className="seating-field">
                  <span>Orden visual</span>

                  <input
                    type="number"
                    value={roomForm.sort_order}
                    onChange={(event) =>
                      setRoomForm(
                        (current) => ({
                          ...current,

                          sort_order:
                            event.target.value,
                        }),
                      )
                    }
                    min={0}
                    max={9999}
                    disabled={
                      saveRoomMutation.isPending
                    }
                  />
                </label>
              </div>

              <label className="seating-switch">
                <input
                  type="checkbox"
                  checked={roomForm.is_active}
                  onChange={(event) =>
                    setRoomForm(
                      (current) => ({
                        ...current,

                        is_active:
                          event.target.checked,
                      }),
                    )
                  }
                  disabled={
                    saveRoomMutation.isPending
                  }
                />

                <div>
                  <strong>Salón activo</strong>

                  <span>
                    Permitirá registrar y atender
                    pedidos en sus mesas.
                  </span>
                </div>
              </label>

              {formError && (
                <div className="seating-form__error">
                  <CircleAlert size={18} />
                  {formError}
                </div>
              )}

              <footer className="seating-form__actions">
                <button
                  type="button"
                  className="secondary-action"
                  onClick={() =>
                    setRoomModalOpen(false)
                  }
                  disabled={
                    saveRoomMutation.isPending
                  }
                >
                  Cancelar
                </button>

                <button
                  type="submit"
                  className="primary-action"
                  disabled={
                    saveRoomMutation.isPending
                  }
                >
                  {saveRoomMutation.isPending ? (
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
                      Guardar salón
                    </>
                  )}
                </button>
              </footer>
            </form>
          </section>
        </div>
      )}

      {tableModalOpen && (
        <div className="seating-modal-backdrop">
          <section className="seating-modal seating-modal--table">
            <header className="seating-modal__header">
              <div>
                <span>
                  {editingTable
                    ? "Editar mesa"
                    : "Nueva mesa"}
                </span>

                <h2>
                  {editingTable
                    ? editingTable.name
                    : "Registrar mesa"}
                </h2>

                <p>
                  Configura la capacidad y forma de
                  la mesa.
                </p>
              </div>

              <button
                type="button"
                onClick={() =>
                  setTableModalOpen(false)
                }
                disabled={
                  saveTableMutation.isPending
                }
                aria-label="Cerrar formulario"
              >
                <X size={21} />
              </button>
            </header>

            <form
              className="seating-form"
              onSubmit={handleTableSubmit}
            >
              <div className="seating-form__grid">
                <label className="seating-field seating-field--full">
                  <span>Salón *</span>

                  <select
                    value={
                      tableForm.dining_room_id
                    }
                    onChange={(event) =>
                      setTableForm(
                        (current) => ({
                          ...current,

                          dining_room_id:
                            event.target.value,
                        }),
                      )
                    }
                    disabled={
                      saveTableMutation.isPending
                    }
                  >
                    {rooms.map((room) => (
                      <option
                        key={room.id}
                        value={room.id}
                      >
                        {room.name}
                      </option>
                    ))}
                  </select>
                </label>

                <label className="seating-field">
                  <span>Código *</span>

                  <input
                    type="text"
                    value={tableForm.code}
                    onChange={(event) =>
                      setTableForm(
                        (current) => ({
                          ...current,

                          code: event.target.value
                            .toUpperCase()
                            .replace(
                              /[^A-Z0-9_-]/g,
                              "",
                            ),
                        }),
                      )
                    }
                    placeholder="MESA-01"
                    maxLength={30}
                    disabled={
                      saveTableMutation.isPending
                    }
                  />
                </label>

                <label className="seating-field">
                  <span>Nombre *</span>

                  <input
                    type="text"
                    value={tableForm.name}
                    onChange={(event) =>
                      setTableForm(
                        (current) => ({
                          ...current,

                          name:
                            event.target.value,
                        }),
                      )
                    }
                    placeholder="Mesa 01"
                    maxLength={100}
                    disabled={
                      saveTableMutation.isPending
                    }
                  />
                </label>

                <label className="seating-field">
                  <span>
                    Capacidad de personas *
                  </span>

                  <input
                    type="number"
                    value={tableForm.capacity}
                    onChange={(event) =>
                      setTableForm(
                        (current) => ({
                          ...current,

                          capacity:
                            event.target.value,
                        }),
                      )
                    }
                    min={1}
                    max={30}
                    disabled={
                      saveTableMutation.isPending
                    }
                  />
                </label>

                <label className="seating-field">
                  <span>Forma</span>

                  <select
                    value={tableForm.shape}
                    onChange={(event) =>
                      setTableForm(
                        (current) => ({
                          ...current,

                          shape:
                            event.target
                              .value as RestaurantTableShape,
                        }),
                      )
                    }
                    disabled={
                      saveTableMutation.isPending
                    }
                  >
                    <option value="SQUARE">
                      Cuadrada
                    </option>

                    <option value="ROUND">
                      Redonda
                    </option>

                    <option value="RECTANGULAR">
                      Rectangular
                    </option>
                  </select>
                </label>

                <label className="seating-field seating-field--full">
                  <span>Orden visual</span>

                  <input
                    type="number"
                    value={tableForm.sort_order}
                    onChange={(event) =>
                      setTableForm(
                        (current) => ({
                          ...current,

                          sort_order:
                            event.target.value,
                        }),
                      )
                    }
                    min={0}
                    max={9999}
                    disabled={
                      saveTableMutation.isPending
                    }
                  />
                </label>
              </div>

              <label className="seating-switch">
                <input
                  type="checkbox"
                  checked={tableForm.is_active}
                  onChange={(event) =>
                    setTableForm(
                      (current) => ({
                        ...current,

                        is_active:
                          event.target.checked,
                      }),
                    )
                  }
                  disabled={
                    saveTableMutation.isPending
                  }
                />

                <div>
                  <strong>Mesa activa</strong>

                  <span>
                    Podrá ser utilizada para nuevas
                    atenciones y pedidos.
                  </span>
                </div>
              </label>

              {formError && (
                <div className="seating-form__error">
                  <CircleAlert size={18} />
                  {formError}
                </div>
              )}

              <footer className="seating-form__actions">
                <button
                  type="button"
                  className="secondary-action"
                  onClick={() =>
                    setTableModalOpen(false)
                  }
                  disabled={
                    saveTableMutation.isPending
                  }
                >
                  Cancelar
                </button>

                <button
                  type="submit"
                  className="primary-action"
                  disabled={
                    saveTableMutation.isPending
                  }
                >
                  {saveTableMutation.isPending ? (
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
                      Guardar mesa
                    </>
                  )}
                </button>
              </footer>
            </form>
          </section>
        </div>
      )}

      {deleteTarget && (
        <div className="seating-modal-backdrop">
          <section className="seating-delete-dialog">
            <div className="seating-delete-dialog__icon">
              <Trash2 size={25} />
            </div>

            <h2>
              Eliminar{" "}
              {deleteTarget.type === "room"
                ? "salón"
                : "mesa"}
            </h2>

            <p>
              Se eliminará{" "}
              <strong>
                {deleteTarget.item.name}
              </strong>
              . Esta acción conservará el registro
              internamente mediante eliminación
              lógica.
            </p>

            <div className="seating-delete-dialog__actions">
              <button
                type="button"
                className="secondary-action"
                onClick={() =>
                  setDeleteTarget(null)
                }
                disabled={deleting}
              >
                Cancelar
              </button>

              <button
                type="button"
                className="danger-action"
                onClick={confirmDelete}
                disabled={deleting}
              >
                {deleting ? (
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

export default SeatingPage;