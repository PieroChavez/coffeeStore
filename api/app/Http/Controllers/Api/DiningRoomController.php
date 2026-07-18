<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\DiningRoom\StoreDiningRoomRequest;
use App\Http\Requests\Api\DiningRoom\UpdateDiningRoomRequest;
use App\Http\Resources\DiningRoomResource;
use App\Models\DiningRoom;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DiningRoomController extends Controller
{
    public function index(
        Request $request,
    ): AnonymousResourceCollection {
        $filters = $request->validate([
            'branch_id' => [
                'nullable',
                'integer',
                'exists:branches,id',
            ],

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

        $query = DiningRoom::query()
            ->with([
                'branch:id,code,name',
            ])
            ->withCount('restaurantTables');

        if (!empty($filters['branch_id'])) {
            $query->where(
                'branch_id',
                $filters['branch_id'],
            );
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(
                function ($roomQuery) use ($search): void {
                    $roomQuery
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

        $rooms = $query
            ->orderBy('branch_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(
                (int) ($filters['per_page'] ?? 20),
            )
            ->withQueryString();

        return DiningRoomResource::collection($rooms)
            ->additional([
                'success' => true,
                'message' => 'Salones obtenidos correctamente.',
            ]);
    }

    public function store(
        StoreDiningRoomRequest $request,
    ): JsonResponse {
        $room = DiningRoom::query()->create(
            $request->validated(),
        );

        $room->load('branch:id,code,name');
        $room->loadCount('restaurantTables');

        return response()->json([
            'success' => true,
            'message' => 'Salón creado correctamente.',
            'data' => new DiningRoomResource($room),
        ], 201);
    }

    public function show(
        DiningRoom $diningRoom,
    ): JsonResponse {
        $diningRoom->load([
            'branch:id,code,name',

            'restaurantTables' => fn ($query) => $query
                ->orderBy('sort_order')
                ->orderBy('name'),
        ]);

        $diningRoom->loadCount('restaurantTables');

        return response()->json([
            'success' => true,
            'message' => 'Salón obtenido correctamente.',
            'data' => new DiningRoomResource($diningRoom),
        ]);
    }

    public function update(
        UpdateDiningRoomRequest $request,
        DiningRoom $diningRoom,
    ): JsonResponse {
        $diningRoom->update(
            $request->validated(),
        );

        $diningRoom->refresh();
        $diningRoom->load('branch:id,code,name');
        $diningRoom->loadCount('restaurantTables');

        return response()->json([
            'success' => true,
            'message' => 'Salón actualizado correctamente.',
            'data' => new DiningRoomResource($diningRoom),
        ]);
    }

    public function destroy(
        DiningRoom $diningRoom,
    ): JsonResponse {
        if ($diningRoom->restaurantTables()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes eliminar un salón que todavía tiene mesas registradas.',
            ], 422);
        }

        $diningRoom->delete();

        return response()->json([
            'success' => true,
            'message' => 'Salón eliminado correctamente.',
        ]);
    }
}