<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DiningAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'table_session_id' => $this->table_session_id,
            'customer_id' => $this->customer_id,
            'status' => $this->status,
            'subtotal' => (float) $this->subtotal,
            'discount_amount' => (float) $this->discount_amount,
            'tax_amount' => (float) $this->tax_amount,
            'total' => (float) $this->total,
            'paid_amount' => (float) $this->paid_amount,
            'balance' => (float) $this->balance,
            'bill_requested_at' => $this->bill_requested_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),

            'customer' => CustomerResource::make(
                $this->whenLoaded('customer'),
            ),

            'table_session' => $this->whenLoaded(
                'tableSession',
                function (): array {
                    return [
                        'id' => $this->tableSession->id,
                        'public_id' => $this->tableSession->public_id,
                        'status' => $this->tableSession->status,
                        'guest_count' => $this->tableSession->guest_count,
                        'opened_at' => $this->tableSession->opened_at?->toIso8601String(),
                        'bill_requested_at' => $this->tableSession->bill_requested_at?->toIso8601String(),

                        'branch' => $this->tableSession->relationLoaded('branch')
                            ? [
                                'id' => $this->tableSession->branch->id,
                                'code' => $this->tableSession->branch->code,
                                'name' => $this->tableSession->branch->name,
                            ]
                            : null,

                        'room' => $this->tableSession->relationLoaded('diningRoom')
                            ? [
                                'id' => $this->tableSession->diningRoom->id,
                                'code' => $this->tableSession->diningRoom->code,
                                'name' => $this->tableSession->diningRoom->name,
                            ]
                            : null,

                        'table' => $this->tableSession->relationLoaded('restaurantTable')
                            ? [
                                'id' => $this->tableSession->restaurantTable->id,
                                'code' => $this->tableSession->restaurantTable->code,
                                'name' => $this->tableSession->restaurantTable->name,
                            ]
                            : null,

                        'waiter' => $this->tableSession->relationLoaded('waiter')
                            ? [
                                'id' => $this->tableSession->waiter->id,
                                'name' => $this->tableSession->waiter->name,
                                'username' => $this->tableSession->waiter->username,
                            ]
                            : null,
                    ];
                },
            ),

            'payments' => PaymentResource::collection(
                $this->whenLoaded('payments'),
            ),
        ];
    }
}
