import { useEffect, useMemo, useState } from "react";
import type { FormEvent } from "react";

import {
  Check,
  ChefHat,
  CircleAlert,
  Clock3,
  CreditCard,
  LoaderCircle,
  Minus,
  Plus,
  ReceiptText,
  RefreshCw,
  Search,
  Send,
  ShoppingBag,
  Table2,
  UsersRound,
  UtensilsCrossed,
  X,
} from "lucide-react";

import {
  useMutation,
  useQuery,
  useQueryClient,
} from "@tanstack/react-query";

import { getBranches } from "../api/branchesApi";
import {
  deliverPreparationTicket,
  getOperationalMenu,
  getOperationalTables,
  getTableSession,
  openTableSession,
  requestTableBill,
  sendOrderCommand,
} from "../api/operationsApi";
import type {
  OperationalMenuItem,
  OperationalRoom,
  OperationalTable,
} from "../api/operationsApi";
import { useAuthStore } from "../auth/useAuthStore";
import { apiErrorMessage } from "../utils/apiError";
import {
  elapsedMinutes,
  formatMoney,
  formatTime,
  pluralize,
} from "../utils/format";

import "./OrdersPage.css";

type CartLine = {
  item: OperationalMenuItem;
  quantity: number;
  notes: string;
};

type OpenTarget = {
  room: OperationalRoom;
  table: OperationalTable;
} | null;

const ticketLabels: Record<string, string> = {
  RECEIVED: "Recibido",
  ACCEPTED: "Aceptado",
  PREPARING: "Preparando",
  READY: "Listo",
  DISPATCHED: "Con el mozo",
  DELIVERED: "Entregado",
  CANCELLED: "Cancelado",
};

function tableStatusLabel(status: OperationalTable["status"]): string {
  if (status === "OCCUPIED") {
    return "Ocupada";
  }

  if (status === "PAYMENT_PENDING") {
    return "Cuenta solicitada";
  }

  return "Disponible";
}

function OrdersPage() {
  const queryClient = useQueryClient();
  const hasPermission = useAuthStore((state) => state.hasPermission);

  const canCreate = hasPermission("orders.create");
  const canUpdate = hasPermission("orders.update");

  const [branchId, setBranchId] = useState<number | null>(null);
  const [roomId, setRoomId] = useState<number | null>(null);
  const [selectedSessionId, setSelectedSessionId] = useState<number | null>(null);
  const [openTarget, setOpenTarget] = useState<OpenTarget>(null);
  const [guestCount, setGuestCount] = useState("2");
  const [openingNotes, setOpeningNotes] = useState("");
  const [activeCategoryId, setActiveCategoryId] = useState<number | null>(null);
  const [menuSearch, setMenuSearch] = useState("");
  const [commandNotes, setCommandNotes] = useState("");
  const [cart, setCart] = useState<Record<number, CartLine>>({});
  const [notice, setNotice] = useState("");
  const [error, setError] = useState("");

  useEffect(() => {
    document.title = "Pedidos | Restaurante Pro";
  }, []);

  const branchesQuery = useQuery({
    queryKey: ["branches", "operations"],
    queryFn: () => getBranches({ is_active: true, per_page: 100 }),
  });

  const branches = branchesQuery.data?.data ?? [];

  useEffect(() => {
    if (branchId === null && branches.length > 0) {
      const main = branches.find((branch) => branch.is_main) ?? branches[0];
      setBranchId(main.id);
    }
  }, [branchId, branches]);

  const tablesQuery = useQuery({
    queryKey: ["operational-tables", branchId],
    queryFn: () => getOperationalTables(branchId as number),
    enabled: branchId !== null,
    refetchInterval: 7000,
  });

  const rooms = tablesQuery.data?.data ?? [];

  useEffect(() => {
    if (rooms.length === 0) {
      setRoomId(null);
      return;
    }

    if (!rooms.some((room) => room.id === roomId)) {
      setRoomId(rooms[0].id);
    }
  }, [roomId, rooms]);

  const selectedRoom = rooms.find((room) => room.id === roomId) ?? null;

  const menuQuery = useQuery({
    queryKey: ["operational-menu", branchId],
    queryFn: () => getOperationalMenu(branchId as number),
    enabled: branchId !== null,
  });

  const categories = menuQuery.data?.data ?? [];

  useEffect(() => {
    if (categories.length === 0) {
      setActiveCategoryId(null);
      return;
    }

    if (!categories.some((category) => category.id === activeCategoryId)) {
      setActiveCategoryId(categories[0].id);
    }
  }, [activeCategoryId, categories]);

  const sessionQuery = useQuery({
    queryKey: ["table-session", selectedSessionId],
    queryFn: () => getTableSession(selectedSessionId as number),
    enabled: selectedSessionId !== null,
    refetchInterval: 5000,
  });

  const session = sessionQuery.data?.data ?? null;

  const filteredItems = useMemo(() => {
    const normalized = menuSearch.trim().toLowerCase();
    const source = normalized
      ? categories.flatMap((category) => category.items)
      : categories.find((category) => category.id === activeCategoryId)?.items ?? [];

    if (!normalized) {
      return source;
    }

    return source.filter((item) =>
      `${item.code} ${item.name} ${item.description ?? ""}`
        .toLowerCase()
        .includes(normalized),
    );
  }, [activeCategoryId, categories, menuSearch]);

  const cartLines = Object.values(cart);
  const cartTotal = cartLines.reduce(
    (total, line) => total + line.item.price * line.quantity,
    0,
  );

  const allTickets =
    session?.commands?.flatMap((command) => command.preparation_tickets ?? []) ?? [];

  const pendingTickets = allTickets.filter(
    (ticket) => !["DELIVERED", "CANCELLED"].includes(ticket.status),
  );

  const dispatchedTickets = allTickets.filter(
    (ticket) => ticket.status === "DISPATCHED",
  );

  const openMutation = useMutation({
    mutationFn: openTableSession,
    onSuccess: async (response) => {
      setNotice(response.message);
      setError("");
      setOpenTarget(null);
      setGuestCount("2");
      setOpeningNotes("");
      setSelectedSessionId(response.data.id);
      await queryClient.invalidateQueries({ queryKey: ["operational-tables"] });
    },
    onError: (mutationError) => setError(apiErrorMessage(mutationError)),
  });

  const commandMutation = useMutation({
    mutationFn: ({
      sessionId,
      payload,
    }: {
      sessionId: number;
      payload: Parameters<typeof sendOrderCommand>[1];
    }) => sendOrderCommand(sessionId, payload),
    onSuccess: async (response) => {
      setNotice(response.message);
      setError("");
      setCart({});
      setCommandNotes("");
      await Promise.all([
        queryClient.invalidateQueries({ queryKey: ["table-session"] }),
        queryClient.invalidateQueries({ queryKey: ["operational-tables"] }),
      ]);
    },
    onError: (mutationError) => setError(apiErrorMessage(mutationError)),
  });

  const billMutation = useMutation({
    mutationFn: requestTableBill,
    onSuccess: async (response) => {
      setNotice(response.message);
      setError("");
      await Promise.all([
        queryClient.invalidateQueries({ queryKey: ["table-session"] }),
        queryClient.invalidateQueries({ queryKey: ["operational-tables"] }),
        queryClient.invalidateQueries({ queryKey: ["pending-accounts"] }),
      ]);
    },
    onError: (mutationError) => setError(apiErrorMessage(mutationError)),
  });

  const deliverMutation = useMutation({
    mutationFn: deliverPreparationTicket,
    onSuccess: async (response) => {
      setNotice(response.message);
      setError("");
      await queryClient.invalidateQueries({ queryKey: ["table-session"] });
    },
    onError: (mutationError) => setError(apiErrorMessage(mutationError)),
  });

  function handleTableClick(room: OperationalRoom, table: OperationalTable): void {
    setNotice("");
    setError("");

    if (table.status === "AVAILABLE") {
      if (canCreate) {
        setOpenTarget({ room, table });
      }
      return;
    }

    if (table.active_session) {
      setSelectedSessionId(table.active_session.id);
    }
  }

  function handleOpenSubmit(event: FormEvent<HTMLFormElement>): void {
    event.preventDefault();

    if (!branchId || !openTarget) {
      return;
    }

    const guests = Number(guestCount);

    if (!Number.isInteger(guests) || guests < 1 || guests > 100) {
      setError("La cantidad de personas debe estar entre 1 y 100.");
      return;
    }

    openMutation.mutate({
      branch_id: branchId,
      dining_room_id: openTarget.room.id,
      restaurant_table_id: openTarget.table.id,
      guest_count: guests,
      notes: openingNotes.trim() || null,
    });
  }

  function addItem(item: OperationalMenuItem): void {
    setCart((current) => {
      const existing = current[item.branch_menu_item_id];

      return {
        ...current,
        [item.branch_menu_item_id]: {
          item,
          quantity: (existing?.quantity ?? 0) + 1,
          notes: existing?.notes ?? "",
        },
      };
    });
  }

  function changeQuantity(id: number, delta: number): void {
    setCart((current) => {
      const line = current[id];

      if (!line) {
        return current;
      }

      const nextQuantity = line.quantity + delta;
      const next = { ...current };

      if (nextQuantity <= 0) {
        delete next[id];
      } else {
        next[id] = { ...line, quantity: nextQuantity };
      }

      return next;
    });
  }

  function updateLineNotes(id: number, notes: string): void {
    setCart((current) => ({
      ...current,
      [id]: { ...current[id], notes },
    }));
  }

  function submitCommand(): void {
    if (!session || cartLines.length === 0) {
      return;
    }

    commandMutation.mutate({
      sessionId: session.id,
      payload: {
        notes: commandNotes.trim() || null,
        items: cartLines.map((line) => ({
          branch_menu_item_id: line.item.branch_menu_item_id,
          quantity: line.quantity,
          notes: line.notes.trim() || null,
        })),
      },
    });
  }

  return (
    <section className="op-page orders-page">
      <header className="op-page-header">
        <div>
          <span className="op-page-header__eyebrow">Atención en salón</span>
          <h1>Pedidos del mozo</h1>
          <p>
            Abre una mesa, registra platos, envía comandas y sigue el estado de
            preparación hasta solicitar la cuenta.
          </p>
        </div>

        <button
          type="button"
          className="op-secondary"
          onClick={() => {
            void tablesQuery.refetch();
            void sessionQuery.refetch();
          }}
        >
          <RefreshCw
            size={17}
            className={tablesQuery.isFetching ? "op-spinner" : ""}
          />
          Actualizar
        </button>
      </header>

      {notice && (
        <div className="op-notice op-notice--success">
          <Check size={18} />
          <span>{notice}</span>
          <button type="button" onClick={() => setNotice("")}>
            <X size={17} />
          </button>
        </div>
      )}

      {error && (
        <div className="op-notice op-notice--error">
          <CircleAlert size={18} />
          <span>{error}</span>
          <button type="button" onClick={() => setError("")}>
            <X size={17} />
          </button>
        </div>
      )}

      <div className="op-toolbar">
        <div className="op-toolbar__group op-toolbar__group--grow">
          <Table2 size={19} />
          <select
            className="op-select"
            value={branchId ?? ""}
            onChange={(event) => {
              setBranchId(Number(event.target.value));
              setSelectedSessionId(null);
              setCart({});
            }}
          >
            {branches.map((branch) => (
              <option key={branch.id} value={branch.id}>
                {branch.name}
              </option>
            ))}
          </select>
        </div>

        <div className="orders-status-legend">
          <span><i className="available" />Disponible</span>
          <span><i className="occupied" />Ocupada</span>
          <span><i className="payment" />Por cobrar</span>
        </div>
      </div>

      <div className="orders-layout">
        <section className="orders-tables op-card">
          <header className="orders-panel-header">
            <div>
              <span>Mapa de atención</span>
              <strong>Salones y mesas</strong>
            </div>
            <span>{rooms.reduce((total, room) => total + room.tables.length, 0)}</span>
          </header>

          <div className="orders-room-tabs">
            {rooms.map((room) => (
              <button
                key={room.id}
                type="button"
                className={room.id === roomId ? "active" : ""}
                onClick={() => setRoomId(room.id)}
              >
                {room.name}
              </button>
            ))}
          </div>

          {tablesQuery.isLoading && (
            <div className="op-loading">
              <LoaderCircle size={28} className="op-spinner" />
              <strong>Cargando mesas...</strong>
            </div>
          )}

          {!tablesQuery.isLoading && selectedRoom && (
            <div className="orders-table-grid">
              {selectedRoom.tables.map((table) => (
                <button
                  key={table.id}
                  type="button"
                  className={`orders-table-card orders-table-card--${table.status.toLowerCase()}`}
                  onClick={() => handleTableClick(selectedRoom, table)}
                >
                  <div className="orders-table-card__top">
                    <Table2 size={24} />
                    <span>{tableStatusLabel(table.status)}</span>
                  </div>
                  <strong>{table.name}</strong>
                  <small>{pluralize(table.capacity, "persona")}</small>

                  {table.active_session && (
                    <div className="orders-table-card__session">
                      <span>{table.active_session.waiter?.name ?? "Mozo"}</span>
                      <strong>
                        {formatMoney(table.active_session.account?.balance ?? 0)}
                      </strong>
                    </div>
                  )}
                </button>
              ))}
            </div>
          )}
        </section>

        <section className="orders-workspace op-card">
          {!selectedSessionId && (
            <div className="op-empty orders-workspace__empty">
              <ShoppingBag size={44} />
              <strong>Selecciona una mesa</strong>
              <p>
                Elige una mesa disponible para abrir una atención o una mesa
                ocupada para continuar registrando pedidos.
              </p>
            </div>
          )}

          {selectedSessionId && sessionQuery.isLoading && (
            <div className="op-loading">
              <LoaderCircle size={28} className="op-spinner" />
              <strong>Cargando atención...</strong>
            </div>
          )}

          {session && (
            <>
              <header className="orders-session-header">
                <div>
                  <span>{session.room?.name} · {session.public_id}</span>
                  <h2>{session.table?.name}</h2>
                  <p>
                    {session.waiter?.name} · {pluralize(session.guest_count, "persona")}
                    {session.opened_at ? ` · Desde ${formatTime(session.opened_at)}` : ""}
                  </p>
                </div>

                <div className="orders-session-header__total">
                  <span>Cuenta actual</span>
                  <strong>{formatMoney(session.account?.total ?? 0)}</strong>
                  <em className={`op-badge ${session.status === "BILL_REQUESTED" ? "op-badge--warning" : "op-badge--success"}`}>
                    {session.status === "BILL_REQUESTED" ? "Por cobrar" : "Atención abierta"}
                  </em>
                </div>
              </header>

              {dispatchedTickets.length > 0 && canUpdate && (
                <div className="orders-delivery-alert">
                  <UtensilsCrossed size={20} />
                  <div>
                    <strong>Pedidos entregados al mozo</strong>
                    <span>Confirma cuando lleguen a la mesa.</span>
                  </div>
                  <div>
                    {dispatchedTickets.map((ticket) => (
                      <button
                        key={ticket.id}
                        type="button"
                        onClick={() => deliverMutation.mutate(ticket.id)}
                        disabled={deliverMutation.isPending}
                      >
                        Entregar {ticket.station?.name}
                      </button>
                    ))}
                  </div>
                </div>
              )}

              {session.status === "OPEN" && canCreate && (
                <div className="orders-order-builder">
                  <section className="orders-menu">
                    <div className="orders-menu-toolbar">
                      <div className="op-search">
                        <Search size={17} />
                        <input
                          type="search"
                          value={menuSearch}
                          onChange={(event) => setMenuSearch(event.target.value)}
                          placeholder="Buscar plato o bebida"
                        />
                      </div>
                    </div>

                    {!menuSearch && (
                      <div className="orders-category-tabs">
                        {categories.map((category) => (
                          <button
                            key={category.id}
                            type="button"
                            className={category.id === activeCategoryId ? "active" : ""}
                            onClick={() => setActiveCategoryId(category.id)}
                          >
                            {category.name}
                          </button>
                        ))}
                      </div>
                    )}

                    <div className="orders-menu-grid">
                      {filteredItems.map((item) => (
                        <button
                          key={item.branch_menu_item_id}
                          type="button"
                          className="orders-menu-item"
                          onClick={() => addItem(item)}
                        >
                          <div>
                            <ChefHat size={20} />
                            <span>{item.station.name}</span>
                          </div>
                          <strong>{item.name}</strong>
                          <small>{item.description ?? "Disponible en la carta"}</small>
                          <b>{formatMoney(item.price)}</b>
                          <em><Plus size={15} /> Agregar</em>
                        </button>
                      ))}
                    </div>
                  </section>

                  <aside className="orders-cart">
                    <header>
                      <div>
                        <span>Nueva comanda</span>
                        <strong>{cartLines.length} productos</strong>
                      </div>
                      <span>{formatMoney(cartTotal)}</span>
                    </header>

                    {cartLines.length === 0 && (
                      <div className="orders-cart__empty">
                        <ShoppingBag size={32} />
                        <span>Agrega productos de la carta.</span>
                      </div>
                    )}

                    <div className="orders-cart__lines">
                      {cartLines.map((line) => (
                        <article key={line.item.branch_menu_item_id}>
                          <div className="orders-cart__line-top">
                            <div>
                              <strong>{line.item.name}</strong>
                              <span>{formatMoney(line.item.price)} c/u</span>
                            </div>
                            <b>{formatMoney(line.item.price * line.quantity)}</b>
                          </div>

                          <div className="orders-cart__controls">
                            <button
                              type="button"
                              onClick={() => changeQuantity(line.item.branch_menu_item_id, -1)}
                            >
                              <Minus size={14} />
                            </button>
                            <span>{line.quantity}</span>
                            <button
                              type="button"
                              onClick={() => changeQuantity(line.item.branch_menu_item_id, 1)}
                            >
                              <Plus size={14} />
                            </button>
                          </div>

                          <input
                            type="text"
                            value={line.notes}
                            onChange={(event) =>
                              updateLineNotes(line.item.branch_menu_item_id, event.target.value)
                            }
                            placeholder="Observación: sin cebolla, bien cocido..."
                          />
                        </article>
                      ))}
                    </div>

                    <textarea
                      className="op-textarea"
                      value={commandNotes}
                      onChange={(event) => setCommandNotes(event.target.value)}
                      placeholder="Observación general de la comanda"
                    />

                    <button
                      type="button"
                      className="op-primary orders-cart__send"
                      disabled={cartLines.length === 0 || commandMutation.isPending}
                      onClick={submitCommand}
                    >
                      {commandMutation.isPending ? (
                        <LoaderCircle size={18} className="op-spinner" />
                      ) : (
                        <Send size={18} />
                      )}
                      Enviar comanda
                    </button>
                  </aside>
                </div>
              )}

              <section className="orders-history">
                <header>
                  <div>
                    <span>Seguimiento</span>
                    <strong>Comandas enviadas</strong>
                  </div>
                  <span>{session.commands?.length ?? 0}</span>
                </header>

                {(session.commands ?? []).length === 0 && (
                  <div className="orders-history__empty">
                    <ReceiptText size={26} />
                    <span>Todavía no se enviaron comandas.</span>
                  </div>
                )}

                {(session.commands ?? []).map((command) => (
                  <article key={command.id} className="orders-command-card">
                    <header>
                      <div>
                        <strong>Comanda #{command.command_number}</strong>
                        <span>{formatTime(command.sent_at)} · {command.creator?.name}</span>
                      </div>
                      <span className="op-badge op-badge--info">{command.status}</span>
                    </header>

                    <div className="orders-command-card__items">
                      {command.items.map((item) => (
                        <div key={item.id}>
                          <span>{item.quantity}×</span>
                          <strong>{item.item_name}</strong>
                          <em>{ticketLabels[item.status] ?? item.status}</em>
                        </div>
                      ))}
                    </div>

                    <div className="orders-command-card__tickets">
                      {command.preparation_tickets.map((ticket) => (
                        <span
                          key={ticket.id}
                          className={`orders-ticket orders-ticket--${ticket.status.toLowerCase()}`}
                        >
                          <Clock3 size={13} />
                          {ticket.station?.name}: {ticketLabels[ticket.status] ?? ticket.status}
                          {ticket.received_at && ` · ${elapsedMinutes(ticket.received_at)} min`}
                        </span>
                      ))}
                    </div>
                  </article>
                ))}
              </section>

              <footer className="orders-session-footer">
                <div>
                  <span>Productos pendientes</span>
                  <strong>{pendingTickets.length}</strong>
                </div>
                <div>
                  <span>Total de la cuenta</span>
                  <strong>{formatMoney(session.account?.total ?? 0)}</strong>
                </div>

                {session.status === "OPEN" && canUpdate && (
                  <button
                    type="button"
                    className="op-primary"
                    disabled={
                      pendingTickets.length > 0 ||
                      (session.account?.total ?? 0) <= 0 ||
                      billMutation.isPending
                    }
                    onClick={() => billMutation.mutate(session.id)}
                  >
                    {billMutation.isPending ? (
                      <LoaderCircle size={18} className="op-spinner" />
                    ) : (
                      <CreditCard size={18} />
                    )}
                    Solicitar cuenta
                  </button>
                )}

                {session.status === "BILL_REQUESTED" && (
                  <span className="orders-bill-ready">
                    <CreditCard size={17} />
                    La cuenta está lista para Caja.
                  </span>
                )}
              </footer>
            </>
          )}
        </section>
      </div>

      {openTarget && (
        <div className="op-modal-backdrop">
          <section className="op-modal">
            <header className="op-modal__header">
              <div>
                <span>Abrir atención</span>
                <h2>{openTarget.table.name}</h2>
                <p>{openTarget.room.name} · Capacidad {openTarget.table.capacity}</p>
              </div>
              <button
                type="button"
                className="op-modal__close"
                onClick={() => setOpenTarget(null)}
                disabled={openMutation.isPending}
              >
                <X size={20} />
              </button>
            </header>

            <form onSubmit={handleOpenSubmit}>
              <div className="op-modal__body op-form-grid">
                <label className="op-field">
                  <span>Cantidad de personas *</span>
                  <div className="orders-guest-input">
                    <UsersRound size={18} />
                    <input
                      className="op-input"
                      type="number"
                      min={1}
                      max={100}
                      value={guestCount}
                      onChange={(event) => setGuestCount(event.target.value)}
                    />
                  </div>
                </label>

                <label className="op-field op-form-grid__full">
                  <span>Observaciones iniciales</span>
                  <textarea
                    className="op-textarea"
                    value={openingNotes}
                    onChange={(event) => setOpeningNotes(event.target.value)}
                    placeholder="Reserva, cumpleaños, ubicación especial..."
                  />
                </label>
              </div>

              <footer className="op-modal__footer">
                <button
                  type="button"
                  className="op-secondary"
                  onClick={() => setOpenTarget(null)}
                  disabled={openMutation.isPending}
                >
                  Cancelar
                </button>
                <button
                  type="submit"
                  className="op-primary"
                  disabled={openMutation.isPending}
                >
                  {openMutation.isPending ? (
                    <LoaderCircle size={18} className="op-spinner" />
                  ) : (
                    <UtensilsCrossed size={18} />
                  )}
                  Abrir mesa
                </button>
              </footer>
            </form>
          </section>
        </div>
      )}
    </section>
  );
}

export default OrdersPage;
