<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PreparationTicketResource;
use App\Models\PreparationTicket;
use App\Services\PreparationWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class KitchenTicketController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'preparation_station_id' => [
                'nullable',
                'integer',
                'exists:preparation_stations,id',
            ],
            'status' => ['nullable', 'string', 'max:30'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = PreparationTicket::query()
            ->whereIn('status', [
                PreparationTicket::STATUS_RECEIVED,
                PreparationTicket::STATUS_ACCEPTED,
                PreparationTicket::STATUS_PREPARING,
                PreparationTicket::STATUS_READY,
            ])
            ->whereHas(
                'station',
                fn ($stationQuery) => $stationQuery
                    ->where('kds_enabled', true)
                    ->where('is_active', true),
            )
            ->with([
                'station:id,branch_id,code,name,station_type,target_minutes',
                'tableSession.restaurantTable:id,dining_room_id,code,name',
                'tableSession.diningRoom:id,branch_id,code,name',
                'tableSession.waiter:id,name,username',
                'orderCommand.creator:id,name,username',
                'items',
            ]);

        if (!empty($filters['branch_id'])) {
            $query->whereHas(
                'station',
                fn ($stationQuery) => $stationQuery->where(
                    'branch_id',
                    $filters['branch_id'],
                ),
            );
        }

        if (!empty($filters['preparation_station_id'])) {
            $query->where(
                'preparation_station_id',
                $filters['preparation_station_id'],
            );
        }

        if (!empty($filters['status'])) {
            $query->where('status', strtoupper($filters['status']));
        }

        $tickets = $query
            ->orderBy('received_at')
            ->paginate((int) ($filters['per_page'] ?? 50))
            ->withQueryString();

        return PreparationTicketResource::collection($tickets)->additional([
            'success' => true,
            'message' => 'Tickets de cocina obtenidos correctamente.',
        ]);
    }

    public function accept(
        Request $request,
        PreparationTicket $preparationTicket,
        PreparationWorkflowService $service,
    ): JsonResponse {
        return $this->transitionResponse(
            'Ticket aceptado correctamente.',
            $service->accept($preparationTicket, $request->user()),
        );
    }

    public function start(
        Request $request,
        PreparationTicket $preparationTicket,
        PreparationWorkflowService $service,
    ): JsonResponse {
        return $this->transitionResponse(
            'Preparación iniciada correctamente.',
            $service->start($preparationTicket, $request->user()),
        );
    }

    public function ready(
        Request $request,
        PreparationTicket $preparationTicket,
        PreparationWorkflowService $service,
    ): JsonResponse {
        return $this->transitionResponse(
            'Ticket marcado como listo.',
            $service->ready($preparationTicket, $request->user()),
        );
    }

    private function transitionResponse(
        string $message,
        PreparationTicket $ticket,
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => new PreparationTicketResource($ticket),
        ]);
    }
}
