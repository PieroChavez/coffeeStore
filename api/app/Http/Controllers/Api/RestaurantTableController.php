<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\RestaurantTable\StoreRestaurantTableRequest;
use App\Http\Requests\Api\RestaurantTable\UpdateRestaurantTableRequest;
use App\Http\Resources\RestaurantTableResource;
use App\Models\RestaurantTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RestaurantTableController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'dining_room_id' => ['nullable', 'integer', 'exists:dining_rooms,id'],
            'search' => ['nullable', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $query = RestaurantTable::query()->with([
            'diningRoom.branch:id,code,name',
            'activeSession.account',
            'activeSession.waiter:id,name,username',
        ]);

        if (!empty($filters['branch_id'])) {
            $query->whereHas(
                'diningRoom',
                fn ($roomQuery) => $roomQuery->where(
                    'branch_id',
                    $filters['branch_id'],
                ),
            );
        }

        if (!empty($filters['dining_room_id'])) {
            $query->where('dining_room_id', $filters['dining_room_id']);
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($tableQuery) use ($search): void {
                $tableQuery
                    ->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        $tables = $query
            ->orderBy('dining_room_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate((int) ($filters['per_page'] ?? 50))
            ->withQueryString();

        return RestaurantTableResource::collection($tables)->additional([
            'success' => true,
            'message' => 'Mesas obtenidas correctamente.',
        ]);
    }

    public function store(
        StoreRestaurantTableRequest $request,
    ): JsonResponse {
        $table = RestaurantTable::query()->create(
            $request->validated(),
        );

        $table->load('diningRoom.branch:id,code,name');

        return response()->json([
            'success' => true,
            'message' => 'Mesa creada correctamente.',
            'data' => new RestaurantTableResource($table),
        ], 201);
    }

    public function show(
        RestaurantTable $restaurantTable,
    ): JsonResponse {
        $restaurantTable->load([
            'diningRoom.branch:id,code,name',
            'activeSession.account',
            'activeSession.waiter:id,name,username',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Mesa obtenida correctamente.',
            'data' => new RestaurantTableResource($restaurantTable),
        ]);
    }

    public function update(
        UpdateRestaurantTableRequest $request,
        RestaurantTable $restaurantTable,
    ): JsonResponse {
        if (
            array_key_exists('is_active', $request->validated()) &&
            !$request->boolean('is_active') &&
            $restaurantTable->activeSession()->exists()
        ) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes desactivar una mesa que tiene una atención abierta.',
            ], 422);
        }

        $restaurantTable->update($request->validated());
        $restaurantTable->refresh();
        $restaurantTable->load('diningRoom.branch:id,code,name');

        return response()->json([
            'success' => true,
            'message' => 'Mesa actualizada correctamente.',
            'data' => new RestaurantTableResource($restaurantTable),
        ]);
    }

    public function destroy(
        RestaurantTable $restaurantTable,
    ): JsonResponse {
        if ($restaurantTable->activeSession()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes eliminar una mesa que tiene una atención abierta.',
            ], 422);
        }

        if ($restaurantTable->tableSessions()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes eliminar una mesa que tiene historial de atenciones; desactívala.',
            ], 422);
        }

        $restaurantTable->delete();

        return response()->json([
            'success' => true,
            'message' => 'Mesa eliminada correctamente.',
        ]);
    }
}
