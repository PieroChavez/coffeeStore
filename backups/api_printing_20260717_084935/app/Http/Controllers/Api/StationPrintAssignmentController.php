<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Printing\StoreStationPrintAssignmentRequest;
use App\Http\Resources\StationPrintAssignmentResource;
use App\Models\StationPrintAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class StationPrintAssignmentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'print_terminal_id' => [
                'nullable',
                'integer',
                'exists:print_terminals,id',
            ],
            'is_active' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = StationPrintAssignment::query()->with([
            'station:id,branch_id,code,name,station_type,prints_commands',
            'terminal:id,branch_id,code,name,terminal_type,printer_name,paper_width_mm,is_active',
        ]);

        if (!empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if (!empty($filters['print_terminal_id'])) {
            $query->where('print_terminal_id', $filters['print_terminal_id']);
        }

        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        $assignments = $query
            ->orderBy('branch_id')
            ->orderBy('preparation_station_id')
            ->paginate((int) ($filters['per_page'] ?? 50))
            ->withQueryString();

        return StationPrintAssignmentResource::collection($assignments)
            ->additional([
                'success' => true,
                'message' => 'Asignaciones de impresión obtenidas correctamente.',
            ]);
    }

    public function store(
        StoreStationPrintAssignmentRequest $request,
    ): JsonResponse {
        $validated = $request->validated();

        $assignment = DB::transaction(function () use (
            $validated,
        ): StationPrintAssignment {
            $assignment = StationPrintAssignment::withTrashed()
                ->where(
                    'preparation_station_id',
                    $validated['preparation_station_id'],
                )
                ->lockForUpdate()
                ->first();

            if ($assignment) {
                if ($assignment->trashed()) {
                    $assignment->restore();
                }

                $assignment->update($validated);

                return $assignment->refresh();
            }

            return StationPrintAssignment::query()->create($validated);
        }, 3);

        $assignment->load([
            'station:id,branch_id,code,name,station_type,prints_commands',
            'terminal:id,branch_id,code,name,terminal_type,printer_name,paper_width_mm,is_active',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Asignación guardada correctamente.',
            'data' => new StationPrintAssignmentResource($assignment),
        ], 201);
    }

    public function show(
        StationPrintAssignment $stationPrintAssignment,
    ): JsonResponse {
        $stationPrintAssignment->load([
            'station:id,branch_id,code,name,station_type,prints_commands',
            'terminal:id,branch_id,code,name,terminal_type,printer_name,paper_width_mm,is_active',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Asignación obtenida correctamente.',
            'data' => new StationPrintAssignmentResource(
                $stationPrintAssignment,
            ),
        ]);
    }

    public function update(
        StoreStationPrintAssignmentRequest $request,
        StationPrintAssignment $stationPrintAssignment,
    ): JsonResponse {
        $stationPrintAssignment->update($request->validated());
        $stationPrintAssignment->load([
            'station:id,branch_id,code,name,station_type,prints_commands',
            'terminal:id,branch_id,code,name,terminal_type,printer_name,paper_width_mm,is_active',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Asignación actualizada correctamente.',
            'data' => new StationPrintAssignmentResource(
                $stationPrintAssignment,
            ),
        ]);
    }

    public function destroy(
        StationPrintAssignment $stationPrintAssignment,
    ): JsonResponse {
        $stationPrintAssignment->update([
            'is_active' => false,
            'auto_print' => false,
        ]);
        $stationPrintAssignment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Asignación eliminada correctamente.',
        ]);
    }
}
