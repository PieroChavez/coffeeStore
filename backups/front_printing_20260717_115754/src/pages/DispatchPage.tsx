import { useEffect, useState } from "react";

import {
  Check,
  CircleAlert,
  Clock3,
  LoaderCircle,
  PackageCheck,
  RefreshCw,
  Send,
  UserRoundCheck,
  X,
} from "lucide-react";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";

import { getBranches } from "../api/branchesApi";
import {
  dispatchPreparationTicket,
  getDispatchTickets,
} from "../api/operationsApi";
import type { PreparationTicketStatus } from "../api/operationsApi";
import { useAuthStore } from "../auth/useAuthStore";
import { apiErrorMessage } from "../utils/apiError";
import { elapsedMinutes, formatTime } from "../utils/format";

import "./DispatchPage.css";

type DispatchFilter = "ALL" | "READY" | "DISPATCHED";

function DispatchPage() {
  const queryClient = useQueryClient();
  const hasPermission = useAuthStore((state) => state.hasPermission);
  const canManage = hasPermission("dispatch.manage");

  const [branchId, setBranchId] = useState<number | null>(null);
  const [status, setStatus] = useState<DispatchFilter>("ALL");
  const [notice, setNotice] = useState("");
  const [error, setError] = useState("");

  useEffect(() => {
    document.title = "Despacho | Restaurante Pro";
  }, []);

  const branchesQuery = useQuery({
    queryKey: ["branches", "dispatch"],
    queryFn: () => getBranches({ is_active: true, per_page: 100 }),
  });

  const branches = branchesQuery.data?.data ?? [];

  useEffect(() => {
    if (branchId === null && branches.length > 0) {
      setBranchId((branches.find((branch) => branch.is_main) ?? branches[0]).id);
    }
  }, [branchId, branches]);

  const ticketsQuery = useQuery({
    queryKey: ["dispatch-tickets", branchId, status],
    queryFn: () =>
      getDispatchTickets({
        branch_id: branchId ?? undefined,
        status:
          status === "ALL"
            ? undefined
            : (status as PreparationTicketStatus),
      }),
    enabled: branchId !== null,
    refetchInterval: 4000,
  });

  const tickets = ticketsQuery.data?.data ?? [];

  const dispatchMutation = useMutation({
    mutationFn: dispatchPreparationTicket,
    onSuccess: async (response) => {
      setNotice(response.message);
      setError("");
      await Promise.all([
        queryClient.invalidateQueries({ queryKey: ["dispatch-tickets"] }),
        queryClient.invalidateQueries({ queryKey: ["table-session"] }),
      ]);
    },
    onError: (mutationError) => setError(apiErrorMessage(mutationError)),
  });

  return (
    <section className="op-page dispatch-page">
      <header className="op-page-header">
        <div>
          <span className="op-page-header__eyebrow">Consolidación de pedidos</span>
          <h1>Despacho</h1>
          <p>
            Verifica los productos listos y entrégalos al mozo correspondiente para
            que lleguen a la mesa correcta.
          </p>
        </div>

        <button
          type="button"
          className="op-secondary"
          onClick={() => void ticketsQuery.refetch()}
        >
          <RefreshCw
            size={17}
            className={ticketsQuery.isFetching ? "op-spinner" : ""}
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
        <select
          className="op-select"
          value={branchId ?? ""}
          onChange={(event) => setBranchId(Number(event.target.value))}
        >
          {branches.map((branch) => (
            <option key={branch.id} value={branch.id}>
              {branch.name}
            </option>
          ))}
        </select>

        <div className="op-tabs dispatch-tabs">
          <button
            type="button"
            className={status === "ALL" ? "active" : ""}
            onClick={() => setStatus("ALL")}
          >
            Todos
          </button>
          <button
            type="button"
            className={status === "READY" ? "active" : ""}
            onClick={() => setStatus("READY")}
          >
            Listos
          </button>
          <button
            type="button"
            className={status === "DISPATCHED" ? "active" : ""}
            onClick={() => setStatus("DISPATCHED")}
          >
            Con el mozo
          </button>
        </div>
      </div>

      {ticketsQuery.isLoading && (
        <div className="op-loading">
          <LoaderCircle size={30} className="op-spinner" />
          <strong>Cargando pedidos listos...</strong>
        </div>
      )}

      {!ticketsQuery.isLoading && tickets.length === 0 && (
        <div className="op-empty">
          <PackageCheck size={46} />
          <strong>No hay pedidos pendientes de despacho</strong>
          <p>Los productos aparecerán aquí cuando Cocina los marque como listos.</p>
        </div>
      )}

      <div className="dispatch-grid">
        {tickets.map((ticket) => {
          const elapsed = elapsedMinutes(ticket.ready_at ?? ticket.received_at);

          return (
            <article
              key={ticket.id}
              className={`dispatch-card dispatch-card--${ticket.status.toLowerCase()}`}
            >
              <header>
                <div>
                  <span>{ticket.station?.name}</span>
                  <h2>{ticket.table_session?.table?.name ?? "Mesa"}</h2>
                  <p>
                    {ticket.table_session?.room?.name} · Comanda #
                    {ticket.command?.command_number}
                  </p>
                </div>

                <div className="dispatch-card__time">
                  <Clock3 size={18} />
                  <strong>{elapsed} min</strong>
                  <span>Listo desde {formatTime(ticket.ready_at)}</span>
                </div>
              </header>

              <div className="dispatch-card__waiter">
                <UserRoundCheck size={18} />
                <div>
                  <span>Mozo responsable</span>
                  <strong>{ticket.table_session?.waiter?.name ?? "Sin asignar"}</strong>
                </div>
              </div>

              <div className="dispatch-card__items">
                {ticket.items.map((item) => (
                  <div key={item.id}>
                    <span>{item.quantity}×</span>
                    <div>
                      <strong>{item.item_name}</strong>
                      {item.notes && <small>{item.notes}</small>}
                    </div>
                  </div>
                ))}
              </div>

              <footer>
                {ticket.status === "READY" ? (
                  <>
                    <span className="op-badge op-badge--success">Listo</span>
                    {canManage && (
                      <button
                        type="button"
                        className="op-primary"
                        onClick={() => dispatchMutation.mutate(ticket.id)}
                        disabled={dispatchMutation.isPending}
                      >
                        {dispatchMutation.isPending ? (
                          <LoaderCircle size={17} className="op-spinner" />
                        ) : (
                          <Send size={17} />
                        )}
                        Entregar al mozo
                      </button>
                    )}
                  </>
                ) : (
                  <span className="dispatch-card__waiting">
                    <UserRoundCheck size={17} />
                    Esperando confirmación del mozo
                  </span>
                )}
              </footer>
            </article>
          );
        })}
      </div>
    </section>
  );
}

export default DispatchPage;
