<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'table_session_id' => $this->table_session_id,
            'order_command_id' => $this->order_command_id,
            'preparation_ticket_id' => $this->preparation_ticket_id,
            'branch_menu_item_id' => $this->branch_menu_item_id,
            'menu_item_id' => $this->menu_item_id,
            'item_code' => $this->item_code,
            'item_name' => $this->item_name,
            'unit_code' => $this->unit_code,
            'quantity' => (float) $this->quantity,
            'unit_price' => (float) $this->unit_price,
            'subtotal' => (float) $this->subtotal,
            'tax_amount' => (float) $this->tax_amount,
            'total' => (float) $this->total,
            'tax_rate' => (float) $this->tax_rate,
            'tax_affectation_code' => $this->tax_affectation_code,
            'notes' => $this->notes,
            'status' => $this->status,
            'cancellation_reason' => $this->cancellation_reason,
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
