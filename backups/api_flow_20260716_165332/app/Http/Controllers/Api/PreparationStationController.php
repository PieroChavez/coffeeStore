<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\PreparationStation\StorePreparationStationRequest;
use App\Http\Requests\Api\PreparationStation\UpdatePreparationStationRequest;
use App\Http\Resources\PreparationStationResource;
use App\Models\PreparationStation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PreparationStationController extends Controller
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

            'station_type' => [
                'nullable',
                'string',
                'max:30',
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

            'kds_enabled' => [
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

        $query = PreparationStation::query()
            ->with('branch:id,code,name');

        if (!empty($filters['branch_id'])) {
            $query->where(
                'branch_id',
                $filters['branch_id'],
            );
        }

        if (!empty($filters['station_type'])) {
            $query->where(
                'station_type',
                strtoupper(
                    trim($filters['station_type']),
                ),
            );
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(
                function ($stationQuery) use ($search): void {
                    $stationQuery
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

        if (array_key_exists('kds_enabled', $filters)) {
            $query->where(
                'kds_enabled',
                (bool) $filters['kds_enabled'],
            );
        }

        $stations = $query
            ->orderBy('branch_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(
                (int) ($filters['per_page'] ?? 30),
            )
            ->withQueryString();

        return PreparationStationResource::collection(
            $stations,
        )->additional([
            'success' => true,
            'message' => 'Estaciones obtenidas correctamente.',
        ]);
    }

    public function store(
        StorePreparationStationRequest $request,
    ): JsonResponse {
        $station = PreparationStation::query()->create(
            $request->validated(),
        );

        $station->load('branch:id,code,name');

        return response()->json([
            'success' => true,
            'message' => 'Estación creada correctamente.',
            'data' => new PreparationStationResource(
                $station,
            ),
        ], 201);
    }

    public function show(
        PreparationStation $preparationStation,
    ): JsonResponse {
        $preparationStation->load(
            'branch:id,code,name',
        );

        return response()->json([
            'success' => true,
            'message' => 'Estación obtenida correctamente.',
            'data' => new PreparationStationResource(
                $preparationStation,
            ),
        ]);
    }

    public function update(
        UpdatePreparationStationRequest $request,
        PreparationStation $preparationStation,
    ): JsonResponse {
        $preparationStation->update(
            $request->validated(),
        );

        $preparationStation->refresh();

        $preparationStation->load(
            'branch:id,code,name',
        );

        return response()->json([
            'success' => true,
            'message' => 'Estación actualizada correctamente.',
            'data' => new PreparationStationResource(
                $preparationStation,
            ),
        ]);
    }

    public function destroy(
        PreparationStation $preparationStation,
    ): JsonResponse {
        /*
         * Cuando creemos productos, validaremos aquí
         * que la estación no tenga productos asignados.
         */

        $preparationStation->delete();

        return response()->json([
            'success' => true,
            'message' => 'Estación eliminada correctamente.',
        ]);
    }
}