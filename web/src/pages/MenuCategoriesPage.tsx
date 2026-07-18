import {
  useEffect,
  useMemo,
  useState,
} from "react";

import type {
  CSSProperties,
  FormEvent,
} from "react";

import axios from "axios";

import {
  Check,
  CircleAlert,
  Edit3,
  Layers3,
  LoaderCircle,
  Palette,
  Plus,
  RefreshCw,
  Search,
  Tags,
  Trash2,
  X,
} from "lucide-react";

import {
  keepPreviousData,
  useMutation,
  useQuery,
  useQueryClient,
} from "@tanstack/react-query";

import {
  createMenuCategory,
  deleteMenuCategory,
  getMenuCategories,
  updateMenuCategory,
} from "../api/menuCategoriesApi";

import type {
  MenuCategory,
  MenuCategoryPayload,
} from "../api/menuCategoriesApi";

import { useAuthStore } from "../auth/useAuthStore";

import "./MenuCategoriesPage.css";

type ApiErrorResponse = {
  message?: string;
  errors?: Record<string, string[]>;
};

type StatusFilter =
  | "ALL"
  | "ACTIVE"
  | "INACTIVE";

type CategoryFormState = {
  code: string;
  name: string;
  description: string;
  color: string;
  sort_order: string;
  is_active: boolean;
};

const emptyForm: CategoryFormState = {
  code: "",
  name: "",
  description: "",
  color: "#C81E1E",
  sort_order: "0",
  is_active: true,
};

const suggestedColors = [
  "#C81E1E",
  "#DC2626",
  "#F97316",
  "#D97706",
  "#16A34A",
  "#0284C7",
  "#2563EB",
  "#7C3AED",
  "#DB2777",
  "#92400E",
];

function nullableText(
  value: string,
): string | null {
  const normalized = value.trim();

  return normalized !== ""
    ? normalized
    : null;
}

function normalizeHexColor(
  value: string,
): string {
  const normalized = value
    .trim()
    .toUpperCase();

  if (/^#[0-9A-F]{6}$/.test(normalized)) {
    return normalized;
  }

  return "#C81E1E";
}

function requestErrorMessage(
  error: unknown,
): string {
  if (
    axios.isAxiosError<ApiErrorResponse>(error)
  ) {
    const validationErrors =
      error.response?.data?.errors;

    if (validationErrors) {
      const firstError = Object.values(
        validationErrors,
      )
        .flat()
        .find(Boolean);

      if (firstError) {
        return firstError;
      }
    }

    return (
      error.response?.data?.message ??
      "No se pudo completar la operación."
    );
  }

  return "Ocurrió un error inesperado.";
}

function categoryToForm(
  category: MenuCategory,
): CategoryFormState {
  return {
    code: category.code,
    name: category.name,
    description:
      category.description ?? "",
    color: category.color,
    sort_order: String(
      category.sort_order,
    ),
    is_active: category.is_active,
  };
}

function MenuCategoriesPage() {
  const queryClient = useQueryClient();

  const hasPermission = useAuthStore(
    (state) => state.hasPermission,
  );

  const canManage = hasPermission(
    "catalog.manage",
  );

  const [searchInput, setSearchInput] =
    useState("");

  const [search, setSearch] =
    useState("");

  const [statusFilter, setStatusFilter] =
    useState<StatusFilter>("ALL");

  const [modalOpen, setModalOpen] =
    useState(false);

  const [
    editingCategory,
    setEditingCategory,
  ] = useState<MenuCategory | null>(null);

  const [
    deleteTarget,
    setDeleteTarget,
  ] = useState<MenuCategory | null>(null);

  const [form, setForm] =
    useState<CategoryFormState>(
      emptyForm,
    );

  const [formError, setFormError] =
    useState("");

  const [notice, setNotice] =
    useState("");

  useEffect(() => {
    document.title =
      "Categorías del menú | Restaurante Pro";
  }, []);

  useEffect(() => {
    const timeoutId =
      window.setTimeout(() => {
        setSearch(searchInput.trim());
      }, 350);

    return () => {
      window.clearTimeout(timeoutId);
    };
  }, [searchInput]);

  const queryParams = useMemo(() => {
    return {
      search:
        search || undefined,

      is_active:
        statusFilter === "ALL"
          ? undefined
          : statusFilter === "ACTIVE",

      per_page: 100,
    };
  }, [
    search,
    statusFilter,
  ]);

  const categoriesQuery = useQuery({
    queryKey: [
      "menu-categories",
      queryParams,
    ],

    queryFn: () =>
      getMenuCategories(queryParams),

    placeholderData: keepPreviousData,
  });

  const categories =
    categoriesQuery.data?.data ?? [];

  const activeCategories =
    categories.filter(
      (category) => category.is_active,
    ).length;

  const inactiveCategories =
    categories.filter(
      (category) => !category.is_active,
    ).length;

  const saveMutation = useMutation({
    mutationFn: async ({
      id,
      payload,
    }: {
      id: number | null;
      payload: MenuCategoryPayload;
    }) => {
      if (id !== null) {
        return updateMenuCategory(
          id,
          payload,
        );
      }

      return createMenuCategory(
        payload,
      );
    },

    onSuccess: async (response) => {
      setNotice(response.message);

      setModalOpen(false);
      setEditingCategory(null);
      setForm(emptyForm);
      setFormError("");

      await queryClient.invalidateQueries({
        queryKey: ["menu-categories"],
      });
    },

    onError: (error) => {
      setFormError(
        requestErrorMessage(error),
      );
    },
  });

  const deleteMutation = useMutation({
    mutationFn: deleteMenuCategory,

    onSuccess: async (response) => {
      setNotice(response.message);
      setDeleteTarget(null);

      await queryClient.invalidateQueries({
        queryKey: ["menu-categories"],
      });
    },
  });

  function updateForm<
    K extends keyof CategoryFormState,
  >(
    key: K,
    value: CategoryFormState[K],
  ): void {
    setForm((current) => ({
      ...current,
      [key]: value,
    }));

    setFormError("");
  }

  function openCreate(): void {
    const nextOrder =
      categories.length > 0
        ? Math.max(
            ...categories.map(
              (category) =>
                category.sort_order,
            ),
          ) + 1
        : 1;

    setEditingCategory(null);

    setForm({
      ...emptyForm,
      sort_order: String(nextOrder),
    });

    setFormError("");
    setNotice("");
    setModalOpen(true);
  }

  function openEdit(
    category: MenuCategory,
  ): void {
    setEditingCategory(category);
    setForm(categoryToForm(category));
    setFormError("");
    setNotice("");
    setModalOpen(true);
  }

  function closeModal(): void {
    setModalOpen(false);
    setEditingCategory(null);
    setForm(emptyForm);
    setFormError("");
  }

  function handleSubmit(
    event: FormEvent<HTMLFormElement>,
  ): void {
    event.preventDefault();

    const code = form.code
      .trim()
      .toUpperCase();

    const name = form.name.trim();

    if (!code) {
      setFormError(
        "Ingresa el código de la categoría.",
      );

      return;
    }

    if (
      !/^[A-Z0-9_-]+$/.test(code)
    ) {
      setFormError(
        "El código solo puede contener letras, números, guiones y guiones bajos.",
      );

      return;
    }

    if (!name) {
      setFormError(
        "Ingresa el nombre de la categoría.",
      );

      return;
    }

    const color =
      normalizeHexColor(form.color);

    const sortOrder = Number(
      form.sort_order,
    );

    if (
      !Number.isInteger(sortOrder) ||
      sortOrder < 0 ||
      sortOrder > 9999
    ) {
      setFormError(
        "El orden visual debe estar entre 0 y 9999.",
      );

      return;
    }

    saveMutation.mutate({
      id:
        editingCategory?.id ?? null,

      payload: {
        code,
        name,

        description:
          nullableText(
            form.description,
          ),

        color,
        sort_order: sortOrder,

        is_active:
          form.is_active,
      },
    });
  }

  return (
    <section className="menu-categories-page">
      <header className="menu-categories-header">
        <div>
          <span className="menu-categories-header__eyebrow">
            Organización de la carta
          </span>

          <h1>
            Categorías del menú
          </h1>

          <p>
            Organiza los productos de la carta
            en grupos como entradas, platos,
            bebidas, cafetería y postres.
          </p>
        </div>

        {canManage && (
          <button
            type="button"
            className="primary-action"
            onClick={openCreate}
          >
            <Plus size={18} />
            Nueva categoría
          </button>
        )}
      </header>

      {notice && (
        <div className="menu-category-notice menu-category-notice--success">
          <Check size={18} />

          <span>{notice}</span>

          <button
            type="button"
            onClick={() =>
              setNotice("")
            }
            aria-label="Cerrar mensaje"
          >
            <X size={17} />
          </button>
        </div>
      )}

      {deleteMutation.isError && (
        <div className="menu-category-notice menu-category-notice--error">
          <CircleAlert size={18} />

          <span>
            {requestErrorMessage(
              deleteMutation.error,
            )}
          </span>

          <button
            type="button"
            onClick={() =>
              deleteMutation.reset()
            }
            aria-label="Cerrar mensaje"
          >
            <X size={17} />
          </button>
        </div>
      )}

      <section className="menu-categories-summary">
        <article>
          <Tags size={22} />

          <div>
            <span>
              Categorías encontradas
            </span>

            <strong>
              {categories.length}
            </strong>
          </div>
        </article>

        <article>
          <Check size={22} />

          <div>
            <span>
              Categorías activas
            </span>

            <strong>
              {activeCategories}
            </strong>
          </div>
        </article>

        <article>
          <Layers3 size={22} />

          <div>
            <span>
              Categorías inactivas
            </span>

            <strong>
              {inactiveCategories}
            </strong>
          </div>
        </article>
      </section>

      <section className="menu-categories-toolbar">
        <div className="menu-categories-search">
          <Search size={18} />

          <input
            type="search"
            value={searchInput}
            onChange={(event) =>
              setSearchInput(
                event.target.value,
              )
            }
            placeholder="Buscar por código, nombre o descripción"
          />

          {searchInput && (
            <button
              type="button"
              onClick={() =>
                setSearchInput("")
              }
              aria-label="Limpiar búsqueda"
            >
              <X size={16} />
            </button>
          )}
        </div>

        <div className="menu-categories-filters">
          <button
            type="button"
            className={
              statusFilter === "ALL"
                ? "active"
                : ""
            }
            onClick={() =>
              setStatusFilter("ALL")
            }
          >
            Todas
          </button>

          <button
            type="button"
            className={
              statusFilter === "ACTIVE"
                ? "active"
                : ""
            }
            onClick={() =>
              setStatusFilter("ACTIVE")
            }
          >
            Activas
          </button>

          <button
            type="button"
            className={
              statusFilter === "INACTIVE"
                ? "active"
                : ""
            }
            onClick={() =>
              setStatusFilter("INACTIVE")
            }
          >
            Inactivas
          </button>
        </div>

        <button
          type="button"
          className="menu-categories-refresh"
          onClick={() =>
            void categoriesQuery.refetch()
          }
          disabled={
            categoriesQuery.isFetching
          }
          aria-label="Actualizar categorías"
        >
          <RefreshCw
            size={18}
            className={
              categoriesQuery.isFetching
                ? "is-spinning"
                : ""
            }
          />
        </button>
      </section>

      {categoriesQuery.isLoading && (
        <div className="menu-categories-state">
          <LoaderCircle
            size={30}
            className="is-spinning"
          />

          <strong>
            Cargando categorías...
          </strong>
        </div>
      )}

      {categoriesQuery.isError && (
        <div className="menu-categories-state">
          <CircleAlert size={42} />

          <strong>
            No se pudieron cargar las categorías
          </strong>

          <p>
            {requestErrorMessage(
              categoriesQuery.error,
            )}
          </p>

          <button
            type="button"
            onClick={() =>
              void categoriesQuery.refetch()
            }
          >
            Volver a intentar
          </button>
        </div>
      )}

      {!categoriesQuery.isLoading &&
        !categoriesQuery.isError &&
        categories.length === 0 && (
          <div className="menu-categories-state">
            <Tags size={44} />

            <strong>
              No encontramos categorías
            </strong>

            <p>
              Registra las categorías que
              organizarán los productos de tu
              carta.
            </p>

            {canManage && (
              <button
                type="button"
                onClick={openCreate}
              >
                Crear categoría
              </button>
            )}
          </div>
        )}

      {!categoriesQuery.isLoading &&
        !categoriesQuery.isError &&
        categories.length > 0 && (
          <div className="menu-categories-grid">
            {categories.map(
              (category) => {
                const categoryStyle = {
                  "--category-color":
                    category.color,
                } as CSSProperties;

                return (
                  <article
                    key={category.id}
                    className={
                      category.is_active
                        ? "menu-category-card"
                        : "menu-category-card menu-category-card--inactive"
                    }
                    style={categoryStyle}
                  >
                    <div className="menu-category-card__accent" />

                    <header className="menu-category-card__header">
                      <div className="menu-category-card__icon">
                        <Tags size={23} />
                      </div>

                      <span
                        className={
                          category.is_active
                            ? "menu-category-status menu-category-status--active"
                            : "menu-category-status"
                        }
                      >
                        {category.is_active
                          ? "Activa"
                          : "Inactiva"}
                      </span>
                    </header>

                    <div className="menu-category-card__body">
                      <span className="menu-category-card__code">
                        {category.code}
                      </span>

                      <h2>
                        {category.name}
                      </h2>

                      <p>
                        {category.description ??
                          "Sin descripción registrada."}
                      </p>

                      <div className="menu-category-card__details">
                        <div>
                          <Palette size={16} />

                          <span>
                            Color
                          </span>

                          <strong>
                            {category.color}
                          </strong>
                        </div>

                        <div>
                          <Layers3 size={16} />

                          <span>
                            Orden visual
                          </span>

                          <strong>
                            {category.sort_order}
                          </strong>
                        </div>
                      </div>
                    </div>

                    {canManage && (
                      <footer className="menu-category-card__actions">
                        <button
                          type="button"
                          onClick={() =>
                            openEdit(category)
                          }
                        >
                          <Edit3 size={16} />
                          Editar
                        </button>

                        <button
                          type="button"
                          className="menu-category-card__delete"
                          onClick={() =>
                            setDeleteTarget(
                              category,
                            )
                          }
                          aria-label={`Eliminar ${category.name}`}
                        >
                          <Trash2 size={16} />
                        </button>
                      </footer>
                    )}
                  </article>
                );
              },
            )}
          </div>
        )}

      {modalOpen && (
        <div className="menu-category-modal-backdrop">
          <section
            className="menu-category-modal"
            role="dialog"
            aria-modal="true"
          >
            <header className="menu-category-modal__header">
              <div>
                <span>
                  {editingCategory
                    ? "Editar categoría"
                    : "Nueva categoría"}
                </span>

                <h2>
                  {editingCategory
                    ? editingCategory.name
                    : "Registrar categoría"}
                </h2>

                <p>
                  Define cómo se organizarán los
                  productos dentro de la carta.
                </p>
              </div>

              <button
                type="button"
                onClick={closeModal}
                disabled={
                  saveMutation.isPending
                }
                aria-label="Cerrar formulario"
              >
                <X size={21} />
              </button>
            </header>

            <form
              className="menu-category-form"
              onSubmit={handleSubmit}
            >
              <div className="menu-category-form__grid">
                <label className="menu-category-field">
                  <span>Código *</span>

                  <input
                    type="text"
                    value={form.code}
                    onChange={(event) =>
                      updateForm(
                        "code",
                        event.target.value
                          .toUpperCase()
                          .replace(
                            /[^A-Z0-9_-]/g,
                            "",
                          ),
                      )
                    }
                    placeholder="PLATOS-PRINCIPALES"
                    maxLength={40}
                    disabled={
                      saveMutation.isPending
                    }
                  />
                </label>

                <label className="menu-category-field">
                  <span>
                    Nombre *
                  </span>

                  <input
                    type="text"
                    value={form.name}
                    onChange={(event) =>
                      updateForm(
                        "name",
                        event.target.value,
                      )
                    }
                    placeholder="Platos principales"
                    maxLength={120}
                    disabled={
                      saveMutation.isPending
                    }
                  />
                </label>

                <label className="menu-category-field menu-category-field--full">
                  <span>
                    Descripción
                  </span>

                  <textarea
                    value={
                      form.description
                    }
                    onChange={(event) =>
                      updateForm(
                        "description",
                        event.target.value,
                      )
                    }
                    placeholder="Descripción de los productos que pertenecen a esta categoría"
                    maxLength={255}
                    rows={3}
                    disabled={
                      saveMutation.isPending
                    }
                  />
                </label>

                <label className="menu-category-field">
                  <span>
                    Color de identificación
                  </span>

                  <div className="menu-category-color-field">
                    <input
                      type="color"
                      value={
                        form.color.toLowerCase()
                      }
                      onChange={(event) =>
                        updateForm(
                          "color",
                          event.target.value
                            .toUpperCase(),
                        )
                      }
                      disabled={
                        saveMutation.isPending
                      }
                    />

                    <input
                      type="text"
                      value={form.color}
                      onChange={(event) =>
                        updateForm(
                          "color",
                          event.target.value
                            .toUpperCase(),
                        )
                      }
                      maxLength={7}
                      placeholder="#C81E1E"
                      disabled={
                        saveMutation.isPending
                      }
                    />
                  </div>
                </label>

                <label className="menu-category-field">
                  <span>
                    Orden visual
                  </span>

                  <input
                    type="number"
                    value={
                      form.sort_order
                    }
                    onChange={(event) =>
                      updateForm(
                        "sort_order",
                        event.target.value,
                      )
                    }
                    min={0}
                    max={9999}
                    disabled={
                      saveMutation.isPending
                    }
                  />
                </label>

                <div className="menu-category-field menu-category-field--full">
                  <span>
                    Colores sugeridos
                  </span>

                  <div className="menu-category-color-options">
                    {suggestedColors.map(
                      (color) => (
                        <button
                          key={color}
                          type="button"
                          className={
                            form.color === color
                              ? "active"
                              : ""
                          }
                          style={{
                            backgroundColor:
                              color,
                          }}
                          onClick={() =>
                            updateForm(
                              "color",
                              color,
                            )
                          }
                          disabled={
                            saveMutation.isPending
                          }
                          aria-label={`Seleccionar color ${color}`}
                          title={color}
                        >
                          {form.color ===
                            color && (
                            <Check
                              size={15}
                            />
                          )}
                        </button>
                      ),
                    )}
                  </div>
                </div>
              </div>

              <label className="menu-category-switch">
                <input
                  type="checkbox"
                  checked={
                    form.is_active
                  }
                  onChange={(event) =>
                    updateForm(
                      "is_active",
                      event.target.checked,
                    )
                  }
                  disabled={
                    saveMutation.isPending
                  }
                />

                <div>
                  <strong>
                    Categoría activa
                  </strong>

                  <span>
                    Podrá ser utilizada al crear
                    productos y aparecerá en la
                    carta.
                  </span>
                </div>
              </label>

              {formError && (
                <div className="menu-category-form__error">
                  <CircleAlert size={18} />
                  <span>{formError}</span>
                </div>
              )}

              <footer className="menu-category-form__actions">
                <button
                  type="button"
                  className="secondary-action"
                  onClick={closeModal}
                  disabled={
                    saveMutation.isPending
                  }
                >
                  Cancelar
                </button>

                <button
                  type="submit"
                  className="primary-action"
                  disabled={
                    saveMutation.isPending
                  }
                >
                  {saveMutation.isPending ? (
                    <>
                      <LoaderCircle
                        size={18}
                        className="is-spinning"
                      />

                      Guardando...
                    </>
                  ) : (
                    <>
                      <Check size={18} />
                      Guardar categoría
                    </>
                  )}
                </button>
              </footer>
            </form>
          </section>
        </div>
      )}

      {deleteTarget && (
        <div className="menu-category-modal-backdrop">
          <section className="menu-category-delete-dialog">
            <div className="menu-category-delete-dialog__icon">
              <Trash2 size={25} />
            </div>

            <h2>
              Eliminar categoría
            </h2>

            <p>
              Se eliminará la categoría{" "}
              <strong>
                {deleteTarget.name}
              </strong>
              . La eliminación será lógica y el
              registro quedará conservado
              internamente.
            </p>

            <div className="menu-category-delete-dialog__actions">
              <button
                type="button"
                className="secondary-action"
                onClick={() =>
                  setDeleteTarget(null)
                }
                disabled={
                  deleteMutation.isPending
                }
              >
                Cancelar
              </button>

              <button
                type="button"
                className="danger-action"
                onClick={() =>
                  deleteMutation.mutate(
                    deleteTarget.id,
                  )
                }
                disabled={
                  deleteMutation.isPending
                }
              >
                {deleteMutation.isPending ? (
                  <>
                    <LoaderCircle
                      size={18}
                      className="is-spinning"
                    />
                    Eliminando...
                  </>
                ) : (
                  <>
                    <Trash2 size={18} />
                    Eliminar
                  </>
                )}
              </button>
            </div>
          </section>
        </div>
      )}
    </section>
  );
}

export default MenuCategoriesPage;