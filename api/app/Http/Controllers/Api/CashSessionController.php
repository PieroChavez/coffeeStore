<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Cash\CloseCashSessionRequest;
use App\Http\Requests\Api\Cash\OpenCashSessionRequest;
use App\Http\Resources\CashSessionResource;
use App\Models\CashSession;
use App\Services\CashSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CashSessionController extends Controller
{
    public function open(
        OpenCashSessionRequest $request,
        CashSessionService $service,
    ): JsonResponse {
        $session = $service->open(
            $request->validated(),
            $request->user(),
        );

        return response()->json([
            'success' => true,
            'message' => 'Caja abierta correctamente.',
            'data' => new CashSessionResource($session),
        ], 201);
    }

    public function current(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'cash_register_id' => [
                'nullable',
                'integer',
                'exists:cash_registers,id',
            ],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);

        $query = CashSession::query()
            ->where('status', CashSession::STATUS_OPEN)
            ->where('active_marker', 1)
            ->with([
                'cashRegister.branch:id,code,name',
                'openedBy:id,name,username',
            ]);

        if (!empty($filters['cash_register_id'])) {
            $query->where('cash_register_id', $filters['cash_register_id']);
        }

        if (!empty($filters['branch_id'])) {
            $query->whereHas(
                'cashRegister',
                fn ($registerQuery) => $registerQuery->where(
                    'branch_id',
                    $filters['branch_id'],
                ),
            );
        }

        $session = $query->latest('opened_at')->first();

        return response()->json([
            'success' => true,
            'message' => $session
                ? 'Sesión de caja abierta obtenida correctamente.'
                : 'No existe una sesión de caja abierta.',
            'data' => $session ? new CashSessionResource($session) : null,
        ]);
    }

    public function close(
        CloseCashSessionRequest $request,
        CashSession $cashSession,
        CashSessionService $service,
    ): JsonResponse {
        $session = $service->close(
            $cashSession,
            (float) $request->validated('counted_amount'),
            $request->user(),
        );

        return response()->json([
            'success' => true,
            'message' => 'Caja cerrada correctamente.',
            'data' => new CashSessionResource($session),
        ]);
    }
}
