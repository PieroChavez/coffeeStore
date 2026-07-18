<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PrintJobResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'print_terminal_id' => $this->print_terminal_id,
            'table_session_id' => $this->table_session_id,
            'dining_account_id' => $this->dining_account_id,
            'preparation_ticket_id' => $this->preparation_ticket_id,
            'order_command_id' => $this->order_command_id,
            'sale_document_id' => $this->sale_document_id,
            'job_type' => $this->job_type,
            'status' => $this->status,
            'priority' => $this->priority,
            'payload' => $this->payload,
            'copies' => $this->copies,
            'attempts' => $this->attempts,
            'max_attempts' => $this->max_attempts,
            'available_at' => $this->available_at?->toIso8601String(),
            'claim_token' => $this->claim_token,
            'claimed_at' => $this->claimed_at?->toIso8601String(),
            'claimed_until' => $this->claimed_until?->toIso8601String(),
            'sent_at' => $this->sent_at?->toIso8601String(),
            'failed_at' => $this->failed_at?->toIso8601String(),
            'last_error' => $this->last_error,
            'terminal' => $this->whenLoaded('terminal', fn (): array => [
                'id' => $this->terminal->id,
                'code' => $this->terminal->code,
                'name' => $this->terminal->name,
                'printer_name' => $this->terminal->printer_name,
                'paper_width_mm' => $this->terminal->paper_width_mm,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
