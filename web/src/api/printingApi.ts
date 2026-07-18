import api from "./http";

export type PrintTerminalType = "CASH" | "KITCHEN" | "BAR" | "GENERAL";
export type PrintJobType =
  | "PREPARATION"
  | "DISPATCH_SUMMARY"
  | "PRE_BILL"
  | "SALE_DOCUMENT"
  | "TEST";
export type PrintJobStatus =
  | "PENDING"
  | "CLAIMED"
  | "SENT"
  | "FAILED"
  | "CANCELLED";

export type PrintTerminal = {
  id: number;
  branch_id: number;
  assigned_user_id: number | null;
  code: string;
  name: string;
  terminal_type: PrintTerminalType;
  printer_name: string | null;
  paper_width_mm: number;
  token_hint: string | null;
  is_default: boolean;
  auto_print: boolean;
  is_active: boolean;
  last_seen_at: string | null;
  is_online: boolean;
  last_ip: string | null;
  settings: Record<string, unknown> | null;
  pending_jobs_count?: number;
  branch?: {
    id: number;
    code: string;
    name: string;
  };
  assigned_user?: {
    id: number;
    name: string;
    username: string | null;
    email: string | null;
    is_active: boolean;
  } | null;
};

export type PreparationPayloadItem = {
  id: number;
  code: string;
  name: string;
  quantity: number;
  unit_code?: string;
  notes: string | null;
  station?: string;
  status?: string;
};

export type PreBillPayloadItem = {
  id: number;
  code: string;
  description: string;
  quantity: number;
  unit_price: number;
  subtotal: number;
  tax_amount: number;
  total: number;
  notes?: string | null;
};

export type SalePayloadItem = {
  id: number;
  code: string;
  description: string;
  quantity: number;
  unit_price: number;
  subtotal: number;
  tax_amount: number;
  total: number;
};

export type PrintPayload = {
  version: number;
  kind: PrintJobType;
  title: string;
  paper_width_mm: number;
  issuer?: {
    branch_id?: number | null;
    branch_name?: string | null;
    legal_name?: string | null;
    ruc?: string | null;
    address?: string | null;
    district?: string | null;
    province?: string | null;
    department?: string | null;
    phone?: string | null;
    email?: string | null;
  };
  terminal?: {
    id: number;
    code: string;
    name: string;
    terminal_type: PrintTerminalType;
    printer_name: string | null;
    paper_width_mm: number;
  };
  station?: {
    id: number;
    code: string;
    name: string;
    station_type: string;
  };
  ticket?: {
    id: number;
    status: string;
    received_at: string | null;
  };
  command?: {
    id: number;
    number: number;
    notes: string | null;
    status?: string;
    sent_at: string | null;
  };
  table?: {
    session_id: number;
    room: string | null;
    code: string | null;
    name: string | null;
    guest_count?: number;
    waiter?: string | null;
  };
  waiter?: {
    id: number | null;
    name: string | null;
    username: string | null;
  };
  created_by?: {
    id: number | null;
    name: string | null;
    username: string | null;
  };
  pre_bill?: {
    reference: string;
    table_session_id: number;
    dining_account_id: number | null;
    requested_at: string | null;
  };
  document?: {
    id: number;
    document_type: string;
    series: string;
    number: number;
    full_number: string;
    issued_at: string | null;
    currency_code: string;
    status: string;
    sunat_status: string | null;
  };
  customer?: {
    document_type: string | null;
    document_number: string | null;
    name: string | null;
    address: string | null;
  };
  totals?: {
    subtotal: number;
    discount_amount: number;
    tax_amount: number;
    total: number;
  };
  payments?: Array<{
    method_code: string | null;
    method_name: string | null;
    amount: number;
    received_amount: number;
    change_amount: number;
    reference: string | null;
  }>;
  issued_by?: {
    id: number | null;
    name: string | null;
    username: string | null;
  };
  items?: Array<PreparationPayloadItem | PreBillPayloadItem | SalePayloadItem>;
  lines?: string[];
  footer?: string[];
  generated_at: string;
};

export type PrintJob = {
  id: number;
  branch_id: number;
  print_terminal_id: number;
  table_session_id: number | null;
  dining_account_id: number | null;
  preparation_ticket_id: number | null;
  order_command_id: number | null;
  sale_document_id: number | null;
  job_type: PrintJobType;
  status: PrintJobStatus;
  priority: number;
  payload: PrintPayload;
  copies: number;
  attempts: number;
  max_attempts: number;
  available_at: string | null;
  claim_token: string | null;
  claimed_at: string | null;
  claimed_until: string | null;
  sent_at: string | null;
  failed_at: string | null;
  last_error: string | null;
  terminal?: Pick<
    PrintTerminal,
    "id" | "code" | "name" | "printer_name" | "paper_width_mm"
  >;
  created_at: string | null;
  updated_at: string | null;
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

export type ApiSingle<T> = {
  success: boolean;
  message: string;
  data: T;
};

export type ApiNullable<T> = {
  success: boolean;
  message: string;
  data: T | null;
};

export type ApiCollection<T> = {
  success: boolean;
  message: string;
  data: T[];
  meta?: PaginationMeta;
};

function terminalHeaders(token: string): Record<string, string> {
  return {
    "X-Print-Terminal-Token": token,
  };
}

export async function getPrintAgentMe(
  token: string,
): Promise<ApiSingle<PrintTerminal>> {
  const response = await api.get<ApiSingle<PrintTerminal>>("/print-agent/me", {
    headers: terminalHeaders(token),
  });

  return response.data;
}

export async function heartbeatPrintAgent(
  token: string,
): Promise<ApiSingle<{ terminal_id: number; server_time: string }>> {
  const response = await api.post<
    ApiSingle<{ terminal_id: number; server_time: string }>
  >(
    "/print-agent/heartbeat",
    {},
    { headers: terminalHeaders(token) },
  );

  return response.data;
}

export async function claimPrintJob(
  token: string,
): Promise<ApiNullable<PrintJob>> {
  const response = await api.post<ApiNullable<PrintJob>>(
    "/print-agent/jobs/claim",
    {},
    { headers: terminalHeaders(token) },
  );

  return response.data;
}

export async function markPrintJobSent(
  token: string,
  printJobId: number,
  claimToken: string,
): Promise<ApiSingle<PrintJob>> {
  const response = await api.post<ApiSingle<PrintJob>>(
    `/print-agent/jobs/${printJobId}/sent`,
    { claim_token: claimToken },
    { headers: terminalHeaders(token) },
  );

  return response.data;
}

export async function markPrintJobFailed(
  token: string,
  printJobId: number,
  claimToken: string,
  errorMessage: string,
): Promise<ApiSingle<PrintJob>> {
  const response = await api.post<ApiSingle<PrintJob>>(
    `/print-agent/jobs/${printJobId}/failed`,
    {
      claim_token: claimToken,
      error_message: errorMessage.slice(0, 1000),
    },
    { headers: terminalHeaders(token) },
  );

  return response.data;
}

export async function getPrintTerminals(): Promise<
  ApiCollection<PrintTerminal>
> {
  const response = await api.get<ApiCollection<PrintTerminal>>(
    "/print-terminals",
    { params: { per_page: 100 } },
  );

  return response.data;
}

export async function getPrintJobs(filters?: {
  print_terminal_id?: number;
  status?: PrintJobStatus;
  job_type?: PrintJobType;
  page?: number;
  per_page?: number;
}): Promise<ApiCollection<PrintJob>> {
  const response = await api.get<ApiCollection<PrintJob>>("/print-jobs", {
    params: {
      ...filters,
      per_page: filters?.per_page ?? 50,
    },
  });

  return response.data;
}

export async function createTerminalTestJob(
  terminalId: number,
): Promise<ApiSingle<PrintJob>> {
  const response = await api.post<ApiSingle<PrintJob>>(
    `/print-terminals/${terminalId}/test-job`,
  );

  return response.data;
}

export async function retryPrintJob(
  printJobId: number,
): Promise<ApiSingle<PrintJob>> {
  const response = await api.post<ApiSingle<PrintJob>>(
    `/print-jobs/${printJobId}/retry`,
  );

  return response.data;
}
