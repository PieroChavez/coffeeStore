import { useEffect, useMemo, useState } from "react";
import type { FormEvent } from "react";

import {
  Banknote,
  Check,
  CircleAlert,
  CreditCard,
  LoaderCircle,
  LockKeyhole,
  Plus,
  Printer,
  ReceiptText,
  RefreshCw,
  Trash2,
  UserRound,
  WalletCards,
  X,
} from "lucide-react";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";

import { getBranches } from "../api/branchesApi";
import {
  checkoutTableSession,
  closeCashSession,
  getCashRegisters,
  getCurrentCashSession,
  getPaymentMethods,
  getPendingAccounts,
  getTableSession,
  openCashSession,
  reprintPreBill,
} from "../api/operationsApi";
import type {
  CustomerDocumentType,
  DiningAccount,
  DocumentType,
  PaymentMethod,
  SaleDocument,
} from "../api/operationsApi";
import ReceiptPrint from "../components/ReceiptPrint";
import { useAuthStore } from "../auth/useAuthStore";
import { apiErrorMessage } from "../utils/apiError";
import { formatDateTime, formatMoney } from "../utils/format";

import "./CashPage.css";

type PaymentLine = {
  key: string;
  payment_method_id: string;
  amount: string;
  received_amount: string;
  reference: string;
};

type CustomerForm = {
  document_type: CustomerDocumentType;
  document_number: string;
  name: string;
  trade_name: string;
  address: string;
  phone: string;
  email: string;
};

const emptyCustomer: CustomerForm = {
  document_type: "DNI",
  document_number: "",
  name: "",
  trade_name: "",
  address: "",
  phone: "",
  email: "",
};

function paymentKey(): string {
  return `${Date.now()}-${Math.random().toString(16).slice(2)}`;
}

function CashPage() {
  const queryClient = useQueryClient();
  const hasPermission = useAuthStore((state) => state.hasPermission);

  const canOpen = hasPermission("cash.open");
  const canClose = hasPermission("cash.close");
  const canCheckout =
    hasPermission("payments.create") && hasPermission("documents.issue");

  const [branchId, setBranchId] = useState<number | null>(null);
  const [registerId, setRegisterId] = useState<number | null>(null);
  const [selectedAccount, setSelectedAccount] = useState<DiningAccount | null>(null);
  const [openingModal, setOpeningModal] = useState(false);
  const [closingModal, setClosingModal] = useState(false);
  const [openingAmount, setOpeningAmount] = useState("100");
  const [countedAmount, setCountedAmount] = useState("");
  const [documentType, setDocumentType] = useState<DocumentType>("TICKET");
  const [customer, setCustomer] = useState<CustomerForm>(emptyCustomer);
  const [payments, setPayments] = useState<PaymentLine[]>([]);
  const [issuedDocument, setIssuedDocument] = useState<SaleDocument | null>(null);
  const [notice, setNotice] = useState("");
  const [error, setError] = useState("");

  useEffect(() => {
    document.title = "Caja y pagos | Restaurante Pro";
  }, []);

  const branchesQuery = useQuery({
    queryKey: ["branches", "cash"],
    queryFn: () => getBranches({ is_active: true, per_page: 100 }),
  });

  const branches = branchesQuery.data?.data ?? [];

  useEffect(() => {
    if (branchId === null && branches.length > 0) {
      setBranchId((branches.find((branch) => branch.is_main) ?? branches[0]).id);
    }
  }, [branchId, branches]);

  const registersQuery = useQuery({
    queryKey: ["cash-registers", branchId],
    queryFn: () => getCashRegisters(branchId as number),
    enabled: branchId !== null,
  });

  const registers = registersQuery.data?.data ?? [];

  useEffect(() => {
    if (registers.length === 0) {
      setRegisterId(null);
      return;
    }

    if (!registers.some((register) => register.id === registerId)) {
      setRegisterId(registers[0].id);
    }
  }, [registerId, registers]);

  const currentSessionQuery = useQuery({
    queryKey: ["current-cash-session", branchId, registerId],
    queryFn: () =>
      getCurrentCashSession({
        branch_id: branchId ?? undefined,
        cash_register_id: registerId ?? undefined,
      }),
    enabled: branchId !== null && registerId !== null,
    refetchInterval: 10000,
  });

  const currentCashSession = currentSessionQuery.data?.data ?? null;

  const accountsQuery = useQuery({
    queryKey: ["pending-accounts", branchId],
    queryFn: () => getPendingAccounts(branchId as number),
    enabled: branchId !== null,
    refetchInterval: 6000,
  });

  const accounts = accountsQuery.data?.data ?? [];

  const paymentMethodsQuery = useQuery({
    queryKey: ["payment-methods"],
    queryFn: getPaymentMethods,
  });

  const paymentMethods = paymentMethodsQuery.data?.data ?? [];

  const selectedSessionQuery = useQuery({
    queryKey: ["cash-table-session", selectedAccount?.table_session_id],
    queryFn: () => getTableSession(selectedAccount?.table_session_id as number),
    enabled: selectedAccount !== null,
  });

  const selectedSession = selectedSessionQuery.data?.data ?? null;

  const paymentTotal = useMemo(
    () => payments.reduce((total, payment) => total + Number(payment.amount || 0), 0),
    [payments],
  );

  const remaining = Math.max(0, Number(selectedAccount?.balance ?? 0) - paymentTotal);

  const openMutation = useMutation({
    mutationFn: openCashSession,
    onSuccess: async (response) => {
      setNotice(response.message);
      setError("");
      setOpeningModal(false);
      await queryClient.invalidateQueries({ queryKey: ["current-cash-session"] });
    },
    onError: (mutationError) => setError(apiErrorMessage(mutationError)),
  });

  const closeMutation = useMutation({
    mutationFn: ({ id, amount }: { id: number; amount: number }) =>
      closeCashSession(id, amount),
    onSuccess: async (response) => {
      setNotice(response.message);
      setError("");
      setClosingModal(false);
      setCountedAmount("");
      await queryClient.invalidateQueries({ queryKey: ["current-cash-session"] });
    },
    onError: (mutationError) => setError(apiErrorMessage(mutationError)),
  });

  const preBillMutation = useMutation({
    mutationFn: (sessionId: number) => reprintPreBill(sessionId),
    onSuccess: async (response) => {
      setNotice(response.message);
      setError("");
      await queryClient.invalidateQueries({ queryKey: ["print-jobs"] });
    },
    onError: (mutationError) => setError(apiErrorMessage(mutationError)),
  });

  const checkoutMutation = useMutation({
    mutationFn: ({ sessionId, payload }: {
      sessionId: number;
      payload: Parameters<typeof checkoutTableSession>[1];
    }) => checkoutTableSession(sessionId, payload),
    onSuccess: async (response) => {
      setIssuedDocument(response.data);
      setNotice(response.message);
      setError("");
      setSelectedAccount(null);
      setPayments([]);
      setCustomer(emptyCustomer);
      setDocumentType("TICKET");
      await Promise.all([
        queryClient.invalidateQueries({ queryKey: ["pending-accounts"] }),
        queryClient.invalidateQueries({ queryKey: ["operational-tables"] }),
        queryClient.invalidateQueries({ queryKey: ["sale-documents"] }),
        queryClient.invalidateQueries({ queryKey: ["current-cash-session"] }),
      ]);
    },
    onError: (mutationError) => setError(apiErrorMessage(mutationError)),
  });

  function methodById(id: string): PaymentMethod | undefined {
    return paymentMethods.find((method) => method.id === Number(id));
  }

  function selectAccount(account: DiningAccount): void {
    setSelectedAccount(account);
    setDocumentType("TICKET");
    setCustomer(emptyCustomer);

    const cashMethod = paymentMethods.find((method) => method.code === "EFECTIVO") ?? paymentMethods[0];

    setPayments(
      cashMethod
        ? [
            {
              key: paymentKey(),
              payment_method_id: String(cashMethod.id),
              amount: account.balance.toFixed(2),
              received_amount: account.balance.toFixed(2),
              reference: "",
            },
          ]
        : [],
    );
  }

  function addPayment(): void {
    const first = paymentMethods[0];

    if (!first) {
      return;
    }

    setPayments((current) => [
      ...current,
      {
        key: paymentKey(),
        payment_method_id: String(first.id),
        amount: remaining.toFixed(2),
        received_amount: remaining.toFixed(2),
        reference: "",
      },
    ]);
  }

  function updatePayment(key: string, field: keyof Omit<PaymentLine, "key">, value: string): void {
    setPayments((current) =>
      current.map((payment) =>
        payment.key === key ? { ...payment, [field]: value } : payment,
      ),
    );
  }

  function removePayment(key: string): void {
    setPayments((current) => current.filter((payment) => payment.key !== key));
  }

  function updateCustomer<K extends keyof CustomerForm>(key: K, value: CustomerForm[K]): void {
    setCustomer((current) => ({ ...current, [key]: value }));
  }

  function handleOpenCash(event: FormEvent<HTMLFormElement>): void {
    event.preventDefault();

    if (!registerId) return;

    const amount = Number(openingAmount);

    if (!Number.isFinite(amount) || amount < 0) {
      setError("Ingresa un monto inicial válido.");
      return;
    }

    openMutation.mutate({ cash_register_id: registerId, opening_amount: amount });
  }

  function handleCloseCash(event: FormEvent<HTMLFormElement>): void {
    event.preventDefault();

    if (!currentCashSession) return;

    const amount = Number(countedAmount);

    if (!Number.isFinite(amount) || amount < 0) {
      setError("Ingresa el monto contado de la caja.");
      return;
    }

    closeMutation.mutate({ id: currentCashSession.id, amount });
  }

  function handleCheckout(): void {
    if (!selectedAccount || !currentCashSession) {
      setError("Debes tener una caja abierta y seleccionar una cuenta.");
      return;
    }

    if (Math.abs(paymentTotal - selectedAccount.balance) > 0.009) {
      setError(`La suma de pagos debe ser exactamente ${formatMoney(selectedAccount.balance)}.`);
      return;
    }

    if (payments.length === 0) {
      setError("Agrega al menos un método de pago.");
      return;
    }

    for (const payment of payments) {
      const method = methodById(payment.payment_method_id);

      if (!method) {
        setError("Selecciona un método de pago válido.");
        return;
      }

      if (method.requires_reference && !payment.reference.trim()) {
        setError(`El método ${method.name} requiere una referencia.`);
        return;
      }
    }

    if (documentType !== "TICKET") {
      if (!customer.name.trim() || !customer.document_number.trim()) {
        setError("Completa los datos del cliente para la boleta o factura.");
        return;
      }

      if (documentType === "FACTURA" && !customer.address.trim()) {
        setError("La factura requiere la dirección fiscal del cliente.");
        return;
      }
    }

    checkoutMutation.mutate({
      sessionId: selectedAccount.table_session_id,
      payload: {
        cash_session_id: currentCashSession.id,
        document_type: documentType,
        customer:
          documentType === "TICKET"
            ? null
            : {
                document_type: customer.document_type,
                document_number: customer.document_number.trim() || null,
                name: customer.name.trim(),
                trade_name: customer.trade_name.trim() || null,
                address: customer.address.trim() || null,
                phone: customer.phone.trim() || null,
                email: customer.email.trim() || null,
              },
        payments: payments.map((payment) => {
          const method = methodById(payment.payment_method_id);
          const amount = Number(payment.amount);

          return {
            payment_method_id: Number(payment.payment_method_id),
            amount,
            received_amount: method?.allows_change
              ? Number(payment.received_amount || payment.amount)
              : amount,
            reference: payment.reference.trim() || null,
          };
        }),
      },
    });
  }

  return (
    <section className="op-page cash-page">
      <header className="op-page-header">
        <div>
          <span className="op-page-header__eyebrow">Cobros y comprobantes</span>
          <h1>Caja y POS</h1>
          <p>Abre la caja, cobra cuentas pendientes y emite ticket, boleta o factura.</p>
        </div>

        <button
          type="button"
          className="op-secondary"
          onClick={() => {
            void currentSessionQuery.refetch();
            void accountsQuery.refetch();
          }}
        >
          <RefreshCw size={17} className={accountsQuery.isFetching ? "op-spinner" : ""} />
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

        <select className="op-select" value={registerId ?? ""} onChange={(event) => setRegisterId(Number(event.target.value))}>
          {registers.map((register) => <option key={register.id} value={register.id}>{register.name}</option>)}
        </select>
      </div>

      <section className={`cash-session-card ${currentCashSession ? "cash-session-card--open" : ""}`}>
        <div className="cash-session-card__icon">
          {currentCashSession ? <WalletCards size={25} /> : <LockKeyhole size={25} />}
        </div>
        <div>
          <span>Estado de caja</span>
          <strong>{currentCashSession ? "Caja abierta" : "Caja cerrada"}</strong>
          <p>
            {currentCashSession
              ? `${currentCashSession.cash_register?.name ?? "Caja"} · Abierta ${formatDateTime(currentCashSession.opened_at)}`
              : "Abre una sesión para poder registrar pagos."}
          </p>
        </div>
        {currentCashSession ? (
          <div className="cash-session-card__amount">
            <span>Monto inicial</span>
            <strong>{formatMoney(currentCashSession.opening_amount)}</strong>
            {canClose && (
              <button type="button" className="op-secondary" onClick={() => setClosingModal(true)}>
                Cerrar caja
              </button>
            )}
          </div>
        ) : (
          canOpen && (
            <button type="button" className="op-primary" onClick={() => setOpeningModal(true)}>
              <Banknote size={18} />Abrir caja
            </button>
          )
        )}
      </section>

      <div className="cash-layout">
        <section className="cash-accounts op-card">
          <header>
            <div><span>Cuentas solicitadas</span><strong>Pendientes de cobro</strong></div>
            <b>{accounts.length}</b>
          </header>

          {accountsQuery.isLoading && (
            <div className="op-loading"><LoaderCircle size={28} className="op-spinner" /><strong>Cargando cuentas...</strong></div>
          )}

          {!accountsQuery.isLoading && accounts.length === 0 && (
            <div className="op-empty cash-accounts__empty"><ReceiptText size={40} /><strong>No hay cuentas pendientes</strong><p>Las mesas aparecerán cuando el mozo solicite la cuenta.</p></div>
          )}

          <div className="cash-account-list">
            {accounts.map((account) => (
              <button
                key={account.id}
                type="button"
                className={selectedAccount?.id === account.id ? "active" : ""}
                onClick={() => selectAccount(account)}
              >
                <div>
                  <strong>{account.table_session?.table?.name ?? "Mesa"}</strong>
                  <span>{account.table_session?.room?.name} · {account.table_session?.waiter?.name}</span>
                </div>
                <div>
                  <span>Saldo</span>
                  <strong>{formatMoney(account.balance)}</strong>
                </div>
              </button>
            ))}
          </div>
        </section>

        <section className="cash-checkout op-card">
          {!selectedAccount && (
            <div className="op-empty cash-checkout__empty"><CreditCard size={44} /><strong>Selecciona una cuenta</strong><p>Elige una mesa pendiente para revisar su detalle y registrar el cobro.</p></div>
          )}

          {selectedAccount && (
            <>
              <header className="cash-checkout__header">
                <div>
                  <span>{selectedAccount.table_session?.room?.name}</span>
                  <h2>{selectedAccount.table_session?.table?.name}</h2>
                  <p>Mozo: {selectedAccount.table_session?.waiter?.name}</p>
                </div>
                <div><span>Total a cobrar</span><strong>{formatMoney(selectedAccount.balance)}</strong></div>
              </header>

              <div className="cash-order-detail">
                {(selectedSession?.commands ?? []).flatMap((command) => command.items).map((item) => (
                  <div key={item.id}>
                    <span>{item.quantity}×</span>
                    <strong>{item.item_name}</strong>
                    <span>{formatMoney(item.total)}</span>
                  </div>
                ))}
              </div>

              <div className="cash-prebill-actions">
                <div>
                  <span>Precuenta de la mesa</span>
                  <strong>La primera copia se imprimió al solicitar la cuenta.</strong>
                  <p>Esta impresión no registra pago, no genera serie y no cierra la mesa.</p>
                </div>
                <button
                  type="button"
                  className="op-secondary"
                  disabled={preBillMutation.isPending}
                  onClick={() => preBillMutation.mutate(selectedAccount.table_session_id)}
                >
                  {preBillMutation.isPending ? (
                    <LoaderCircle size={17} className="op-spinner" />
                  ) : (
                    <Printer size={17} />
                  )}
                  Reimprimir precuenta
                </button>
              </div>

              <div className="cash-document-types">
                {(["TICKET", "BOLETA", "FACTURA"] as DocumentType[]).map((type) => (
                  <button
                    key={type}
                    type="button"
                    className={documentType === type ? "active" : ""}
                    onClick={() => {
                      setDocumentType(type);
                      if (type === "FACTURA") updateCustomer("document_type", "RUC");
                      if (type === "BOLETA" && customer.document_type === "RUC") updateCustomer("document_type", "DNI");
                    }}
                  >
                    <ReceiptText size={17} />{type === "TICKET" ? "Ticket" : type === "BOLETA" ? "Boleta" : "Factura"}
                  </button>
                ))}
              </div>

              {documentType !== "TICKET" && (
                <section className="cash-customer-form">
                  <header><UserRound size={18} /><strong>Datos del cliente</strong></header>
                  <div className="op-form-grid">
                    <label className="op-field">
                      <span>Tipo de documento</span>
                      <select className="op-select" value={customer.document_type} onChange={(event) => updateCustomer("document_type", event.target.value as CustomerDocumentType)}>
                        {documentType === "FACTURA" ? (
                          <option value="RUC">RUC</option>
                        ) : (
                          <><option value="DNI">DNI</option><option value="CE">Carné de extranjería</option><option value="PASSPORT">Pasaporte</option></>
                        )}
                      </select>
                    </label>
                    <label className="op-field"><span>Número *</span><input className="op-input" value={customer.document_number} onChange={(event) => updateCustomer("document_number", event.target.value.replace(/\D/g, ""))} /></label>
                    <label className="op-field op-form-grid__full"><span>{documentType === "FACTURA" ? "Razón social" : "Nombres"} *</span><input className="op-input" value={customer.name} onChange={(event) => updateCustomer("name", event.target.value)} /></label>
                    <label className="op-field op-form-grid__full"><span>Dirección {documentType === "FACTURA" ? "*" : ""}</span><input className="op-input" value={customer.address} onChange={(event) => updateCustomer("address", event.target.value)} /></label>
                    <label className="op-field"><span>Teléfono</span><input className="op-input" value={customer.phone} onChange={(event) => updateCustomer("phone", event.target.value)} /></label>
                    <label className="op-field"><span>Correo</span><input className="op-input" type="email" value={customer.email} onChange={(event) => updateCustomer("email", event.target.value)} /></label>
                  </div>
                </section>
              )}

              <section className="cash-payments">
                <header>
                  <div><span>Forma de pago</span><strong>Pagos registrados</strong></div>
                  <button type="button" className="op-secondary" onClick={addPayment} disabled={remaining <= 0}><Plus size={16} />Agregar pago</button>
                </header>

                <div className="cash-payment-lines">
                  {payments.map((payment) => {
                    const method = methodById(payment.payment_method_id);
                    return (
                      <article key={payment.key}>
                        <select className="op-select" value={payment.payment_method_id} onChange={(event) => updatePayment(payment.key, "payment_method_id", event.target.value)}>
                          {paymentMethods.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}
                        </select>
                        <input className="op-input" type="number" min="0.01" step="0.01" value={payment.amount} onChange={(event) => updatePayment(payment.key, "amount", event.target.value)} placeholder="Importe" />
                        {method?.allows_change && <input className="op-input" type="number" min="0.01" step="0.01" value={payment.received_amount} onChange={(event) => updatePayment(payment.key, "received_amount", event.target.value)} placeholder="Recibido" />}
                        {method?.requires_reference && <input className="op-input" value={payment.reference} onChange={(event) => updatePayment(payment.key, "reference", event.target.value)} placeholder="N.° operación" />}
                        <button type="button" onClick={() => removePayment(payment.key)}><Trash2 size={16} /></button>
                      </article>
                    );
                  })}
                </div>

                <div className="cash-payment-summary">
                  <span>Pagos: <strong>{formatMoney(paymentTotal)}</strong></span>
                  <span>Pendiente: <strong className={remaining > 0.009 ? "danger" : "success"}>{formatMoney(remaining)}</strong></span>
                </div>
              </section>

              <footer className="cash-checkout__footer">
                <button
                  type="button"
                  className="op-primary"
                  disabled={!currentCashSession || !canCheckout || checkoutMutation.isPending}
                  onClick={handleCheckout}
                >
                  {checkoutMutation.isPending ? <LoaderCircle size={18} className="op-spinner" /> : <CreditCard size={18} />}
                  Cobrar y emitir {documentType.toLowerCase()}
                </button>
              </footer>
            </>
          )}
        </section>
      </div>

      {openingModal && (
        <div className="op-modal-backdrop">
          <section className="op-modal">
            <header className="op-modal__header"><div><span>Apertura</span><h2>Abrir caja</h2><p>Registra el fondo inicial.</p></div><button type="button" className="op-modal__close" onClick={() => setOpeningModal(false)}><X size={20} /></button></header>
            <form onSubmit={handleOpenCash}>
              <div className="op-modal__body"><label className="op-field"><span>Monto inicial</span><input className="op-input" type="number" min="0" step="0.01" value={openingAmount} onChange={(event) => setOpeningAmount(event.target.value)} /></label></div>
              <footer className="op-modal__footer"><button type="button" className="op-secondary" onClick={() => setOpeningModal(false)}>Cancelar</button><button type="submit" className="op-primary" disabled={openMutation.isPending}>{openMutation.isPending ? <LoaderCircle size={18} className="op-spinner" /> : <Banknote size={18} />}Abrir caja</button></footer>
            </form>
          </section>
        </div>
      )}

      {closingModal && currentCashSession && (
        <div className="op-modal-backdrop">
          <section className="op-modal">
            <header className="op-modal__header"><div><span>Cierre</span><h2>Cerrar caja</h2><p>Cuenta el dinero físico y registra el importe.</p></div><button type="button" className="op-modal__close" onClick={() => setClosingModal(false)}><X size={20} /></button></header>
            <form onSubmit={handleCloseCash}>
              <div className="op-modal__body"><label className="op-field"><span>Monto contado</span><input className="op-input" type="number" min="0" step="0.01" value={countedAmount} onChange={(event) => setCountedAmount(event.target.value)} /></label></div>
              <footer className="op-modal__footer"><button type="button" className="op-secondary" onClick={() => setClosingModal(false)}>Cancelar</button><button type="submit" className="op-danger" disabled={closeMutation.isPending}>{closeMutation.isPending ? <LoaderCircle size={18} className="op-spinner" /> : <LockKeyhole size={18} />}Cerrar caja</button></footer>
            </form>
          </section>
        </div>
      )}

      {issuedDocument && (
        <div className="op-modal-backdrop receipt-modal-backdrop">
          <section className="op-modal op-modal--wide receipt-modal">
            <header className="op-modal__header no-print"><div><span>Comprobante emitido</span><h2>{issuedDocument.full_number}</h2><p>El cobro se registró y la mesa quedó libre.</p></div><button type="button" className="op-modal__close" onClick={() => setIssuedDocument(null)}><X size={20} /></button></header>
            <div className="op-modal__body"><ReceiptPrint document={issuedDocument} onClose={() => setIssuedDocument(null)} /></div>
          </section>
        </div>
      )}
    </section>
  );
}

export default CashPage;
