<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\MenuCategory\StoreMenuCategoryRequest;
use App\Http\Requests\Api\MenuCategory\UpdateMenuCategoryRequest;
use App\Http\Resources\MenuCategoryResource;
use App\Models\MenuCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MenuCategoryController extends Controller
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

            'is_active' => [
                'nullable',
                'boolean',
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $query = MenuCategory::query();

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(
                function ($categoryQuery) use ($search): void {
                    $categoryQuery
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

        if (array_key_exists('is_active', $filters)) {
            $query->where(
                'is_active',
                (bool) $filters['is_active'],
            );
        }

        $categories = $query
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(
                (int) ($filters['per_page'] ?? 30),
            )
            ->withQueryString();

        return MenuCategoryResource::collection(
            $categories,
        )->additional([
            'success' => true,
            'message' => 'Categorías obtenidas correctamente.',
        ]);
    }

    public function store(
        StoreMenuCategoryRequest $request,
    ): JsonResponse {
        $category = MenuCategory::query()->create(
            $request->validated(),
        );

        return response()->json([
            'success' => true,
            'message' => 'Categoría creada correctamente.',
            'data' => new MenuCategoryResource(
                $category,
            ),
        ], 201);
    }

    public function show(
        MenuCategory $menuCategory,
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => 'Categoría obtenida correctamente.',
            'data' => new MenuCategoryResource(
                $menuCategory,
            ),
        ]);
    }

    public function update(
        UpdateMenuCategoryRequest $request,
        MenuCategory $menuCategory,
    ): JsonResponse {
        $menuCategory->update(
            $request->validated(),
        );

        return response()->json([
            'success' => true,
            'message' => 'Categoría actualizada correctamente.',
            'data' => new MenuCategoryResource(
                $menuCategory->refresh(),
            ),
        ]);
    }

    public function destroy(
        MenuCategory $menuCategory,
    ): JsonResponse {
        /*
         * Cuando agreguemos productos, aquí impediremos eliminar
         * categorías que todavía tengan productos asociados.
         */

        $menuCategory->delete();

        return response()->json([
            'success' => true,
            'message' => 'Categoría eliminada correctamente.',
        ]);
    }
}