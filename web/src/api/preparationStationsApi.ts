import api from "./http";

export type StationType =
  | "KITCHEN"
  | "BAR"
  | "COFFEE"
  | "DESSERT"
  | "GRILL"
  | "FRYER"
  | "COLD_KITCHEN"
  | "DISPATCH"
  | "OTHER";

export type StationBranch = {
  id: number;
  code: string;
  name: string;
};

export type PreparationStation = {
  id: number;
  branch_id: number;
  code: string;
  name: string;
  station_type: StationType;
  description: string | null;
  kds_enabled: boolean;
  prints_commands: boolean;
  requires_acceptance: boolean;
  target_minutes: number | null;
  sort_order: number;
  is_active: boolean;
  branch?: StationBranch;
  created_at: string | null;
  updated_at: string | null;
};

export type PreparationStationPayload = {
  branch_id: number;
  code: string;
  name: string;
  station_type: StationType;
  description: string | null;
  kds_enabled: boolean;
  prints_commands: boolean;
  requires_acceptance: boolean;
  target_minutes: number | null;
  sort_order: number;
  is_active: boolean;
};

export type PreparationStationListParams = {
  branch_id?: number;
  station_type?: StationType;
  search?: string;
  is_active?: boolean;
  kds_enabled?: boolean;
  page?: number;
  per_page?: number;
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

export type PreparationStationListResponse = {
  success: boolean;
  message: string;
  data: PreparationStation[];
  meta: PaginationMeta;
};

export type PreparationStationResponse = {
  success: boolean;
  message: string;
  data: PreparationStation;
};

export type ApiMessageResponse = {
  success: boolean;
  message: string;
};

type NormalizedListParams = {
  branch_id?: number;
  station_type?: StationType;
  search?: string;
  is_active?: 0 | 1;
  kds_enabled?: 0 | 1;
  page?: number;
  per_page?: number;
};

function normalizeParams(
  params: PreparationStationListParams,
): NormalizedListParams {
  const normalized: NormalizedListParams = {};

  if (typeof params.branch_id === "number") {
    normalized.branch_id = params.branch_id;
  }

  if (params.station_type) {
    normalized.station_type = params.station_type;
  }

  if (params.search?.trim()) {
    normalized.search = params.search.trim();
  }

  if (typeof params.is_active === "boolean") {
    normalized.is_active = params.is_active ? 1 : 0;
  }

  if (typeof params.kds_enabled === "boolean") {
    normalized.kds_enabled = params.kds_enabled ? 1 : 0;
  }

  if (typeof params.page === "number") {
    normalized.page = params.page;
  }

  if (typeof params.per_page === "number") {
    normalized.per_page = params.per_page;
  }

  return normalized;
}

export async function getPreparationStations(
  params: PreparationStationListParams = {},
): Promise<PreparationStationListResponse> {
  const response =
    await api.get<PreparationStationListResponse>(
      "/preparation-stations",
      {
        params: normalizeParams(params),
      },
    );

  return response.data;
}

export async function createPreparationStation(
  payload: PreparationStationPayload,
): Promise<PreparationStationResponse> {
  const response =
    await api.post<PreparationStationResponse>(
      "/preparation-stations",
      payload,
    );

  return response.data;
}

export async function updatePreparationStation(
  id: number,
  payload: PreparationStationPayload,
): Promise<PreparationStationResponse> {
  const response =
    await api.put<PreparationStationResponse>(
      `/preparation-stations/${id}`,
      payload,
    );

  return response.data;
}

export async function deletePreparationStation(
  id: number,
): Promise<ApiMessageResponse> {
  const response =
    await api.delete<ApiMessageResponse>(
      `/preparation-stations/${id}`,
    );

  return response.data;
}