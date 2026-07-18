import api from "./http";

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

export type CatalogBranch = {
  id: number;
  code: string;
  name: string;
  is_main?: boolean;
  is_active: boolean;
};

export type CatalogCategory = {
  id: number;
  code: string;
  name: string;
  description: string | null;
  color: string | null;
  sort_order: number;
  is_active: boolean;
  menu_items_count?: number;
};

export type CatalogStation = {
  id: number;
  branch_id: number;
  code: string;
  name: string;
  station_type: string;
  description?: string | null;
  is_active: boolean;
  branch?: {
    id: number;
    code: string;
    name: string;
  };
};

export type BranchMenuItemSetting = {
  id: number;
  branch_id: number;
  menu_item_id: number;
  preparation_station_id: number;
  sale_price: number;
  is_available: boolean;
  sort_order: number;
  is_active: boolean;
  branch?: CatalogBranch;
  preparation_station?: CatalogStation;
  created_at?: string | null;
  updated_at?: string | null;
};

export type MenuItem = {
  id: number;
  menu_category_id: number;
  code: string;
  name: string;
  description: string | null;
  image_path: string | null;
  image_url: string | null;
  unit_code: string;
  tax_affectation_code: string;
  tax_rate: number;
  is_active: boolean;
  branch_settings_count?: number;
  category?: CatalogCategory;
  branch_settings: BranchMenuItemSetting[];
  created_at?: string | null;
  updated_at?: string | null;
};

export type BranchSettingPayload = {
  branch_id: number;
  preparation_station_id: number;
  sale_price: number;
  is_available: boolean;
  sort_order: number;
  is_active: boolean;
};

export type MenuItemPayload = {
  menu_category_id: number;
  code: string;
  name: string;
  description: string | null;
  image_path: string | null;
  unit_code: string;
  tax_affectation_code: string;
  tax_rate: number;
  is_active: boolean;
  branch_settings: BranchSettingPayload[];
};

export type MenuItemUpdatePayload = Partial<
  Omit<MenuItemPayload, "branch_settings">
> & {
  branch_settings?: BranchSettingPayload[];
};

export type MenuItemFilters = {
  search?: string;
  menu_category_id?: number;
  branch_id?: number;
  preparation_station_id?: number;
  is_active?: boolean;
  is_available?: boolean;
  page?: number;
  per_page?: number;
};

export async function getMenuItems(
  filters: MenuItemFilters,
): Promise<PaginatedResponse<MenuItem>> {
  const response = await api.get<PaginatedResponse<MenuItem>>("/menu-items", {
    params: {
      search: filters.search?.trim() || undefined,
      menu_category_id: filters.menu_category_id || undefined,
      branch_id: filters.branch_id || undefined,
      preparation_station_id:
        filters.preparation_station_id || undefined,
      is_active:
        typeof filters.is_active === "boolean"
          ? Number(filters.is_active)
          : undefined,
      is_available:
        typeof filters.is_available === "boolean"
          ? Number(filters.is_available)
          : undefined,
      page: filters.page ?? 1,
      per_page: filters.per_page ?? 20,
    },
  });

  return response.data;
}

export async function getMenuItem(
  id: number,
): Promise<SingleResponse<MenuItem>> {
  const response = await api.get<SingleResponse<MenuItem>>(`/menu-items/${id}`);
  return response.data;
}

export async function createMenuItem(
  payload: MenuItemPayload,
): Promise<SingleResponse<MenuItem>> {
  const response = await api.post<SingleResponse<MenuItem>>(
    "/menu-items",
    payload,
  );

  return response.data;
}

export async function updateMenuItem(
  id: number,
  payload: MenuItemUpdatePayload,
): Promise<SingleResponse<MenuItem>> {
  const response = await api.put<SingleResponse<MenuItem>>(
    `/menu-items/${id}`,
    payload,
  );

  return response.data;
}

export async function deleteMenuItem(
  id: number,
): Promise<{ success: boolean; message: string }> {
  const response = await api.delete<{ success: boolean; message: string }>(
    `/menu-items/${id}`,
  );

  return response.data;
}

export async function getCatalogBranches(): Promise<CatalogBranch[]> {
  const response = await api.get<PaginatedResponse<CatalogBranch>>("/branches", {
    params: { is_active: 1, per_page: 100 },
  });

  return response.data.data ?? [];
}

export async function getCatalogCategories(): Promise<CatalogCategory[]> {
  const response = await api.get<PaginatedResponse<CatalogCategory>>(
    "/menu-categories",
    { params: { is_active: 1, per_page: 100 } },
  );

  return response.data.data ?? [];
}

export async function getCatalogStations(): Promise<CatalogStation[]> {
  const response = await api.get<PaginatedResponse<CatalogStation>>(
    "/preparation-stations",
    { params: { is_active: 1, per_page: 100 } },
  );

  return response.data.data ?? [];
}
