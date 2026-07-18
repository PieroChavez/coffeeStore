<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DiningAccountResource;
use App\Models\DiningAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CashAccountController extends Controller
{
    public function pending(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = DiningAccount::query()
            ->where('status', DiningAccount::STATUS_PAYMENT_PENDING)
            ->with([
                'customer',
                'tableSession.branch:id,code,name',
                'tableSession.diningRoom:id,branch_id,code,name',
                'tableSession.restaurantTable:id,dining_room_id,code,name',
                'tableSession.waiter:id,name,username',
            ]);

        if (!empty($filters['branch_id'])) {
            $query->whereHas(
                'tableSession',
                fn ($sessionQuery) => $sessionQuery->where(
                    'branch_id',
                    $filters['branch_id'],
                ),
            );
        }

        $accounts = $query
            ->orderBy('bill_requested_at')
            ->paginate((int) ($filters['per_page'] ?? 30))
            ->withQueryString();

        return DiningAccountResource::collection($accounts)->additional([
            'success' => true,
            'message' => 'Cuentas pendientes obtenidas correctamente.',
        ]);
    }
}
