<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PreparationTicketResource;
use App\Models\PreparationTicket;
use App\Services\PreparationWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DispatchTicketController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'status' => ['nullable', 'string', 'max:30'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = PreparationTicket::query()
            ->whereIn('status', [
                PreparationTicket::STATUS_READY,
                PreparationTicket::STATUS_DISPATCHED,
            ])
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

        if (!empty($filters['status'])) {
            $query->where('status', strtoupper($filters['status']));
        }

        $tickets = $query
            ->orderBy('ready_at')
            ->paginate((int) ($filters['per_page'] ?? 50))
            ->withQueryString();

        return PreparationTicketResource::collection($tickets)->additional([
            'success' => true,
            'message' => 'Tickets de despacho obtenidos correctamente.',
        ]);
    }

    public function dispatch(
        Request $request,
        PreparationTicket $preparationTicket,
        PreparationWorkflowService $service,
    ): JsonResponse {
        $ticket = $service->dispatch(
            $preparationTicket,
            $request->user(),
        );

        return response()->json([
            'success' => true,
            'message' => 'Pedido entregado al mozo.',
            'data' => new PreparationTicketResource($ticket),
        ]);
    }

    public function deliver(
        Request $request,
        PreparationTicket $preparationTicket,
        PreparationWorkflowService $service,
    ): JsonResponse {
        $ticket = $service->deliver(
            $preparationTicket,
            $request->user(),
        );

        return response()->json([
            'success' => true,
            'message' => 'Pedido entregado a la mesa.',
            'data' => new PreparationTicketResource($ticket),
        ]);
    }
}
