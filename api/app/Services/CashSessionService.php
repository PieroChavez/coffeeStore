<?php

namespace App\Services;

use App\Models\CashRegister;
use App\Models\CashSession;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashSessionService
{
    public function open(array $data, User $user): CashSession
    {
        return DB::transaction(function () use ($data, $user): CashSession {
            $register = CashRegister::query()
                ->lockForUpdate()
                ->whereKey($data['cash_register_id'])
                ->where('is_active', true)
                ->first();

            if (!$register) {
                throw ValidationException::withMessages([
                    'cash_register_id' => 'La caja no existe o está inactiva.',
                ]);
            }

            $alreadyOpen = CashSession::query()
                ->where('cash_register_id', $register->id)
                ->where('active_marker', 1)
                ->exists();

            if ($alreadyOpen) {
                throw ValidationException::withMessages([
                    'cash_register_id' => 'La caja ya tiene una sesión abierta.',
                ]);
            }

            return CashSession::query()->create([
                'cash_register_id' => $register->id,
                'opened_by' => $user->id,
                'status' => CashSession::STATUS_OPEN,
                'active_marker' => 1,
                'opening_amount' => $data['opening_amount'],
                'expected_amount' => $data['opening_amount'],
                'opened_at' => now(),
            ])->load([
                'cashRegister.branch:id,code,name',
                'openedBy:id,name,username',
            ]);
        }, 3);
    }

    public function close(
        CashSession $cashSession,
        float $countedAmount,
        User $user,
    ): CashSession {
        return DB::transaction(function () use (
            $cashSession,
            $countedAmount,
            $user,
        ): CashSession {
            $session = CashSession::query()
                ->lockForUpdate()
                ->findOrFail($cashSession->id);

            if (
                $session->status !== CashSession::STATUS_OPEN ||
                $session->active_marker !== 1
            ) {
                throw ValidationException::withMessages([
                    'cash_session' => 'La sesión de caja ya está cerrada.',
                ]);
            }

            $cashPayments = Payment::query()
                ->where('cash_session_id', $session->id)
                ->where('payments.status', Payment::STATUS_COMPLETED)
                ->whereHas(
                    'method',
                    fn ($query) => $query->where('code', 'EFECTIVO'),
                )
                ->sum('amount');

            $expected = round(
                (float) $session->opening_amount + (float) $cashPayments,
                2,
            );

            $difference = round($countedAmount - $expected, 2);

            $session->update([
                'closed_by' => $user->id,
                'status' => CashSession::STATUS_CLOSED,
                'active_marker' => null,
                'expected_amount' => $expected,
                'counted_amount' => $countedAmount,
                'difference_amount' => $difference,
                'closed_at' => now(),
            ]);

            return $session->refresh()->load([
                'cashRegister.branch:id,code,name',
                'openedBy:id,name,username',
                'closedBy:id,name,username',
            ]);
        }, 3);
    }
}
