import api from "./http";

export type TableVisualStatus =
  | "AVAILABLE"
  | "OCCUPIED"
  | "PAYMENT_PENDING";

export type TableSessionStatus =
  | "OPEN"
  | "BILL_REQUESTED"
  | "CLOSED"
  | "CANCELLED";

export type PreparationTicketStatus =
  | "RECEIVED"
  | "ACCEPTED"
  | "PREPARING"
  | "READY"
  | "DISPATCHED"
  | "DELIVERED"
  | "CANCELLED";

export type DiningAccountStatus =
  | "OPEN"
  | "PAYMENT_PENDING"
  | "PAID"
  | "VOID";

export type DocumentType = "TICKET" | "BOLETA" | "FACTURA";

export type CustomerDocumentType =
  | "NONE"
  | "DNI"
  | "RUC"
  | "CE"
  | "PASSPORT";

export type SimpleUser = {
  id: number;
  name: string;
  username: string;
};

export type SimpleBranch = {
  id: number;
  code: string;
  name: string;
};

export type SimpleRoom = {
  id: number;
  code: string;
  name: string;
};

export type SimpleTable = {
  id: number;
  code: string;
  name: string;
  capacity?: number;
};

export type OperationalMenuItem = {
  branch_menu_item_id: number;
  menu_item_id: number;
  code: string;
  name: string;
  description: string | null;
  image_path: string | null;
  unit_code: string;
  price: number;
  is_available: boolean;
  station: {
    id: number;
    code: string;
    name: string;
    type: string;
  };
};

export type OperationalMenuCategory = {
  id: number;
  code: string;
  name: string;
  description: string | null;
  color: string;
  sort_order: number;
  items: OperationalMenuItem[];
};

export type OperationalTableSessionSummary = {
  id: number;
  public_id: string;
  status: TableSessionStatus;
  guest_count: number;
  opened_at: string | null;
  bill_requested_at: string | null;
  waiter: SimpleUser | null;
  account: {
    status: DiningAccountStatus;
    total: number;
    balance: number;
  } | null;
};

export type OperationalTable = {
  id: number;
  code: string;
  name: string;
  capacity: number;
  shape: "SQUARE" | "ROUND" | "RECTANGULAR";
  status: TableVisualStatus;
  active_session: OperationalTableSessionSummary | null;
};

export type OperationalRoom = {
  id: number;
  code: string;
  name: string;
  floor: number | null;
  tables: OperationalTable[];
};

export type Customer = {
  id: number;
  document_type: CustomerDocumentType;
  document_number: string | null;
  name: string;
  trade_name: string | null;
  address: string | null;
  phone: string | null;
  email: string | null;
  is_active: boolean;
  created_at?: string | null;
  updated_at?: string | null;
};

export type OrderItem = {
  id: number;
  table_session_id: number;
  order_command_id: number;
  preparation_ticket_id: number | null;
  branch_menu_item_id: number;
  menu_item_id: number;
  item_code: string;
  item_name: string;
  unit_code: string;
  quantity: number;
  unit_price: number;
  subtotal: number;
  tax_amount: number;
  total: number;
  tax_rate: number;
  tax_affectation_code: string;
  notes: string | null;
  status: PreparationTicketStatus;
  cancellation_reason: string | null;
  cancelled_at: string | null;
  created_at: string | null;
};

export type PreparationStationSummary = {
  id: number;
  branch_id: number;
  code: string;
  name: string;
  station_type: string;
  target_minutes: number | null;
};

export type PreparationTicket = {
  id: number;
  order_command_id: number;
  table_session_id: number;
  preparation_station_id: number;
  status: PreparationTicketStatus;
  station?: PreparationStationSummary;
  table_session?: {
    id: number;
    public_id: string;
    status: TableSessionStatus;
    guest_count: number;
    opened_at: string | null;
    room: SimpleRoom | null;
    table: SimpleTable | null;
    waiter: SimpleUser | null;
  };
  command?: {
    id: number;
    command_number: number;
    status: string;
    notes: string | null;
    sent_at: string | null;
    creator: SimpleUser | null;
  };
  items: OrderItem[];
  received_at: string | null;
  accepted_at: string | null;
  started_at: string | null;
  ready_at: string | null;
  dispatched_at: string | null;
  delivered_at: string | null;
  cancelled_at: string | null;
};

export type OrderCommand = {
  id: number;
  table_session_id: number;
  command_number: number;
  status: string;
  notes: string | null;
  sent_at: string | null;
  creator?: SimpleUser;
  items: OrderItem[];
  preparation_tickets: PreparationTicket[];
  created_at: string | null;
};

export type Payment = {
  id: number;
  dining_account_id: number;
  cash_session_id: number;
  payment_method_id: number;
  amount: number;
  received_amount: number;
  change_amount: number;
  reference: string | null;
  status: string;
  paid_at: string | null;
  method?: {
    id: number;
    code: string;
    name: string;
  };
  receiver?: SimpleUser;
};

export type DiningAccount = {
  id: number;
  table_session_id: number;
  customer_id: number | null;
  status: DiningAccountStatus;
  subtotal: number;
  discount_amount: number;
  tax_amount: number;
  total: number;
  paid_amount: number;
  balance: number;
  bill_requested_at: string | null;
  paid_at: string | null;
  customer?: Customer;
  table_session?: {
    id: number;
    public_id: string;
    status: TableSessionStatus;
    guest_count: number;
    opened_at: string | null;
    bill_requested_at: string | null;
    branch: SimpleBranch | null;
    room: SimpleRoom | null;
    table: SimpleTable | null;
    waiter: SimpleUser | null;
  };
  payments?: Payment[];
};

export type SaleDocumentItem = {
  id: number;
  menu_item_id: number | null;
  item_code: string;
  description: string;
  unit_code: string;
  quantity: number;
  unit_price: number;
  subtotal: number;
  tax_amount: number;
  total: number;
  tax_rate: number;
  tax_affectation_code: string;
};

export type SaleDocument = {
  id: number;
  dining_account_id: number;
  table_session_id: number;
  branch_id: number;
  customer_id: number;
  document_type: DocumentType;
  series: string;
  number: number;
  full_number: string;
  issued_at: string | null;
  currency_code: string;
  customer_document_type: CustomerDocumentType;
  customer_document_number: string | null;
  customer_name: string;
  customer_address: string | null;
  subtotal: number;
  discount_amount: number;
  tax_amount: number;
  total: number;
  status: string;
  sunat_status: string | null;
  branch?: {
    id: number;
    code: string;
    name: string;
    legal_name: string | null;
    ruc: string | null;
    address: string | null;
    district: string | null;
    province: string | null;
    department: string | null;
  };
  customer?: Customer;
  issuer?: SimpleUser;
  items?: SaleDocumentItem[];
  account?: DiningAccount;
  table_session?: TableSession;
  created_at?: string | null;
};

export type TableSession = {
  id: number;
  public_id: string;
  branch_id: number;
  dining_room_id: number;
  restaurant_table_id: number;
  waiter_id: number;
  guest_count: number;
  status: TableSessionStatus;
  notes: string | null;
  opened_at: string | null;
  bill_requested_at: string | null;
  closed_at: string | null;
  branch?: SimpleBranch;
  room?: SimpleRoom;
  table?: SimpleTable;
  waiter?: SimpleUser;
  account?: DiningAccount;
  commands?: OrderCommand[];
  sale_document?: SaleDocument;
};

export type CashRegister = {
  id: number;
  branch_id: number;
  code: string;
  name: string;
  is_active: boolean;
  branch: SimpleBranch;
};

export type CashSession = {
  id: number;
  cash_register_id: number;
  status: "OPEN" | "CLOSED";
  opening_amount: number;
  expected_amount: number;
  counted_amount: number | null;
  difference_amount: number | null;
  opened_at: string | null;
  closed_at: string | null;
  cash_register?: {
    id: number;
    code: string;
    name: string;
    branch: SimpleBranch | null;
  };
  opened_by?: SimpleUser;
  closed_by?: SimpleUser | null;
  payments?: Payment[];
};

export type PaymentMethod = {
  id: number;
  code: string;
  name: string;
  requires_reference: boolean;
  allows_change: boolean;
};

export type PaginationMeta = {
  current_page: number;
  from: number | null;
  last_page: number;
  path: string;
  per_page: number;
  to: number | null;
  total: number;
};

export type PaginatedResponse<T> = {
  success: boolean;
  message: string;
  data: T[];
  meta: PaginationMeta;
};

export type SingleResponse<T> = {
  success: boolean;
  message: string;
  data: T;
};

export type OpenTableSessionPayload = {
  branch_id: number;
  dining_room_id: number;
  restaurant_table_id: number;
  guest_count: number;
  notes: string | null;
};

export type SendCommandPayload = {
  notes: string | null;
  items: Array<{
    branch_menu_item_id: number;
    quantity: number;
    notes: string | null;
  }>;
};

export type CustomerPayload = {
  document_type: CustomerDocumentType;
  document_number: string | null;
  name: string;
  trade_name: string | null;
  address: string | null;
  phone: string | null;
  email: string | null;
};

export type CheckoutPayload = {
  cash_session_id: number;
  document_type: DocumentType;
  customer_id?: number | null;
  customer?: CustomerPayload | null;
  payments: Array<{
    payment_method_id: number;
    amount: number;
    received_amount?: number | null;
    reference?: string | null;
  }>;
};

export async function getOperationalMenu(
  branchId: number,
): Promise<SingleResponse<OperationalMenuCategory[]>> {
  const response = await api.get<SingleResponse<OperationalMenuCategory[]>>(
    "/menu",
    { params: { branch_id: branchId } },
  );

  return response.data;
}

export async function getOperationalTables(
  branchId: number,
): Promise<SingleResponse<OperationalRoom[]>> {
  const response = await api.get<SingleResponse<OperationalRoom[]>>(
    "/operations/tables",
    { params: { branch_id: branchId } },
  );

  return response.data;
}

export async function getTableSession(
  id: number,
): Promise<SingleResponse<TableSession>> {
  const response = await api.get<SingleResponse<TableSession>>(
    `/table-sessions/${id}`,
  );

  return response.data;
}

export async function openTableSession(
  payload: OpenTableSessionPayload,
): Promise<SingleResponse<TableSession>> {
  const response = await api.post<SingleResponse<TableSession>>(
    "/table-sessions",
    payload,
  );

  return response.data;
}

export async function sendOrderCommand(
  sessionId: number,
  payload: SendCommandPayload,
): Promise<SingleResponse<OrderCommand>> {
  const response = await api.post<SingleResponse<OrderCommand>>(
    `/table-sessions/${sessionId}/commands`,
    payload,
  );

  return response.data;
}

export async function requestTableBill(
  sessionId: number,
): Promise<SingleResponse<TableSession>> {
  const response = await api.post<SingleResponse<TableSession>>(
    `/table-sessions/${sessionId}/request-bill`,
  );

  return response.data;
}

export async function reprintPreBill(
  sessionId: number,
): Promise<
  SingleResponse<{
    id: number;
    table_session_id: number | null;
    dining_account_id: number | null;
    job_type: "PRE_BILL";
    status: string;
  }>
> {
  const response = await api.post<
    SingleResponse<{
      id: number;
      table_session_id: number | null;
      dining_account_id: number | null;
      job_type: "PRE_BILL";
      status: string;
    }>
  >(`/table-sessions/${sessionId}/pre-bill/reprint`);

  return response.data;
}

export async function getPreparationStations(
  branchId: number,
): Promise<PaginatedResponse<PreparationStationSummary>> {
  const response = await api.get<PaginatedResponse<PreparationStationSummary>>(
    "/preparation-stations",
    { params: { branch_id: branchId, is_active: 1, per_page: 100 } },
  );

  return response.data;
}

export async function getKitchenTickets(params: {
  branch_id?: number;
  preparation_station_id?: number;
  status?: PreparationTicketStatus;
}): Promise<PaginatedResponse<PreparationTicket>> {
  const response = await api.get<PaginatedResponse<PreparationTicket>>(
    "/kitchen/tickets",
    { params: { ...params, per_page: 100 } },
  );

  return response.data;
}

export async function acceptKitchenTicket(
  id: number,
): Promise<SingleResponse<PreparationTicket>> {
  const response = await api.post<SingleResponse<PreparationTicket>>(
    `/kitchen/tickets/${id}/accept`,
  );

  return response.data;
}

export async function startKitchenTicket(
  id: number,
): Promise<SingleResponse<PreparationTicket>> {
  const response = await api.post<SingleResponse<PreparationTicket>>(
    `/kitchen/tickets/${id}/start`,
  );

  return response.data;
}

export async function markKitchenTicketReady(
  id: number,
): Promise<SingleResponse<PreparationTicket>> {
  const response = await api.post<SingleResponse<PreparationTicket>>(
    `/kitchen/tickets/${id}/ready`,
  );

  return response.data;
}

export async function getDispatchTickets(params: {
  branch_id?: number;
  status?: PreparationTicketStatus;
}): Promise<PaginatedResponse<PreparationTicket>> {
  const response = await api.get<PaginatedResponse<PreparationTicket>>(
    "/dispatch/tickets",
    { params: { ...params, per_page: 100 } },
  );

  return response.data;
}

export async function dispatchPreparationTicket(
  id: number,
): Promise<SingleResponse<PreparationTicket>> {
  const response = await api.post<SingleResponse<PreparationTicket>>(
    `/dispatch/tickets/${id}/dispatch`,
  );

  return response.data;
}

export async function deliverPreparationTicket(
  id: number,
): Promise<SingleResponse<PreparationTicket>> {
  const response = await api.post<SingleResponse<PreparationTicket>>(
    `/waiter/tickets/${id}/deliver`,
  );

  return response.data;
}

export async function getCashRegisters(
  branchId: number,
): Promise<SingleResponse<CashRegister[]>> {
  const response = await api.get<SingleResponse<CashRegister[]>>(
    "/cash-registers",
    { params: { branch_id: branchId, is_active: 1 } },
  );

  return response.data;
}

export async function getCurrentCashSession(params: {
  branch_id?: number;
  cash_register_id?: number;
}): Promise<SingleResponse<CashSession | null>> {
  const response = await api.get<SingleResponse<CashSession | null>>(
    "/cash-sessions/current",
    { params },
  );

  return response.data;
}

export async function openCashSession(payload: {
  cash_register_id: number;
  opening_amount: number;
}): Promise<SingleResponse<CashSession>> {
  const response = await api.post<SingleResponse<CashSession>>(
    "/cash-sessions/open",
    payload,
  );

  return response.data;
}

export async function closeCashSession(
  id: number,
  countedAmount: number,
): Promise<SingleResponse<CashSession>> {
  const response = await api.post<SingleResponse<CashSession>>(
    `/cash-sessions/${id}/close`,
    { counted_amount: countedAmount },
  );

  return response.data;
}

export async function getPendingAccounts(
  branchId: number,
): Promise<PaginatedResponse<DiningAccount>> {
  const response = await api.get<PaginatedResponse<DiningAccount>>(
    "/cash/accounts/pending",
    { params: { branch_id: branchId, per_page: 100 } },
  );

  return response.data;
}

export async function getPaymentMethods(): Promise<
  SingleResponse<PaymentMethod[]>
> {
  const response = await api.get<SingleResponse<PaymentMethod[]>>(
    "/payment-methods",
  );

  return response.data;
}

export async function searchCustomers(
  search: string,
): Promise<PaginatedResponse<Customer>> {
  const response = await api.get<PaginatedResponse<Customer>>(
    "/customers",
    {
      params: {
        search: search.trim() || undefined,
        is_active: 1,
        per_page: 30,
      },
    },
  );

  return response.data;
}

export async function createCustomer(
  payload: CustomerPayload,
): Promise<SingleResponse<Customer>> {
  const response = await api.post<SingleResponse<Customer>>(
    "/customers",
    payload,
  );

  return response.data;
}

export async function checkoutTableSession(
  sessionId: number,
  payload: CheckoutPayload,
): Promise<SingleResponse<SaleDocument>> {
  const response = await api.post<SingleResponse<SaleDocument>>(
    `/table-sessions/${sessionId}/checkout`,
    payload,
  );

  return response.data;
}

export async function getSaleDocuments(params: {
  branch_id?: number;
  document_type?: DocumentType;
  search?: string;
  date_from?: string;
  date_to?: string;
  page?: number;
}): Promise<PaginatedResponse<SaleDocument>> {
  const response = await api.get<PaginatedResponse<SaleDocument>>(
    "/sale-documents",
    { params: { ...params, per_page: 20 } },
  );

  return response.data;
}

export async function getSaleDocument(
  id: number,
): Promise<SingleResponse<SaleDocument>> {
  const response = await api.get<SingleResponse<SaleDocument>>(
    `/sale-documents/${id}`,
  );

  return response.data;
}
