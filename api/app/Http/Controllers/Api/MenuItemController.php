<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\MenuItems\StoreMenuItemRequest;
use App\Http\Requests\Api\MenuItems\UpdateMenuItemRequest;
use App\Http\Resources\MenuItemResource;
use App\Models\BranchMenuItem;
use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class MenuItemController extends Controller
{
    public function index(
        Request $request,
    ): AnonymousResourceCollection {
        $filters = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:150',
            ],

            'menu_category_id' => [
                'nullable',
                'integer',
                'exists:menu_categories,id',
            ],

            'branch_id' => [
                'nullable',
                'integer',
                'exists:branches,id',
            ],

            'preparation_station_id' => [
                'nullable',
                'integer',
                'exists:preparation_stations,id',
            ],

            'is_active' => [
                'nullable',
                'boolean',
            ],

            'is_available' => [
                'nullable',
                'boolean',
            ],

            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $query = MenuItem::query()
            ->withCount('branchItems')
            ->with([
                'category:id,code,name,color,is_active',

                'branchItems' => function (
                    HasMany $branchQuery,
                ) use ($filters): void {
                    $branchQuery
                        ->with([
                            'branch:id,code,name,is_main,is_active',

                            'preparationStation:id,branch_id,code,name,station_type,is_active',
                        ])
                        ->orderBy('branch_id')
                        ->orderBy('sort_order');

                    if (!empty($filters['branch_id'])) {
                        $branchQuery->where(
                            'branch_id',
                            $filters['branch_id'],
                        );
                    }

                    if (
                        !empty(
                            $filters[
                                'preparation_station_id'
                            ]
                        )
                    ) {
                        $branchQuery->where(
                            'preparation_station_id',
                            $filters[
                                'preparation_station_id'
                            ],
                        );
                    }

                    if (
                        array_key_exists(
                            'is_available',
                            $filters,
                        )
                    ) {
                        $branchQuery->where(
                            'is_available',
                            (bool) $filters[
                                'is_available'
                            ],
                        );
                    }
                },
            ]);

        if (!empty($filters['search'])) {
            $search = trim(
                $filters['search'],
            );

            $query->where(
                function (
                    Builder $productQuery,
                ) use ($search): void {
                    $productQuery
                        ->where(
                            'code',
                            'like',
                            "%{$search}%",
                        )
                        ->orWhere(
                            'name',
                            'like',
                            "%{$search}%",
                        )
                        ->orWhere(
                            'description',
                            'like',
                            "%{$search}%",
                        );
                },
            );
        }

        if (
            !empty(
                $filters[
                    'menu_category_id'
                ]
            )
        ) {
            $query->where(
                'menu_category_id',
                $filters[
                    'menu_category_id'
                ],
            );
        }

        if (
            array_key_exists(
                'is_active',
                $filters,
            )
        ) {
            $query->where(
                'is_active',
                (bool) $filters[
                    'is_active'
                ],
            );
        }

        $hasBranchFilters =
            !empty($filters['branch_id'])
            || !empty(
                $filters[
                    'preparation_station_id'
                ]
            )
            || array_key_exists(
                'is_available',
                $filters,
            );

        if ($hasBranchFilters) {
            $query->whereHas(
                'branchItems',
                function (
                    Builder $branchQuery,
                ) use ($filters): void {
                    if (
                        !empty(
                            $filters[
                                'branch_id'
                            ]
                        )
                    ) {
                        $branchQuery->where(
                            'branch_id',
                            $filters[
                                'branch_id'
                            ],
                        );
                    }

                    if (
                        !empty(
                            $filters[
                                'preparation_station_id'
                            ]
                        )
                    ) {
                        $branchQuery->where(
                            'preparation_station_id',
                            $filters[
                                'preparation_station_id'
                            ],
                        );
                    }

                    if (
                        array_key_exists(
                            'is_available',
                            $filters,
                        )
                    ) {
                        $branchQuery->where(
                            'is_available',
                            (bool) $filters[
                                'is_available'
                            ],
                        );
                    }
                },
            );
        }

        $products = $query
            ->orderBy('menu_category_id')
            ->orderBy('name')
            ->paginate(
                (int) (
                    $filters['per_page']
                    ?? 20
                ),
            )
            ->withQueryString();

        return MenuItemResource::collection(
            $products,
        )->additional([
            'success' => true,

            'message' =>
                'Productos obtenidos correctamente.',
        ]);
    }

    public function store(
        StoreMenuItemRequest $request,
    ): JsonResponse {
        $validated = $request->validated();

        $branchSettings =
            $validated['branch_settings'];

        unset(
            $validated['branch_settings'],
        );

        $menuItem = DB::transaction(
            function () use (
                $validated,
                $branchSettings,
            ): MenuItem {
                $menuItem =
                    MenuItem::query()->create(
                        $validated,
                    );

                foreach (
                    $branchSettings as $setting
                ) {
                    BranchMenuItem::query()->create([
                        'branch_id' =>
                            $setting['branch_id'],

                        'menu_item_id' =>
                            $menuItem->id,

                        'preparation_station_id' =>
                            $setting[
                                'preparation_station_id'
                            ],

                        'sale_price' =>
                            $setting[
                                'sale_price'
                            ],

                        'is_available' =>
                            $setting[
                                'is_available'
                            ],

                        'sort_order' =>
                            $setting[
                                'sort_order'
                            ],

                        'is_active' =>
                            $setting[
                                'is_active'
                            ],
                    ]);
                }

                return $menuItem;
            },
            3,
        );

        $this->loadMenuItemRelations(
            $menuItem,
        );

        return response()->json([
            'success' => true,

            'message' =>
                'Producto creado correctamente.',

            'data' => new MenuItemResource(
                $menuItem,
            ),
        ], 201);
    }

    public function show(
        MenuItem $menuItem,
    ): JsonResponse {
        $this->loadMenuItemRelations(
            $menuItem,
        );

        return response()->json([
            'success' => true,

            'message' =>
                'Producto obtenido correctamente.',

            'data' => new MenuItemResource(
                $menuItem,
            ),
        ]);
    }

    public function update(
        UpdateMenuItemRequest $request,
        MenuItem $menuItem,
    ): JsonResponse {
        $validated = $request->validated();

        $hasBranchSettings =
            array_key_exists(
                'branch_settings',
                $validated,
            );

        $branchSettings =
            $validated['branch_settings']
            ?? [];

        unset(
            $validated['branch_settings'],
        );

        $menuItem = DB::transaction(
            function () use (
                $menuItem,
                $validated,
                $hasBranchSettings,
                $branchSettings,
            ): MenuItem {
                $lockedMenuItem =
                    MenuItem::query()
                        ->lockForUpdate()
                        ->findOrFail(
                            $menuItem->id,
                        );

                if (!empty($validated)) {
                    $lockedMenuItem->update(
                        $validated,
                    );
                }

                if ($hasBranchSettings) {
                    $this->syncBranchSettings(
                        $lockedMenuItem,
                        $branchSettings,
                    );
                }

                return $lockedMenuItem
                    ->refresh();
            },
            3,
        );

        $this->loadMenuItemRelations(
            $menuItem,
        );

        return response()->json([
            'success' => true,

            'message' =>
                'Producto actualizado correctamente.',

            'data' => new MenuItemResource(
                $menuItem,
            ),
        ]);
    }

    public function destroy(
        MenuItem $menuItem,
    ): JsonResponse {
        DB::transaction(
            function () use (
                $menuItem,
            ): void {
                $lockedMenuItem =
                    MenuItem::query()
                        ->lockForUpdate()
                        ->findOrFail(
                            $menuItem->id,
                        );

                /*
                 * Eliminación lógica.
                 * Los pedidos y comprobantes anteriores
                 * conservarán la información histórica.
                 */
                $lockedMenuItem
                    ->branchItems()
                    ->delete();

                $lockedMenuItem->delete();
            },
            3,
        );

        return response()->json([
            'success' => true,

            'message' =>
                'Producto eliminado correctamente.',
        ]);
    }

    /**
     * La lista recibida representa la configuración
     * completa del producto por sucursal.
     *
     * @param array<int, array<string, mixed>> $settings
     */
    private function syncBranchSettings(
        MenuItem $menuItem,
        array $settings,
    ): void {
        $existingSettings =
            BranchMenuItem::withTrashed()
                ->where(
                    'menu_item_id',
                    $menuItem->id,
                )
                ->get()
                ->keyBy('branch_id');

        $receivedBranchIds = [];

        foreach ($settings as $setting) {
            $branchId =
                (int) $setting['branch_id'];

            $receivedBranchIds[] =
                $branchId;

            $attributes = [
                'preparation_station_id' =>
                    $setting[
                        'preparation_station_id'
                    ],

                'sale_price' =>
                    $setting[
                        'sale_price'
                    ],

                'is_available' =>
                    $setting[
                        'is_available'
                    ],

                'sort_order' =>
                    $setting[
                        'sort_order'
                    ],

                'is_active' =>
                    $setting[
                        'is_active'
                    ],
            ];

            $branchItem =
                $existingSettings->get(
                    $branchId,
                );

            if ($branchItem) {
                if ($branchItem->trashed()) {
                    $branchItem->restore();
                }

                $branchItem->update(
                    $attributes,
                );

                continue;
            }

            BranchMenuItem::query()->create([
                'branch_id' => $branchId,

                'menu_item_id' =>
                    $menuItem->id,

                ...$attributes,
            ]);
        }

        BranchMenuItem::query()
            ->where(
                'menu_item_id',
                $menuItem->id,
            )
            ->whereNotIn(
                'branch_id',
                $receivedBranchIds,
            )
            ->delete();
    }

    private function loadMenuItemRelations(
        MenuItem $menuItem,
    ): void {
        $menuItem->load([
            'category:id,code,name,color,is_active',

            'branchItems' => function (
                HasMany $query,
            ): void {
                $query
                    ->with([
                        'branch:id,code,name,is_main,is_active',

                        'preparationStation:id,branch_id,code,name,station_type,is_active',
                    ])
                    ->orderBy('branch_id')
                    ->orderBy('sort_order');
            },
        ]);

        $menuItem->loadCount(
            'branchItems',
        );
    }
}