import { useEffect, useState } from "react";

import {
  Check,
  ChefHat,
  CircleAlert,
  Clock3,
  Flame,
  LoaderCircle,
  Play,
  RefreshCw,
  UtensilsCrossed,
  X,
} from "lucide-react";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";

import { getBranches } from "../api/branchesApi";
import {
  acceptKitchenTicket,
  getKitchenTickets,
  getPreparationStations,
  markKitchenTicketReady,
  startKitchenTicket,
} from "../api/operationsApi";
import type {
  PreparationTicket,
} from "../api/operationsApi";
import { useAuthStore } from "../auth/useAuthStore";
import { apiErrorMessage } from "../utils/apiError";
import { elapsedMinutes, formatTime } from "../utils/format";

import "./KitchenKdsPage.css";

type StatusFilter = "ALL" | "RECEIVED" | "ACCEPTED" | "PREPARING" | "READY";

const labels: Record<StatusFilter, string> = {
  ALL: "Todos",
  RECEIVED: "Recibidos",
  ACCEPTED: "Aceptados",
  PREPARING: "Preparando",
  READY: "Listos",
};

function KitchenKdsPage() {
  const queryClient = useQueryClient();
  const hasPermission = useAuthStore((state) => state.hasPermission);
  const canManage = hasPermission("kitchen.manage");

  const [branchId, setBranchId] = useState<number | null>(null);
  const [stationId, setStationId] = useState<number | null>(null);
  const [status, setStatus] = useState<StatusFilter>("ALL");
  const [notice, setNotice] = useState("");
  const [error, setError] = useState("");

  useEffect(() => {
    document.title = "Cocina KDS | Restaurante Pro";
  }, []);

  const branchesQuery = useQuery({
    queryKey: ["branches", "kds"],
    queryFn: () => getBranches({ is_active: true, per_page: 100 }),
  });

  const branches = branchesQuery.data?.data ?? [];

  useEffect(() => {
    if (branchId === null && branches.length > 0) {
      setBranchId((branches.find((branch) => branch.is_main) ?? branches[0]).id);
    }
  }, [branchId, branches]);

  const stationsQuery = useQuery({
    queryKey: ["kds-stations", branchId],
    queryFn: () => getPreparationStations(branchId as number),
    enabled: branchId !== null,
  });

  const stations = stationsQuery.data?.data ?? [];

  const ticketsQuery = useQuery({
    queryKey: ["kitchen-tickets", branchId, stationId, status],
    queryFn: () =>
      getKitchenTickets({
        branch_id: branchId ?? undefined,
        preparation_station_id: stationId ?? undefined,
        status: status === "ALL" ? undefined : status,
      }),
    enabled: branchId !== null,
    refetchInterval: 4000,
  });

  const tickets = ticketsQuery.data?.data ?? [];

  const transitionMutation = useMutation({
    mutationFn: async ({ id, action }: { id: number; action: "accept" | "start" | "ready" }) => {
      if (action === "accept") return acceptKitchenTicket(id);
      if (action === "start") return startKitchenTicket(id);
      return markKitchenTicketReady(id);
    },
    onSuccess: async (response) => {
      setNotice(response.message);
      setError("");
      await queryClient.invalidateQueries({ queryKey: ["kitchen-tickets"] });
    },
    onError: (mutationError) => setError(apiErrorMessage(mutationError)),
  });

  function actionFor(ticket: PreparationTicket): {
    label: string;
    action: "accept" | "start" | "ready";
    icon: typeof Check;
  } | null {
    if (ticket.status === "RECEIVED") {
      return { label: "Aceptar", action: "accept", icon: Check };
    }

    if (ticket.status === "ACCEPTED") {
      return { label: "Iniciar preparación", action: "start", icon: Play };
    }

    if (ticket.status === "PREPARING") {
      return { label: "Marcar listo", action: "ready", icon: UtensilsCrossed };
    }

    return null;
  }

  return (
    <section className="op-page kds-page">
      <header className="op-page-header">
        <div>
          <span className="op-page-header__eyebrow">Pantalla de cocina</span>
          <h1>Cocina KDS</h1>
          <p>Recibe comandas en tiempo real, controla los tiempos y avanza cada pedido hasta dejarlo listo.</p>
        </div>
        <button type="button" className="op-secondary" onClick={() => void ticketsQuery.refetch()}>
          <RefreshCw size={17} className={ticketsQuery.isFetching ? "op-spinner" : ""} />
          Actualizar
        </button>
      </header>

      {notice && (
        <div className="op-notice op-notice--success">
          <Check size={18} />
          <span>{notice}</span>
          <button type="button" onClick={() => setNotice("")}><X size={17} /></button>
        </div>
      )}

      {error && (
        <div className="op-notice op-notice--error">
          <CircleAlert size={18} />
          <span>{error}</span>
          <button type="button" onClick={() => setError("")}><X size={17} /></button>
        </div>
      )}

      <div className="op-toolbar">
        <select className="op-select" value={branchId ?? ""} onChange={(event) => setBranchId(Number(event.target.value))}>
          {branches.map((branch) => <option key={branch.id} value={branch.id}>{branch.name}</option>)}
        </select>

        <select className="op-select" value={stationId ?? ""} onChange={(event) => setStationId(event.target.value ? Number(event.target.value) : null)}>
          <option value="">Todas las estaciones</option>
          {stations.map((station) => <option key={station.id} value={station.id}>{station.name}</option>)}
        </select>

        <div className="op-tabs kds-status-tabs">
          {(Object.keys(labels) as StatusFilter[]).map((item) => (
            <button key={item} type="button" className={status === item ? "active" : ""} onClick={() => setStatus(item)}>
              {labels[item]} {status === "ALL" && item === "ALL" ? `(${tickets.length})` : ""}
            </button>
          ))}
        </div>
      </div>

      {ticketsQuery.isLoading && (
        <div className="op-loading"><LoaderCircle size={30} className="op-spinner" /><strong>Cargando comandas...</strong></div>
      )}

      {!ticketsQuery.isLoading && tickets.length === 0 && (
        <div className="op-empty"><ChefHat size={46} /><strong>No hay comandas pendientes</strong><p>La pantalla se actualizará automáticamente cuando el mozo envíe un nuevo pedido.</p></div>
      )}

      <div className="kds-grid">
        {tickets.map((ticket) => {
          const action = actionFor(ticket);
          const ActionIcon = action?.icon ?? Check;
          const minutes = elapsedMinutes(ticket.received_at);
          const target = ticket.station?.target_minutes ?? 20;
          const delayed = minutes > target;

          return (
            <article key={ticket.id} className={`kds-ticket kds-ticket--${ticket.status.toLowerCase()} ${delayed ? "kds-ticket--delayed" : ""}`}>
              <header>
                <div>
                  <span>{ticket.station?.name}</span>
                  <h2>{ticket.table_session?.table?.name ?? "Mesa"}</h2>
                  <p>{ticket.table_session?.room?.name} · Comanda #{ticket.command?.command_number}</p>
                </div>
                <div className="kds-ticket__time">
                  <Clock3 size={18} />
                  <strong>{minutes} min</strong>
                  <span>Objetivo {target} min</span>
                </div>
              </header>

              <div className="kds-ticket__meta">
                <span>Mozo: <strong>{ticket.table_session?.waiter?.name ?? "—"}</strong></span>
                <span>Enviado: <strong>{formatTime(ticket.command?.sent_at)}</strong></span>
              </div>

              {ticket.command?.notes && <div className="kds-ticket__note">Nota general: {ticket.command.notes}</div>}

              <div className="kds-ticket__items">
                {ticket.items.map((item) => (
                  <div key={item.id}>
                    <span>{item.quantity}×</span>
                    <div><strong>{item.item_name}</strong>{item.notes && <small>{item.notes}</small>}</div>
                  </div>
                ))}
              </div>

              <footer>
                <span className={`op-badge ${ticket.status === "READY" ? "op-badge--success" : ticket.status === "PREPARING" ? "op-badge--warning" : "op-badge--info"}`}>
                  {labels[ticket.status as StatusFilter] ?? ticket.status}
                </span>

                {action && canManage && (
                  <button
                    type="button"
                    className={action.action === "ready" ? "op-success-button" : "op-primary"}
                    onClick={() => transitionMutation.mutate({ id: ticket.id, action: action.action })}
                    disabled={transitionMutation.isPending}
                  >
                    {transitionMutation.isPending ? <LoaderCircle size={17} className="op-spinner" /> : <ActionIcon size={17} />}
                    {action.label}
                  </button>
                )}

                {ticket.status === "READY" && (
                  <span className="kds-ticket__ready"><Flame size={16} />Esperando despacho</span>
                )}
              </footer>
            </article>
          );
        })}
      </div>
    </section>
  );
}

export default KitchenKdsPage;
