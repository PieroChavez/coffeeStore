<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RestaurantTableResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'dining_room_id' => $this->dining_room_id,
            'code' => $this->code,
            'name' => $this->name,
            'capacity' => $this->capacity,
            'shape' => $this->shape,
            'sort_order' => $this->sort_order,
            'public_token' => $this->public_token,
            'is_active' => $this->is_active,

            'operational_status' => $this->relationLoaded('activeSession')
                ? match ($this->activeSession?->status) {
                    'OPEN' => 'OCCUPIED',
                    'BILL_REQUESTED' => 'PAYMENT_PENDING',
                    default => 'AVAILABLE',
                }
                : null,

            'active_session' => $this->relationLoaded('activeSession') && $this->activeSession
                ? [
                    'id' => $this->activeSession->id,
                    'public_id' => $this->activeSession->public_id,
                    'status' => $this->activeSession->status,
                    'guest_count' => $this->activeSession->guest_count,
                    'opened_at' => $this->activeSession->opened_at?->toIso8601String(),
                    'waiter' => $this->activeSession->relationLoaded('waiter')
                        ? [
                            'id' => $this->activeSession->waiter->id,
                            'name' => $this->activeSession->waiter->name,
                            'username' => $this->activeSession->waiter->username,
                        ]
                        : null,
                    'account' => $this->activeSession->relationLoaded('account') && $this->activeSession->account
                        ? [
                            'status' => $this->activeSession->account->status,
                            'total' => (float) $this->activeSession->account->total,
                            'balance' => (float) $this->activeSession->account->balance,
                        ]
                        : null,
                ]
                : null,

            'dining_room' => $this->whenLoaded(
                'diningRoom',
                function (): array {
                    return [
                        'id' => $this->diningRoom->id,
                        'code' => $this->diningRoom->code,
                        'name' => $this->diningRoom->name,
                        'branch' => $this->diningRoom->relationLoaded('branch')
                            ? [
                                'id' => $this->diningRoom->branch->id,
                                'code' => $this->diningRoom->branch->code,
                                'name' => $this->diningRoom->branch->name,
                            ]
                            : null,
                    ];
                },
            ),

            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
