import api from "./http";

export type BranchSummary = {
  id: number;
  code: string;
  name: string;
};

export type DiningRoomSummary = {
  id: number;
  code: string;
  name: string;
  branch: BranchSummary | null;
};

export type RestaurantTableShape =
  | "SQUARE"
  | "ROUND"
  | "RECTANGULAR";

export type RestaurantTable = {
  id: number;
  dining_room_id: number;
  code: string;
  name: string;
  capacity: number;
  shape: RestaurantTableShape;
  sort_order: number;
  public_token: string;
  is_active: boolean;
  dining_room?: DiningRoomSummary;
  created_at: string | null;
  updated_at: string | null;
};

export type DiningRoom = {
  id: number;
  branch_id: number;
  code: string;
  name: string;
  description: string | null;
  floor: number | null;
  sort_order: number;
  is_active: boolean;
  tables_count: number;
  branch?: BranchSummary;
  tables?: RestaurantTable[];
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

export type DiningRoomPayload = {
  branch_id: number;
  code: string;
  name: string;
  description: string | null;
  floor: number | null;
  sort_order: number;
  is_active: boolean;
};

export type RestaurantTablePayload = {
  dining_room_id: number;
  code: string;
  name: string;
  capacity: number;
  shape: RestaurantTableShape;
  sort_order: number;
  is_active: boolean;
};

export type DiningRoomListParams = {
  branch_id?: number;
  search?: string;
  is_active?: boolean;
  page?: number;
  per_page?: number;
};

export type RestaurantTableListParams = {
  branch_id?: number;
  dining_room_id?: number;
  search?: string;
  is_active?: boolean;
  page?: number;
  per_page?: number;
};

export type DiningRoomListResponse = {
  success: boolean;
  message: string;
  data: DiningRoom[];
  meta: PaginationMeta;
};

export type RestaurantTableListResponse = {
  success: boolean;
  message: string;
  data: RestaurantTable[];
  meta: PaginationMeta;
};

export type DiningRoomResponse = {
  success: boolean;
  message: string;
  data: DiningRoom;
};

export type RestaurantTableResponse = {
  success: boolean;
  message: string;
  data: RestaurantTable;
};

export type ApiMessageResponse = {
  success: boolean;
  message: string;
};

type NormalizedDiningRoomParams = {
  branch_id?: number;
  search?: string;
  is_active?: 0 | 1;
  page?: number;
  per_page?: number;
};

type NormalizedTableParams = {
  branch_id?: number;
  dining_room_id?: number;
  search?: string;
  is_active?: 0 | 1;
  page?: number;
  per_page?: number;
};

function normalizeDiningRoomParams(
  params: DiningRoomListParams,
): NormalizedDiningRoomParams {
  const normalized: NormalizedDiningRoomParams = {};

  if (typeof params.branch_id === "number") {
    normalized.branch_id = params.branch_id;
  }

  if (params.search?.trim()) {
    normalized.search = params.search.trim();
  }

  if (typeof params.is_active === "boolean") {
    normalized.is_active = params.is_active ? 1 : 0;
  }

  if (typeof params.page === "number") {
    normalized.page = params.page;
  }

  if (typeof params.per_page === "number") {
    normalized.per_page = params.per_page;
  }

  return normalized;
}

function normalizeTableParams(
  params: RestaurantTableListParams,
): NormalizedTableParams {
  const normalized: NormalizedTableParams = {};

  if (typeof params.branch_id === "number") {
    normalized.branch_id = params.branch_id;
  }

  if (typeof params.dining_room_id === "number") {
    normalized.dining_room_id =
      params.dining_room_id;
  }

  if (params.search?.trim()) {
    normalized.search = params.search.trim();
  }

  if (typeof params.is_active === "boolean") {
    normalized.is_active = params.is_active ? 1 : 0;
  }

  if (typeof params.page === "number") {
    normalized.page = params.page;
  }

  if (typeof params.per_page === "number") {
    normalized.per_page = params.per_page;
  }

  return normalized;
}

export async function getDiningRooms(
  params: DiningRoomListParams = {},
): Promise<DiningRoomListResponse> {
  const response =
    await api.get<DiningRoomListResponse>(
      "/dining-rooms",
      {
        params: normalizeDiningRoomParams(params),
      },
    );

  return response.data;
}

export async function createDiningRoom(
  payload: DiningRoomPayload,
): Promise<DiningRoomResponse> {
  const response = await api.post<DiningRoomResponse>(
    "/dining-rooms",
    payload,
  );

  return response.data;
}

export async function updateDiningRoom(
  id: number,
  payload: DiningRoomPayload,
): Promise<DiningRoomResponse> {
  const response = await api.put<DiningRoomResponse>(
    `/dining-rooms/${id}`,
    payload,
  );

  return response.data;
}

export async function deleteDiningRoom(
  id: number,
): Promise<ApiMessageResponse> {
  const response = await api.delete<ApiMessageResponse>(
    `/dining-rooms/${id}`,
  );

  return response.data;
}

export async function getRestaurantTables(
  params: RestaurantTableListParams = {},
): Promise<RestaurantTableListResponse> {
  const response =
    await api.get<RestaurantTableListResponse>(
      "/restaurant-tables",
      {
        params: normalizeTableParams(params),
      },
    );

  return response.data;
}

export async function createRestaurantTable(
  payload: RestaurantTablePayload,
): Promise<RestaurantTableResponse> {
  const response =
    await api.post<RestaurantTableResponse>(
      "/restaurant-tables",
      payload,
    );

  return response.data;
}

export async function updateRestaurantTable(
  id: number,
  payload: RestaurantTablePayload,
): Promise<RestaurantTableResponse> {
  const response =
    await api.put<RestaurantTableResponse>(
      `/restaurant-tables/${id}`,
      payload,
    );

  return response.data;
}

export async function deleteRestaurantTable(
  id: number,
): Promise<ApiMessageResponse> {
  const response = await api.delete<ApiMessageResponse>(
    `/restaurant-tables/${id}`,
  );

  return response.data;
}