<?php

namespace App\Services;

use App\Models\DiningAccount;
use App\Models\DiningRoom;
use App\Models\OrderItem;
use App\Models\PrintJob;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TableSessionService
{
    public function __construct(
        private readonly PrintJobService $printJobService,
    ) {
    }

    public function open(array $data, User $user): TableSession
    {
        return DB::transaction(function () use ($data, $user): TableSession {
            $room = DiningRoom::query()
                ->whereKey($data['dining_room_id'])
                ->where('branch_id', $data['branch_id'])
                ->where('is_active', true)
                ->first();

            if (!$room) {
                throw ValidationException::withMessages([
                    'dining_room_id' => 'El salón no pertenece a la sucursal o está inactivo.',
                ]);
            }

            $table = RestaurantTable::query()
                ->lockForUpdate()
                ->whereKey($data['restaurant_table_id'])
                ->where('dining_room_id', $room->id)
                ->where('is_active', true)
                ->first();

            if (!$table) {
                throw ValidationException::withMessages([
                    'restaurant_table_id' => 'La mesa no pertenece al salón o está inactiva.',
                ]);
            }

            $hasActiveSession = TableSession::query()
                ->where('restaurant_table_id', $table->id)
                ->where('active_marker', 1)
                ->exists();

            if ($hasActiveSession) {
                throw ValidationException::withMessages([
                    'restaurant_table_id' => 'La mesa ya tiene una atención abierta.',
                ]);
            }

            $session = TableSession::query()->create([
                'branch_id' => $data['branch_id'],
                'dining_room_id' => $room->id,
                'restaurant_table_id' => $table->id,
                'waiter_id' => $user->id,
                'guest_count' => $data['guest_count'],
                'status' => TableSession::STATUS_OPEN,
                'active_marker' => 1,
                'notes' => $data['notes'] ?? null,
                'opened_at' => now(),
            ]);

            DiningAccount::query()->create([
                'table_session_id' => $session->id,
                'status' => DiningAccount::STATUS_OPEN,
            ]);

            return $session->load([
                'branch:id,code,name',
                'diningRoom:id,branch_id,code,name',
                'restaurantTable:id,dining_room_id,code,name,capacity',
                'waiter:id,name,username',
                'account',
            ]);
        }, 3);
    }

    public function requestBill(TableSession $session): TableSession
    {
        return DB::transaction(function () use ($session): TableSession {
            $lockedSession = TableSession::query()
                ->lockForUpdate()
                ->findOrFail($session->id);

            if ($lockedSession->status !== TableSession::STATUS_OPEN) {
                throw ValidationException::withMessages([
                    'table_session' => 'La atención ya no está disponible para solicitar la cuenta.',
                ]);
            }

            $pendingItems = OrderItem::query()
                ->where('table_session_id', $lockedSession->id)
                ->whereNotIn('status', ['DELIVERED', 'CANCELLED'])
                ->exists();

            if ($pendingItems) {
                throw ValidationException::withMessages([
                    'table_session' => 'Aún existen productos pendientes de preparar, despachar o entregar.',
                ]);
            }

            $account = DiningAccount::query()
                ->lockForUpdate()
                ->where('table_session_id', $lockedSession->id)
                ->firstOrFail();

            if ((float) $account->total <= 0) {
                throw ValidationException::withMessages([
                    'table_session' => 'La cuenta no tiene productos para cobrar.',
                ]);
            }

            $now = now();

            $lockedSession->update([
                'status' => TableSession::STATUS_BILL_REQUESTED,
                'bill_requested_at' => $now,
            ]);

            $account->update([
                'status' => DiningAccount::STATUS_PAYMENT_PENDING,
                'bill_requested_at' => $now,
            ]);

            $updatedSession = $lockedSession->refresh()->load([
                'branch:id,code,name,legal_name,ruc,address,district,province,department,phone,email',
                'diningRoom:id,branch_id,code,name',
                'restaurantTable:id,dining_room_id,code,name,capacity',
                'waiter:id,name,username',
                'account.customer',
                'orderItems',
                'commands.items',
                'commands.preparationTickets.station',
            ]);

            /*
             * La precuenta se envía automáticamente a la terminal de Caja.
             * No genera pago, serie ni comprobante de venta.
             */
            $this->printJobService->createPreBillJob($updatedSession);

            return $updatedSession;
        }, 3);
    }

    public function reprintPreBill(TableSession $session): PrintJob
    {
        return DB::transaction(function () use ($session): PrintJob {
            $lockedSession = TableSession::query()
                ->lockForUpdate()
                ->findOrFail($session->id);

            if ($lockedSession->status !== TableSession::STATUS_BILL_REQUESTED) {
                throw ValidationException::withMessages([
                    'table_session' => 'Solo se puede reimprimir la precuenta de una mesa pendiente de cobro.',
                ]);
            }

            $account = DiningAccount::query()
                ->lockForUpdate()
                ->where('table_session_id', $lockedSession->id)
                ->firstOrFail();

            if (
                $account->status !== DiningAccount::STATUS_PAYMENT_PENDING
                || (float) $account->balance <= 0
            ) {
                throw ValidationException::withMessages([
                    'table_session' => 'La cuenta ya no está pendiente de pago.',
                ]);
            }

            $updatedSession = $lockedSession->refresh()->load([
                'branch:id,code,name,legal_name,ruc,address,district,province,department,phone,email',
                'diningRoom:id,branch_id,code,name',
                'restaurantTable:id,dining_room_id,code,name,capacity',
                'waiter:id,name,username',
                'account.customer',
                'orderItems',
            ]);

            $job = $this->printJobService->createPreBillJob(
                $updatedSession,
                true,
            );

            if (!$job) {
                throw ValidationException::withMessages([
                    'printer' => 'No existe una terminal de Caja activa para imprimir la precuenta.',
                ]);
            }

            return $job;
        }, 3);
    }
}
