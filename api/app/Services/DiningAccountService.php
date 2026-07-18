<?php

namespace App\Services;

use App\Models\DiningAccount;
use App\Models\OrderItem;

class DiningAccountService
{
    public function recalculate(DiningAccount $account): DiningAccount
    {
        $totals = OrderItem::query()
            ->where('table_session_id', $account->table_session_id)
            ->where('status', '!=', 'CANCELLED')
            ->selectRaw('
                COALESCE(SUM(subtotal), 0) as subtotal,
                COALESCE(SUM(tax_amount), 0) as tax_amount,
                COALESCE(SUM(total), 0) as total
            ')
            ->first();

        $subtotal = round((float) $totals->subtotal, 2);
        $taxAmount = round((float) $totals->tax_amount, 2);
        $discount = round((float) $account->discount_amount, 2);
        $total = max(0, round((float) $totals->total - $discount, 2));
        $paid = round((float) $account->paid_amount, 2);

        $account->update([
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'total' => $total,
            'balance' => max(0, round($total - $paid, 2)),
        ]);

        return $account->refresh();
    }
}
