<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DiningRoom;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OperationalTableController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
        ]);

        $rooms = DiningRoom::query()
            ->where('branch_id', $data['branch_id'])
            ->where('is_active', true)
            ->with([
                'restaurantTables' => fn ($query) => $query
                    ->where('is_active', true)
                    ->with([
                        'activeSession:id,public_id,branch_id,dining_room_id,restaurant_table_id,waiter_id,guest_count,status,opened_at,bill_requested_at',
                        'activeSession.waiter:id,name,username',
                        'activeSession.account:id,table_session_id,status,total,balance',
                    ])
                    ->orderBy('sort_order')
                    ->orderBy('name'),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $payload = $rooms->map(function (DiningRoom $room): array {
            return [
                'id' => $room->id,
                'code' => $room->code,
                'name' => $room->name,
                'floor' => $room->floor,
                'tables' => $room->restaurantTables->map(function ($table): array {
                    $session = $table->activeSession;

                    $visualStatus = match ($session?->status) {
                        'BILL_REQUESTED' => 'PAYMENT_PENDING',
                        'OPEN' => 'OCCUPIED',
                        default => 'AVAILABLE',
                    };

                    return [
                        'id' => $table->id,
                        'code' => $table->code,
                        'name' => $table->name,
                        'capacity' => $table->capacity,
                        'shape' => $table->shape,
                        'status' => $visualStatus,
                        'active_session' => $session
                            ? [
                                'id' => $session->id,
                                'public_id' => $session->public_id,
                                'status' => $session->status,
                                'guest_count' => $session->guest_count,
                                'opened_at' => $session->opened_at?->toIso8601String(),
                                'bill_requested_at' => $session->bill_requested_at?->toIso8601String(),
                                'waiter' => $session->waiter
                                    ? [
                                        'id' => $session->waiter->id,
                                        'name' => $session->waiter->name,
                                        'username' => $session->waiter->username,
                                    ]
                                    : null,
                                'account' => $session->account
                                    ? [
                                        'status' => $session->account->status,
                                        'total' => (float) $session->account->total,
                                        'balance' => (float) $session->account->balance,
                                    ]
                                    : null,
                            ]
                            : null,
                    ];
                })->values(),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'message' => 'Mesas operativas obtenidas correctamente.',
            'data' => $payload,
        ]);
    }
}
