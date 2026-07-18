import api from "./http";

export type Branch = {
  id: number;
  code: string;
  name: string;
  legal_name: string | null;
  ruc: string | null;
  phone: string | null;
  email: string | null;
  address: string | null;
  district: string | null;
  province: string | null;
  department: string | null;
  timezone: string;
  currency_code: string;
  is_main: boolean;
  is_active: boolean;
  created_at: string | null;
  updated_at: string | null;
};

export type BranchPayload = {
  code: string;
  name: string;
  legal_name: string | null;
  ruc: string | null;
  phone: string | null;
  email: string | null;
  address: string | null;
  district: string | null;
  province: string | null;
  department: string | null;
  timezone: string;
  currency_code: string;
  is_main: boolean;
  is_active: boolean;
};

export type BranchListParams = {
  search?: string;
  is_active?: boolean;
  is_main?: boolean;
  page?: number;
  per_page?: number;
};

export type BranchListResponse = {
  success: boolean;
  message: string;
  data: Branch[];

  links: {
    first: string | null;
    last: string | null;
    prev: string | null;
    next: string | null;
  };

  meta: {
    current_page: number;
    from: number | null;
    last_page: number;
    path: string;
    per_page: number;
    to: number | null;
    total: number;
  };
};

export type BranchResponse = {
  success: boolean;
  message: string;
  data: Branch;
};

export type BranchMessageResponse = {
  success: boolean;
  message: string;
};

type NormalizedBranchListParams = {
  search?: string;
  is_active?: 0 | 1;
  is_main?: 0 | 1;
  page?: number;
  per_page?: number;
};

function normalizeBranchListParams(
  params: BranchListParams,
): NormalizedBranchListParams {
  const normalized: NormalizedBranchListParams = {};

  if (params.search?.trim()) {
    normalized.search = params.search.trim();
  }

  if (typeof params.is_active === "boolean") {
    normalized.is_active = params.is_active ? 1 : 0;
  }

  if (typeof params.is_main === "boolean") {
    normalized.is_main = params.is_main ? 1 : 0;
  }

  if (typeof params.page === "number") {
    normalized.page = params.page;
  }

  if (typeof params.per_page === "number") {
    normalized.per_page = params.per_page;
  }

  return normalized;
}

export async function getBranches(
  params: BranchListParams = {},
): Promise<BranchListResponse> {
  const response = await api.get<BranchListResponse>(
    "/branches",
    {
      params: normalizeBranchListParams(params),
    },
  );

  return response.data;
}

export async function createBranch(
  payload: BranchPayload,
): Promise<BranchResponse> {
  const response = await api.post<BranchResponse>(
    "/branches",
    payload,
  );

  return response.data;
}

export async function updateBranch(
  id: number,
  payload: BranchPayload,
): Promise<BranchResponse> {
  const response = await api.put<BranchResponse>(
    `/branches/${id}`,
    payload,
  );

  return response.data;
}

export async function deleteBranch(
  id: number,
): Promise<BranchMessageResponse> {
  const response =
    await api.delete<BranchMessageResponse>(
      `/branches/${id}`,
    );

  return response.data;
}