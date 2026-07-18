<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderCommandResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'table_session_id' => $this->table_session_id,
            'command_number' => $this->command_number,
            'status' => $this->status,
            'notes' => $this->notes,
            'sent_at' => $this->sent_at?->toIso8601String(),
            'creator' => $this->whenLoaded(
                'creator',
                fn (): array => [
                    'id' => $this->creator->id,
                    'name' => $this->creator->name,
                    'username' => $this->creator->username,
                ],
            ),
            'items' => OrderItemResource::collection(
                $this->whenLoaded('items'),
            ),
            'preparation_tickets' => PreparationTicketResource::collection(
                $this->whenLoaded('preparationTickets'),
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
