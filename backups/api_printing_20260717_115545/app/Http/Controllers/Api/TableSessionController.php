<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Operations\OpenTableSessionRequest;
use App\Http\Resources\TableSessionResource;
use App\Models\TableSession;
use App\Services\TableSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TableSessionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'status' => ['nullable', 'string', 'max:30'],
            'waiter_id' => ['nullable', 'integer', 'exists:users,id'],
            'active_only' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = TableSession::query()->with([
            'branch:id,code,name',
            'diningRoom:id,branch_id,code,name',
            'restaurantTable:id,dining_room_id,code,name,capacity',
            'waiter:id,name,username',
            'account.customer',
        ]);

        if (!empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', strtoupper($filters['status']));
        }

        if (!empty($filters['waiter_id'])) {
            $query->where('waiter_id', $filters['waiter_id']);
        }

        if (!empty($filters['active_only'])) {
            $query->where('active_marker', 1);
        }

        $sessions = $query
            ->latest('opened_at')
            ->paginate((int) ($filters['per_page'] ?? 30))
            ->withQueryString();

        return TableSessionResource::collection($sessions)->additional([
            'success' => true,
            'message' => 'Atenciones obtenidas correctamente.',
        ]);
    }

    public function store(
        OpenTableSessionRequest $request,
        TableSessionService $service,
    ): JsonResponse {
        $session = $service->open(
            $request->validated(),
            $request->user(),
        );

        return response()->json([
            'success' => true,
            'message' => 'Mesa abierta correctamente.',
            'data' => new TableSessionResource($session),
        ], 201);
    }

    public function show(TableSession $tableSession): JsonResponse
    {
        $tableSession->load([
            'branch:id,code,name',
            'diningRoom:id,branch_id,code,name',
            'restaurantTable:id,dining_room_id,code,name,capacity',
            'waiter:id,name,username',
            'account.customer',
            'account.payments.method',
            'commands' => fn ($query) => $query->orderBy('command_number'),
            'commands.creator:id,name,username',
            'commands.items',
            'commands.preparationTickets.station:id,branch_id,code,name,station_type,target_minutes',
            'commands.preparationTickets.items',
            'saleDocument.items',
            'saleDocument.branch',
            'saleDocument.customer',
            'saleDocument.issuer',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Atención obtenida correctamente.',
            'data' => new TableSessionResource($tableSession),
        ]);
    }

    public function requestBill(
        TableSession $tableSession,
        TableSessionService $service,
    ): JsonResponse {
        $session = $service->requestBill($tableSession);

        return response()->json([
            'success' => true,
            'message' => 'Cuenta solicitada correctamente.',
            'data' => new TableSessionResource($session),
        ]);
    }
}
