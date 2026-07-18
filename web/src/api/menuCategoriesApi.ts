import api from "./http";

export type MenuCategory = {
  id: number;
  code: string;
  name: string;
  description: string | null;
  color: string;
  sort_order: number;
  is_active: boolean;
  created_at: string | null;
  updated_at: string | null;
};

export type MenuCategoryPayload = {
  code: string;
  name: string;
  description: string | null;
  color: string;
  sort_order: number;
  is_active: boolean;
};

export type MenuCategoryListParams = {
  search?: string;
  is_active?: boolean;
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

export type PaginationLinks = {
  first: string | null;
  last: string | null;
  prev: string | null;
  next: string | null;
};

export type MenuCategoryListResponse = {
  success: boolean;
  message: string;
  data: MenuCategory[];
  links: PaginationLinks;
  meta: PaginationMeta;
};

export type MenuCategoryResponse = {
  success: boolean;
  message: string;
  data: MenuCategory;
};

export type ApiMessageResponse = {
  success: boolean;
  message: string;
};

type NormalizedMenuCategoryParams = {
  search?: string;
  is_active?: 0 | 1;
  page?: number;
  per_page?: number;
};

function normalizeParams(
  params: MenuCategoryListParams,
): NormalizedMenuCategoryParams {
  const normalized: NormalizedMenuCategoryParams = {};

  if (params.search?.trim()) {
    normalized.search = params.search.trim();
  }

  if (typeof params.is_active === "boolean") {
    normalized.is_active = params.is_active ? 1 : 0;
  }

  if (
    typeof params.page === "number" &&
    Number.isInteger(params.page) &&
    params.page > 0
  ) {
    normalized.page = params.page;
  }

  if (
    typeof params.per_page === "number" &&
    Number.isInteger(params.per_page) &&
    params.per_page > 0
  ) {
    normalized.per_page = params.per_page;
  }

  return normalized;
}

export async function getMenuCategories(
  params: MenuCategoryListParams = {},
): Promise<MenuCategoryListResponse> {
  const response =
    await api.get<MenuCategoryListResponse>(
      "/menu-categories",
      {
        params: normalizeParams(params),
      },
    );

  return response.data;
}

export async function createMenuCategory(
  payload: MenuCategoryPayload,
): Promise<MenuCategoryResponse> {
  const response =
    await api.post<MenuCategoryResponse>(
      "/menu-categories",
      payload,
    );

  return response.data;
}

export async function updateMenuCategory(
  id: number,
  payload: MenuCategoryPayload,
): Promise<MenuCategoryResponse> {
  const response =
    await api.put<MenuCategoryResponse>(
      `/menu-categories/${id}`,
      payload,
    );

  return response.data;
}

export async function deleteMenuCategory(
  id: number,
): Promise<ApiMessageResponse> {
  const response =
    await api.delete<ApiMessageResponse>(
      `/menu-categories/${id}`,
    );

  return response.data;
}