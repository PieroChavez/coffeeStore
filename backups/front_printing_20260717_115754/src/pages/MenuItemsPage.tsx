import { useEffect, useMemo, useState } from "react";
import type { FormEvent } from "react";

import {
  AlertCircle,
  Check,
  ChevronLeft,
  ChevronRight,
  CircleDollarSign,
  Eye,
  EyeOff,
  Image as ImageIcon,
  LoaderCircle,
  Pencil,
  Plus,
  RefreshCw,
  Search,
  Store,
  Trash2,
  UtensilsCrossed,
  X,
} from "lucide-react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";

import {
  createMenuItem,
  deleteMenuItem,
  getCatalogBranches,
  getCatalogCategories,
  getCatalogStations,
  getMenuItems,
  updateMenuItem,
} from "../api/menuItemsApi";
import type {
  BranchSettingPayload,
  CatalogBranch,
  CatalogStation,
  MenuItem,
  MenuItemPayload,
  MenuItemUpdatePayload,
} from "../api/menuItemsApi";
import { useAuthStore } from "../auth/useAuthStore";
import { apiErrorMessage } from "../utils/apiError";

import "./MenuItemsPage.css";

type FilterValue = "ALL" | "YES" | "NO";

type BranchSettingForm = {
  branch_id: string;
  preparation_station_id: string;
  sale_price: string;
  sort_order: string;
  is_available: boolean;
  is_active: boolean;
};

type MenuItemForm = {
  menu_category_id: string;
  code: string;
  name: string;
  description: string;
  image_path: string;
  unit_code: string;
  tax_affectation_code: string;
  tax_rate: string;
  is_active: boolean;
  branch_settings: BranchSettingForm[];
};

const EMPTY_FORM: MenuItemForm = {
  menu_category_id: "",
  code: "",
  name: "",
  description: "",
  image_path: "",
  unit_code: "NIU",
  tax_affectation_code: "10",
  tax_rate: "18",
  is_active: true,
  branch_settings: [],
};

function normalizeCode(value: string): string {
  return value
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .toUpperCase()
    .replace(/[^A-Z0-9]+/g, "-")
    .replace(/^-+|-+$/g, "")
    .slice(0, 50);
}

function money(value: number): string {
  return new Intl.NumberFormat("es-PE", {
    style: "currency",
    currency: "PEN",
    minimumFractionDigits: 2,
  }).format(value);
}

function toBooleanFilter(value: FilterValue): boolean | undefined {
  if (value === "YES") return true;
  if (value === "NO") return false;
  return undefined;
}

function defaultSetting(
  branches: CatalogBranch[],
  stations: CatalogStation[],
): BranchSettingForm {
  const branch =
    branches.find((item) => item.is_main && item.is_active) ??
    branches.find((item) => item.is_active) ??
    branches[0];

  const station = stations.find(
    (item) =>
      item.branch_id === branch?.id &&
      item.is_active &&
      item.station_type !== "DISPATCH",
  );

  return {
    branch_id: branch ? String(branch.id) : "",
    preparation_station_id: station ? String(station.id) : "",
    sale_price: "",
    sort_order: "0",
    is_available: true,
    is_active: true,
  };
}

function productToForm(product: MenuItem): MenuItemForm {
  return {
    menu_category_id: String(product.menu_category_id),
    code: product.code,
    name: product.name,
    description: product.description ?? "",
    image_path: product.image_path ?? "",
    unit_code: product.unit_code || "NIU",
    tax_affectation_code: product.tax_affectation_code || "10",
    tax_rate: String(product.tax_rate ?? 18),
    is_active: product.is_active,
    branch_settings: product.branch_settings.map((setting) => ({
      branch_id: String(setting.branch_id),
      preparation_station_id: String(setting.preparation_station_id),
      sale_price: String(setting.sale_price),
      sort_order: String(setting.sort_order),
      is_available: setting.is_available,
      is_active: setting.is_active,
    })),
  };
}

function formToPayload(form: MenuItemForm): MenuItemPayload {
  return {
    menu_category_id: Number(form.menu_category_id),
    code: normalizeCode(form.code),
    name: form.name.trim(),
    description: form.description.trim() || null,
    image_path: form.image_path.trim() || null,
    unit_code: form.unit_code.trim().toUpperCase() || "NIU",
    tax_affectation_code: form.tax_affectation_code.trim() || "10",
    tax_rate: Number(form.tax_rate),
    is_active: form.is_active,
    branch_settings: form.branch_settings.map(
      (setting): BranchSettingPayload => ({
        branch_id: Number(setting.branch_id),
        preparation_station_id: Number(setting.preparation_station_id),
        sale_price: Number(setting.sale_price),
        sort_order: Number(setting.sort_order || 0),
        is_available: setting.is_available,
        is_active: setting.is_active,
      }),
    ),
  };
}

function Switch({
  checked,
  onChange,
  label,
  disabled = false,
}: {
  checked: boolean;
  onChange: (checked: boolean) => void;
  label: string;
  disabled?: boolean;
}) {
  return (
    <label className={`menu-switch ${disabled ? "menu-switch--disabled" : ""}`}>
      <input
        type="checkbox"
        checked={checked}
        onChange={(event) => onChange(event.target.checked)}
        disabled={disabled}
      />
      <span className="menu-switch__track">
        <span className="menu-switch__thumb" />
      </span>
      <strong>{label}</strong>
    </label>
  );
}

function MenuItemsPage() {
  const queryClient = useQueryClient();
  const hasPermission = useAuthStore((state) => state.hasPermission);
  const canManage = hasPermission("catalog.manage");

  const [search, setSearch] = useState("");
  const [debouncedSearch, setDebouncedSearch] = useState("");
  const [categoryFilter, setCategoryFilter] = useState("");
  const [branchFilter, setBranchFilter] = useState("");
  const [stationFilter, setStationFilter] = useState("");
  const [activeFilter, setActiveFilter] = useState<FilterValue>("ALL");
  const [availabilityFilter, setAvailabilityFilter] =
    useState<FilterValue>("ALL");
  const [page, setPage] = useState(1);

  const [formOpen, setFormOpen] = useState(false);
  const [editingItem, setEditingItem] = useState<MenuItem | null>(null);
  const [form, setForm] = useState<MenuItemForm>(EMPTY_FORM);
  const [formError, setFormError] = useState("");
  const [notice, setNotice] = useState("");
  const [error, setError] = useState("");
  const [deleteTarget, setDeleteTarget] = useState<MenuItem | null>(null);

  useEffect(() => {
    const timer = window.setTimeout(() => {
      setDebouncedSearch(search.trim());
      setPage(1);
    }, 350);

    return () => window.clearTimeout(timer);
  }, [search]);

  const branchesQuery = useQuery({
    queryKey: ["catalog-branches"],
    queryFn: getCatalogBranches,
  });

  const categoriesQuery = useQuery({
    queryKey: ["catalog-categories"],
    queryFn: getCatalogCategories,
  });

  const stationsQuery = useQuery({
    queryKey: ["catalog-stations"],
    queryFn: getCatalogStations,
  });

  const branches = branchesQuery.data ?? [];
  const categories = categoriesQuery.data ?? [];
  const stations = stationsQuery.data ?? [];

  const productsQuery = useQuery({
    queryKey: [
      "menu-items",
      debouncedSearch,
      categoryFilter,
      branchFilter,
      stationFilter,
      activeFilter,
      availabilityFilter,
      page,
    ],
    queryFn: () =>
      getMenuItems({
        search: debouncedSearch || undefined,
        menu_category_id: categoryFilter
          ? Number(categoryFilter)
          : undefined,
        branch_id: branchFilter ? Number(branchFilter) : undefined,
        preparation_station_id: stationFilter
          ? Number(stationFilter)
          : undefined,
        is_active: toBooleanFilter(activeFilter),
        is_available: toBooleanFilter(availabilityFilter),
        page,
        per_page: 20,
      }),
    placeholderData: (previousData) => previousData,
  });

  const products = productsQuery.data?.data ?? [];
  const meta = productsQuery.data?.meta;

  const filteredStations = useMemo(() => {
    if (!branchFilter) {
      return stations.filter((station) => station.station_type !== "DISPATCH");
    }

    return stations.filter(
      (station) =>
        station.branch_id === Number(branchFilter) &&
        station.station_type !== "DISPATCH",
    );
  }, [branchFilter, stations]);

  useEffect(() => {
    if (
      stationFilter &&
      !filteredStations.some((station) => station.id === Number(stationFilter))
    ) {
      setStationFilter("");
    }
  }, [filteredStations, stationFilter]);

  const saveMutation = useMutation({
    mutationFn: async ({
      id,
      payload,
    }: {
      id: number | null;
      payload: MenuItemPayload;
    }) => {
      if (id === null) {
        return createMenuItem(payload);
      }

      return updateMenuItem(id, payload);
    },
    onSuccess: async (response) => {
      setNotice(response.message);
      setError("");
      closeForm();
      await Promise.all([
        queryClient.invalidateQueries({ queryKey: ["menu-items"] }),
        queryClient.invalidateQueries({ queryKey: ["operational-menu"] }),
        queryClient.invalidateQueries({ queryKey: ["catalog-categories"] }),
      ]);
    },
    onError: (mutationError) => setFormError(apiErrorMessage(mutationError)),
  });

  const updateMutation = useMutation({
    mutationFn: ({
      id,
      payload,
    }: {
      id: number;
      payload: MenuItemUpdatePayload;
    }) => updateMenuItem(id, payload),
    onSuccess: async (response) => {
      setNotice(response.message);
      setError("");
      await Promise.all([
        queryClient.invalidateQueries({ queryKey: ["menu-items"] }),
        queryClient.invalidateQueries({ queryKey: ["operational-menu"] }),
      ]);
    },
    onError: (mutationError) => setError(apiErrorMessage(mutationError)),
  });

  const deleteMutation = useMutation({
    mutationFn: deleteMenuItem,
    onSuccess: async (response) => {
      setNotice(response.message);
      setError("");
      setDeleteTarget(null);
      await Promise.all([
        queryClient.invalidateQueries({ queryKey: ["menu-items"] }),
        queryClient.invalidateQueries({ queryKey: ["operational-menu"] }),
        queryClient.invalidateQueries({ queryKey: ["catalog-categories"] }),
      ]);
    },
    onError: (mutationError) => setError(apiErrorMessage(mutationError)),
  });

  function openCreate(): void {
    const initialSetting = defaultSetting(branches, stations);
    setEditingItem(null);
    setForm({
      ...EMPTY_FORM,
      menu_category_id: categories[0] ? String(categories[0].id) : "",
      branch_settings: initialSetting.branch_id ? [initialSetting] : [],
    });
    setFormError("");
    setFormOpen(true);
  }

  function openEdit(item: MenuItem): void {
    setEditingItem(item);
    setForm(productToForm(item));
    setFormError("");
    setFormOpen(true);
  }

  function closeForm(): void {
    if (saveMutation.isPending) return;
    setFormOpen(false);
    setEditingItem(null);
    setForm(EMPTY_FORM);
    setFormError("");
  }

  function updateSetting(
    index: number,
    changes: Partial<BranchSettingForm>,
  ): void {
    setForm((current) => ({
      ...current,
      branch_settings: current.branch_settings.map((setting, settingIndex) =>
        settingIndex === index ? { ...setting, ...changes } : setting,
      ),
    }));
  }

  function selectSettingBranch(index: number, branchId: string): void {
    const firstStation = stations.find(
      (station) =>
        station.branch_id === Number(branchId) &&
        station.is_active &&
        station.station_type !== "DISPATCH",
    );

    updateSetting(index, {
      branch_id: branchId,
      preparation_station_id: firstStation ? String(firstStation.id) : "",
    });
  }

  function addBranchSetting(): void {
    const used = new Set(form.branch_settings.map((setting) => setting.branch_id));
    const branch = branches.find(
      (item) => item.is_active && !used.has(String(item.id)),
    );

    if (!branch) {
      setFormError("Todas las sucursales disponibles ya fueron agregadas.");
      return;
    }

    const station = stations.find(
      (item) =>
        item.branch_id === branch.id &&
        item.is_active &&
        item.station_type !== "DISPATCH",
    );

    setForm((current) => ({
      ...current,
      branch_settings: [
        ...current.branch_settings,
        {
          branch_id: String(branch.id),
          preparation_station_id: station ? String(station.id) : "",
          sale_price: "",
          sort_order: "0",
          is_available: true,
          is_active: true,
        },
      ],
    }));
    setFormError("");
  }

  function removeBranchSetting(index: number): void {
    setForm((current) => ({
      ...current,
      branch_settings: current.branch_settings.filter(
        (_, settingIndex) => settingIndex !== index,
      ),
    }));
  }

  function validateForm(): string | null {
    if (!form.menu_category_id) return "Selecciona una categoría.";
    if (!normalizeCode(form.code)) return "Ingresa el código del producto.";
    if (!form.name.trim()) return "Ingresa el nombre del producto.";
    if (form.branch_settings.length === 0) {
      return "Configura el producto por lo menos en una sucursal.";
    }

    const usedBranches = new Set<string>();

    for (const setting of form.branch_settings) {
      if (!setting.branch_id) return "Selecciona la sucursal.";
      if (usedBranches.has(setting.branch_id)) {
        return "No puedes repetir la misma sucursal.";
      }
      usedBranches.add(setting.branch_id);

      if (!setting.preparation_station_id) {
        return "Selecciona la estación de preparación.";
      }
      if (!setting.sale_price || Number(setting.sale_price) <= 0) {
        return "El precio de venta debe ser mayor a cero.";
      }
    }

    return null;
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>): void {
    event.preventDefault();
    const validationError = validateForm();

    if (validationError) {
      setFormError(validationError);
      return;
    }

    setFormError("");
    saveMutation.mutate({
      id: editingItem?.id ?? null,
      payload: formToPayload(form),
    });
  }

  function toggleProductActive(item: MenuItem): void {
    updateMutation.mutate({
      id: item.id,
      payload: { is_active: !item.is_active },
    });
  }

  function toggleProductAvailability(item: MenuItem): void {
    const nextAvailable = !item.branch_settings.every(
      (setting) => setting.is_available,
    );

    updateMutation.mutate({
      id: item.id,
      payload: {
        branch_settings: item.branch_settings.map((setting) => ({
          branch_id: setting.branch_id,
          preparation_station_id: setting.preparation_station_id,
          sale_price: setting.sale_price,
          sort_order: setting.sort_order,
          is_available: nextAvailable,
          is_active: setting.is_active,
        })),
      },
    });
  }

  function clearFilters(): void {
    setSearch("");
    setDebouncedSearch("");
    setCategoryFilter("");
    setBranchFilter("");
    setStationFilter("");
    setActiveFilter("ALL");
    setAvailabilityFilter("ALL");
    setPage(1);
  }

  const masterLoading =
    branchesQuery.isLoading || categoriesQuery.isLoading || stationsQuery.isLoading;

  return (
    <section className="op-page menu-items-page">
      <header className="op-page-header">
        <div>
          <span className="op-page-header__eyebrow">Carta del restaurante</span>
          <h1>Productos y precios</h1>
          <p>
            Administra platos, bebidas, precios, sucursales y estaciones de
            preparación. Los productos disponibles aparecen automáticamente en
            Pedidos del mozo.
          </p>
        </div>

        {canManage && (
          <button
            type="button"
            className="op-primary"
            onClick={openCreate}
            disabled={masterLoading}
          >
            <Plus size={18} />
            Nuevo producto
          </button>
        )}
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
          <AlertCircle size={18} />
          <span>{error}</span>
          <button type="button" onClick={() => setError("")}>
            <X size={17} />
          </button>
        </div>
      )}

      <div className="menu-summary-grid">
        <article className="op-card menu-summary-card">
          <span className="menu-summary-card__icon">
            <UtensilsCrossed size={19} />
          </span>
          <div>
            <small>Total de productos</small>
            <strong>{meta?.total ?? products.length}</strong>
          </div>
        </article>

        <article className="op-card menu-summary-card">
          <span className="menu-summary-card__icon menu-summary-card__icon--green">
            <Eye size={19} />
          </span>
          <div>
            <small>Activos en esta página</small>
            <strong>{products.filter((item) => item.is_active).length}</strong>
          </div>
        </article>

        <article className="op-card menu-summary-card">
          <span className="menu-summary-card__icon menu-summary-card__icon--amber">
            <CircleDollarSign size={19} />
          </span>
          <div>
            <small>Disponibles en esta página</small>
            <strong>
              {
                products.filter((item) =>
                  item.branch_settings.some(
                    (setting) => setting.is_active && setting.is_available,
                  ),
                ).length
              }
            </strong>
          </div>
        </article>

        <article className="op-card menu-summary-card">
          <span className="menu-summary-card__icon menu-summary-card__icon--blue">
            <Store size={19} />
          </span>
          <div>
            <small>Sucursales activas</small>
            <strong>{branches.filter((item) => item.is_active).length}</strong>
          </div>
        </article>
      </div>

      <div className="op-card menu-filter-panel">
        <div className="op-search menu-filter-panel__search">
          <Search size={18} />
          <input
            value={search}
            onChange={(event) => setSearch(event.target.value)}
            placeholder="Buscar por código, nombre o descripción..."
          />
        </div>

        <select
          className="op-select"
          value={categoryFilter}
          onChange={(event) => {
            setCategoryFilter(event.target.value);
            setPage(1);
          }}
        >
          <option value="">Todas las categorías</option>
          {categories.map((category) => (
            <option key={category.id} value={category.id}>
              {category.name}
            </option>
          ))}
        </select>

        <select
          className="op-select"
          value={branchFilter}
          onChange={(event) => {
            setBranchFilter(event.target.value);
            setPage(1);
          }}
        >
          <option value="">Todas las sucursales</option>
          {branches.map((branch) => (
            <option key={branch.id} value={branch.id}>
              {branch.name}
            </option>
          ))}
        </select>

        <select
          className="op-select"
          value={stationFilter}
          onChange={(event) => {
            setStationFilter(event.target.value);
            setPage(1);
          }}
        >
          <option value="">Todas las estaciones</option>
          {filteredStations.map((station) => (
            <option key={station.id} value={station.id}>
              {station.name}
            </option>
          ))}
        </select>

        <select
          className="op-select"
          value={availabilityFilter}
          onChange={(event) => {
            setAvailabilityFilter(event.target.value as FilterValue);
            setPage(1);
          }}
        >
          <option value="ALL">Cualquier disponibilidad</option>
          <option value="YES">Disponibles</option>
          <option value="NO">Agotados</option>
        </select>

        <select
          className="op-select"
          value={activeFilter}
          onChange={(event) => {
            setActiveFilter(event.target.value as FilterValue);
            setPage(1);
          }}
        >
          <option value="ALL">Cualquier estado</option>
          <option value="YES">Activos</option>
          <option value="NO">Inactivos</option>
        </select>

        <button type="button" className="op-secondary" onClick={clearFilters}>
          <RefreshCw size={17} />
          Limpiar
        </button>
      </div>

      {productsQuery.isLoading || masterLoading ? (
        <div className="op-loading">
          <LoaderCircle className="menu-spin" size={30} />
          <strong>Cargando productos...</strong>
        </div>
      ) : productsQuery.isError ? (
        <div className="op-empty">
          <AlertCircle size={32} />
          <strong>No se pudo cargar la carta</strong>
          <p>{apiErrorMessage(productsQuery.error)}</p>
          <button
            type="button"
            className="op-secondary"
            onClick={() => void productsQuery.refetch()}
          >
            <RefreshCw size={17} />
            Reintentar
          </button>
        </div>
      ) : products.length === 0 ? (
        <div className="op-empty">
          <UtensilsCrossed size={34} />
          <strong>No se encontraron productos</strong>
          <p>
            Registra el primer producto de la carta o modifica los filtros de
            búsqueda.
          </p>
          {canManage && (
            <button type="button" className="op-primary" onClick={openCreate}>
              <Plus size={17} />
              Registrar producto
            </button>
          )}
        </div>
      ) : (
        <div className="op-card menu-products-panel">
          <div className="menu-products-table-wrap">
            <table className="menu-products-table">
              <thead>
                <tr>
                  <th>Producto</th>
                  <th>Categoría</th>
                  <th>Precio y sucursal</th>
                  <th>Preparación</th>
                  <th>Disponibilidad</th>
                  <th>Estado</th>
                  <th aria-label="Acciones" />
                </tr>
              </thead>
              <tbody>
                {products.map((item) => {
                  const firstSetting = item.branch_settings[0];
                  const allAvailable =
                    item.branch_settings.length > 0 &&
                    item.branch_settings.every(
                      (setting) => setting.is_available && setting.is_active,
                    );

                  return (
                    <tr key={item.id}>
                      <td>
                        <div className="menu-product-identity">
                          <div className="menu-product-image">
                            {item.image_url ? (
                              <img src={item.image_url} alt={item.name} />
                            ) : (
                              <ImageIcon size={20} />
                            )}
                          </div>
                          <div>
                            <small>{item.code}</small>
                            <strong>{item.name}</strong>
                            <p>{item.description || "Sin descripción"}</p>
                          </div>
                        </div>
                      </td>
                      <td>
                        <span className="menu-category-pill">
                          <i
                            style={{
                              background: item.category?.color || "#c81e1e",
                            }}
                          />
                          {item.category?.name ?? "Sin categoría"}
                        </span>
                      </td>
                      <td>
                        {firstSetting ? (
                          <div className="menu-setting-summary">
                            <strong>{money(firstSetting.sale_price)}</strong>
                            <span>
                              {firstSetting.branch?.name ??
                                `Sucursal ${firstSetting.branch_id}`}
                            </span>
                            {item.branch_settings.length > 1 && (
                              <small>
                                +{item.branch_settings.length - 1} configuración
                              </small>
                            )}
                          </div>
                        ) : (
                          <span className="op-badge op-badge--danger">
                            Sin precio
                          </span>
                        )}
                      </td>
                      <td>
                        <div className="menu-station-summary">
                          <span>
                            {firstSetting?.preparation_station?.name ??
                              "Sin estación"}
                          </span>
                          <small>
                            {firstSetting?.preparation_station?.station_type ??
                              "—"}
                          </small>
                        </div>
                      </td>
                      <td>
                        <button
                          type="button"
                          className={`menu-state-button ${
                            allAvailable
                              ? "menu-state-button--available"
                              : "menu-state-button--unavailable"
                          }`}
                          onClick={() => toggleProductAvailability(item)}
                          disabled={!canManage || updateMutation.isPending}
                          title={
                            canManage
                              ? "Cambiar disponibilidad en todas las sucursales"
                              : "Sin permiso para modificar"
                          }
                        >
                          {allAvailable ? <Eye size={15} /> : <EyeOff size={15} />}
                          {allAvailable ? "Disponible" : "Agotado"}
                        </button>
                      </td>
                      <td>
                        <button
                          type="button"
                          className={`menu-state-button ${
                            item.is_active
                              ? "menu-state-button--active"
                              : "menu-state-button--inactive"
                          }`}
                          onClick={() => toggleProductActive(item)}
                          disabled={!canManage || updateMutation.isPending}
                        >
                          <span />
                          {item.is_active ? "Activo" : "Inactivo"}
                        </button>
                      </td>
                      <td>
                        <div className="menu-row-actions">
                          {canManage && (
                            <>
                              <button
                                type="button"
                                onClick={() => openEdit(item)}
                                title="Editar producto"
                              >
                                <Pencil size={16} />
                              </button>
                              <button
                                type="button"
                                className="menu-row-actions__danger"
                                onClick={() => setDeleteTarget(item)}
                                title="Eliminar producto"
                              >
                                <Trash2 size={16} />
                              </button>
                            </>
                          )}
                        </div>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>

          {meta && meta.last_page > 1 && (
            <footer className="menu-pagination">
              <span>
                Mostrando {meta.from ?? 0}–{meta.to ?? 0} de {meta.total}
              </span>
              <div>
                <button
                  type="button"
                  onClick={() => setPage((current) => Math.max(1, current - 1))}
                  disabled={page <= 1}
                >
                  <ChevronLeft size={17} />
                </button>
                <strong>
                  Página {meta.current_page} de {meta.last_page}
                </strong>
                <button
                  type="button"
                  onClick={() =>
                    setPage((current) => Math.min(meta.last_page, current + 1))
                  }
                  disabled={page >= meta.last_page}
                >
                  <ChevronRight size={17} />
                </button>
              </div>
            </footer>
          )}
        </div>
      )}

      {formOpen && (
        <div className="op-modal-backdrop">
          <form
            className="op-modal op-modal--wide menu-product-modal"
            onSubmit={handleSubmit}
          >
            <header className="op-modal__header">
              <div>
                <span>{editingItem ? "Editar producto" : "Nuevo producto"}</span>
                <h2>{editingItem ? editingItem.name : "Agregar a la carta"}</h2>
                <p>
                  Completa la información comercial y la configuración por
                  sucursal.
                </p>
              </div>
              <button
                type="button"
                className="op-modal__close"
                onClick={closeForm}
                aria-label="Cerrar"
              >
                <X size={20} />
              </button>
            </header>

            <div className="op-modal__body menu-product-modal__body">
              {formError && (
                <div className="op-notice op-notice--error">
                  <AlertCircle size={18} />
                  <span>{formError}</span>
                </div>
              )}

              <div className="menu-form-layout">
                <div className="menu-form-main">
                  <section className="menu-form-section">
                    <header>
                      <div>
                        <strong>Información del producto</strong>
                        <span>Datos que verá el mozo en la carta.</span>
                      </div>
                    </header>

                    <div className="op-form-grid">
                      <label className="op-field">
                        <span>Categoría *</span>
                        <select
                          className="op-select"
                          value={form.menu_category_id}
                          onChange={(event) =>
                            setForm((current) => ({
                              ...current,
                              menu_category_id: event.target.value,
                            }))
                          }
                        >
                          <option value="">Seleccionar categoría</option>
                          {categories.map((category) => (
                            <option key={category.id} value={category.id}>
                              {category.name}
                            </option>
                          ))}
                        </select>
                      </label>

                      <label className="op-field">
                        <span>Código *</span>
                        <input
                          className="op-input"
                          value={form.code}
                          onChange={(event) =>
                            setForm((current) => ({
                              ...current,
                              code: normalizeCode(event.target.value),
                            }))
                          }
                          placeholder="LOMO-SALTADO"
                          maxLength={50}
                        />
                      </label>

                      <label className="op-field op-form-grid__full">
                        <span>Nombre del producto *</span>
                        <input
                          className="op-input"
                          value={form.name}
                          onChange={(event) => {
                            const name = event.target.value;
                            setForm((current) => ({
                              ...current,
                              name,
                              code: current.code
                                ? current.code
                                : normalizeCode(name),
                            }));
                          }}
                          placeholder="Ej. Lomo saltado"
                          maxLength={160}
                        />
                      </label>

                      <label className="op-field op-form-grid__full">
                        <span>Descripción</span>
                        <textarea
                          className="op-textarea"
                          value={form.description}
                          onChange={(event) =>
                            setForm((current) => ({
                              ...current,
                              description: event.target.value,
                            }))
                          }
                          placeholder="Ingredientes o presentación del producto..."
                          maxLength={500}
                        />
                      </label>
                    </div>
                  </section>

                  <section className="menu-form-section">
                    <header>
                      <div>
                        <strong>Configuración por sucursal</strong>
                        <span>
                          Define precio, estación y disponibilidad para cada local.
                        </span>
                      </div>
                      <button
                        type="button"
                        className="op-secondary"
                        onClick={addBranchSetting}
                        disabled={form.branch_settings.length >= branches.length}
                      >
                        <Plus size={16} />
                        Agregar sucursal
                      </button>
                    </header>

                    <div className="menu-branch-settings">
                      {form.branch_settings.length === 0 ? (
                        <div className="menu-branch-settings__empty">
                          <Store size={25} />
                          <span>Agrega por lo menos una sucursal.</span>
                          <button
                            type="button"
                            className="op-secondary"
                            onClick={addBranchSetting}
                          >
                            <Plus size={16} />
                            Agregar
                          </button>
                        </div>
                      ) : (
                        form.branch_settings.map((setting, index) => {
                          const availableStations = stations.filter(
                            (station) =>
                              station.branch_id === Number(setting.branch_id) &&
                              station.is_active &&
                              station.station_type !== "DISPATCH",
                          );

                          return (
                            <article key={`${setting.branch_id}-${index}`}>
                              <div className="menu-branch-settings__number">
                                {index + 1}
                              </div>

                              <div className="menu-branch-settings__fields">
                                <label className="op-field">
                                  <span>Sucursal *</span>
                                  <select
                                    className="op-select"
                                    value={setting.branch_id}
                                    onChange={(event) =>
                                      selectSettingBranch(index, event.target.value)
                                    }
                                  >
                                    <option value="">Seleccionar</option>
                                    {branches.map((branch) => (
                                      <option
                                        key={branch.id}
                                        value={branch.id}
                                        disabled={form.branch_settings.some(
                                          (other, otherIndex) =>
                                            otherIndex !== index &&
                                            other.branch_id === String(branch.id),
                                        )}
                                      >
                                        {branch.name}
                                      </option>
                                    ))}
                                  </select>
                                </label>

                                <label className="op-field">
                                  <span>Estación *</span>
                                  <select
                                    className="op-select"
                                    value={setting.preparation_station_id}
                                    onChange={(event) =>
                                      updateSetting(index, {
                                        preparation_station_id: event.target.value,
                                      })
                                    }
                                  >
                                    <option value="">Seleccionar</option>
                                    {availableStations.map((station) => (
                                      <option key={station.id} value={station.id}>
                                        {station.name}
                                      </option>
                                    ))}
                                  </select>
                                </label>

                                <label className="op-field">
                                  <span>Precio de venta *</span>
                                  <div className="menu-money-input">
                                    <span>S/</span>
                                    <input
                                      className="op-input"
                                      type="number"
                                      min="0.01"
                                      step="0.01"
                                      value={setting.sale_price}
                                      onChange={(event) =>
                                        updateSetting(index, {
                                          sale_price: event.target.value,
                                        })
                                      }
                                      placeholder="0.00"
                                    />
                                  </div>
                                </label>

                                <label className="op-field">
                                  <span>Orden visual</span>
                                  <input
                                    className="op-input"
                                    type="number"
                                    min="0"
                                    step="1"
                                    value={setting.sort_order}
                                    onChange={(event) =>
                                      updateSetting(index, {
                                        sort_order: event.target.value,
                                      })
                                    }
                                  />
                                </label>

                                <div className="menu-branch-settings__switches">
                                  <Switch
                                    checked={setting.is_available}
                                    onChange={(checked) =>
                                      updateSetting(index, {
                                        is_available: checked,
                                      })
                                    }
                                    label="Disponible"
                                  />
                                  <Switch
                                    checked={setting.is_active}
                                    onChange={(checked) =>
                                      updateSetting(index, { is_active: checked })
                                    }
                                    label="Activo"
                                  />
                                </div>
                              </div>

                              <button
                                type="button"
                                className="menu-branch-settings__remove"
                                onClick={() => removeBranchSetting(index)}
                                disabled={form.branch_settings.length === 1}
                                title="Quitar sucursal"
                              >
                                <Trash2 size={17} />
                              </button>
                            </article>
                          );
                        })
                      )}
                    </div>
                  </section>
                </div>

                <aside className="menu-form-aside">
                  <section className="menu-image-card">
                    <div className="menu-image-card__preview">
                      {form.image_path ? (
                        <img src={form.image_path} alt="Vista previa" />
                      ) : (
                        <>
                          <ImageIcon size={34} />
                          <span>Sin imagen</span>
                        </>
                      )}
                    </div>
                    <label className="op-field">
                      <span>URL o ruta de imagen</span>
                      <input
                        className="op-input"
                        value={form.image_path}
                        onChange={(event) =>
                          setForm((current) => ({
                            ...current,
                            image_path: event.target.value,
                          }))
                        }
                        placeholder="https://... o products/plato.jpg"
                        maxLength={500}
                      />
                    </label>
                    <p>
                      La API actual guarda una URL o ruta. La carga directa de
                      archivos se conectará cuando agreguemos el endpoint de
                      imágenes.
                    </p>
                  </section>

                  <section className="menu-tax-card">
                    <header>
                      <strong>Datos tributarios</strong>
                      <span>Valores estándar para alimentos y bebidas.</span>
                    </header>

                    <label className="op-field">
                      <span>Unidad SUNAT</span>
                      <input
                        className="op-input"
                        value={form.unit_code}
                        onChange={(event) =>
                          setForm((current) => ({
                            ...current,
                            unit_code: event.target.value.toUpperCase(),
                          }))
                        }
                        maxLength={10}
                      />
                    </label>

                    <label className="op-field">
                      <span>Afectación IGV</span>
                      <select
                        className="op-select"
                        value={form.tax_affectation_code}
                        onChange={(event) =>
                          setForm((current) => ({
                            ...current,
                            tax_affectation_code: event.target.value,
                          }))
                        }
                      >
                        <option value="10">10 - Gravado</option>
                        <option value="20">20 - Exonerado</option>
                        <option value="30">30 - Inafecto</option>
                      </select>
                    </label>

                    <label className="op-field">
                      <span>Tasa IGV (%)</span>
                      <input
                        className="op-input"
                        type="number"
                        min="0"
                        max="100"
                        step="0.01"
                        value={form.tax_rate}
                        onChange={(event) =>
                          setForm((current) => ({
                            ...current,
                            tax_rate: event.target.value,
                          }))
                        }
                      />
                    </label>

                    <Switch
                      checked={form.is_active}
                      onChange={(checked) =>
                        setForm((current) => ({
                          ...current,
                          is_active: checked,
                        }))
                      }
                      label="Producto activo"
                    />
                  </section>
                </aside>
              </div>
            </div>

            <footer className="op-modal__footer">
              <button type="button" className="op-secondary" onClick={closeForm}>
                Cancelar
              </button>
              <button
                type="submit"
                className="op-primary"
                disabled={saveMutation.isPending}
              >
                {saveMutation.isPending ? (
                  <LoaderCircle className="menu-spin" size={17} />
                ) : (
                  <Check size={17} />
                )}
                {editingItem ? "Guardar cambios" : "Crear producto"}
              </button>
            </footer>
          </form>
        </div>
      )}

      {deleteTarget && (
        <div className="op-modal-backdrop">
          <div className="op-modal menu-delete-modal">
            <header className="op-modal__header">
              <div>
                <span>Eliminar producto</span>
                <h2>¿Eliminar {deleteTarget.name}?</h2>
                <p>
                  Se retirará de la carta. Los pedidos y comprobantes anteriores
                  conservarán la información histórica.
                </p>
              </div>
              <button
                type="button"
                className="op-modal__close"
                onClick={() => setDeleteTarget(null)}
              >
                <X size={20} />
              </button>
            </header>
            <div className="op-modal__body">
              <div className="menu-delete-warning">
                <AlertCircle size={23} />
                <div>
                  <strong>Esta acción no se muestra en la carta operativa.</strong>
                  <span>
                    Para retirarlo temporalmente, también puedes marcarlo como
                    inactivo o agotado.
                  </span>
                </div>
              </div>
            </div>
            <footer className="op-modal__footer">
              <button
                type="button"
                className="op-secondary"
                onClick={() => setDeleteTarget(null)}
                disabled={deleteMutation.isPending}
              >
                Cancelar
              </button>
              <button
                type="button"
                className="op-danger"
                onClick={() => deleteMutation.mutate(deleteTarget.id)}
                disabled={deleteMutation.isPending}
              >
                {deleteMutation.isPending ? (
                  <LoaderCircle className="menu-spin" size={17} />
                ) : (
                  <Trash2 size={17} />
                )}
                Eliminar producto
              </button>
            </footer>
          </div>
        </div>
      )}
    </section>
  );
}

export default MenuItemsPage;
