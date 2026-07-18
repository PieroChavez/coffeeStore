<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TableSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'public_id' => $this->public_id,
            'branch_id' => $this->branch_id,
            'dining_room_id' => $this->dining_room_id,
            'restaurant_table_id' => $this->restaurant_table_id,
            'waiter_id' => $this->waiter_id,
            'guest_count' => $this->guest_count,
            'status' => $this->status,
            'notes' => $this->notes,
            'opened_at' => $this->opened_at?->toIso8601String(),
            'bill_requested_at' => $this->bill_requested_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),

            'branch' => $this->whenLoaded(
                'branch',
                fn (): array => [
                    'id' => $this->branch->id,
                    'code' => $this->branch->code,
                    'name' => $this->branch->name,
                ],
            ),

            'room' => $this->whenLoaded(
                'diningRoom',
                fn (): array => [
                    'id' => $this->diningRoom->id,
                    'code' => $this->diningRoom->code,
                    'name' => $this->diningRoom->name,
                ],
            ),

            'table' => $this->whenLoaded(
                'restaurantTable',
                fn (): array => [
                    'id' => $this->restaurantTable->id,
                    'code' => $this->restaurantTable->code,
                    'name' => $this->restaurantTable->name,
                    'capacity' => $this->restaurantTable->capacity,
                ],
            ),

            'waiter' => $this->whenLoaded(
                'waiter',
                fn (): array => [
                    'id' => $this->waiter->id,
                    'name' => $this->waiter->name,
                    'username' => $this->waiter->username,
                ],
            ),

            'account' => DiningAccountResource::make(
                $this->whenLoaded('account'),
            ),

            'commands' => OrderCommandResource::collection(
                $this->whenLoaded('commands'),
            ),

            'sale_document' => SaleDocumentResource::make(
                $this->whenLoaded('saleDocument'),
            ),
        ];
    }
}
