<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PreparationTicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_command_id' => $this->order_command_id,
            'table_session_id' => $this->table_session_id,
            'preparation_station_id' => $this->preparation_station_id,
            'status' => $this->status,

            'station' => $this->whenLoaded(
                'station',
                fn (): array => [
                    'id' => $this->station->id,
                    'branch_id' => $this->station->branch_id,
                    'code' => $this->station->code,
                    'name' => $this->station->name,
                    'station_type' => $this->station->station_type,
                    'target_minutes' => $this->station->target_minutes,
                ],
            ),

            'table_session' => $this->whenLoaded(
                'tableSession',
                fn (): array => [
                    'id' => $this->tableSession->id,
                    'public_id' => $this->tableSession->public_id,
                    'status' => $this->tableSession->status,
                    'guest_count' => $this->tableSession->guest_count,
                    'opened_at' => $this->tableSession->opened_at?->toIso8601String(),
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
                ],
            ),

            'command' => $this->whenLoaded(
                'orderCommand',
                fn (): array => [
                    'id' => $this->orderCommand->id,
                    'command_number' => $this->orderCommand->command_number,
                    'status' => $this->orderCommand->status,
                    'notes' => $this->orderCommand->notes,
                    'sent_at' => $this->orderCommand->sent_at?->toIso8601String(),
                    'creator' => $this->orderCommand->relationLoaded('creator')
                        ? [
                            'id' => $this->orderCommand->creator->id,
                            'name' => $this->orderCommand->creator->name,
                            'username' => $this->orderCommand->creator->username,
                        ]
                        : null,
                ],
            ),

            'items' => OrderItemResource::collection(
                $this->whenLoaded('items'),
            ),

            'received_at' => $this->received_at?->toIso8601String(),
            'accepted_at' => $this->accepted_at?->toIso8601String(),
            'started_at' => $this->started_at?->toIso8601String(),
            'ready_at' => $this->ready_at?->toIso8601String(),
            'dispatched_at' => $this->dispatched_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
        ];
    }
}
