<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PrintTerminalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'assigned_user_id' => $this->assigned_user_id,
            'code' => $this->code,
            'name' => $this->name,
            'terminal_type' => $this->terminal_type,
            'printer_name' => $this->printer_name,
            'paper_width_mm' => $this->paper_width_mm,
            'token_hint' => $this->token_hint,
            'is_default' => $this->is_default,
            'auto_print' => $this->auto_print,
            'is_active' => $this->is_active,
            'last_seen_at' => $this->last_seen_at?->toIso8601String(),
            'is_online' => $this->last_seen_at
                ? $this->last_seen_at->gte(now()->subMinutes(2))
                : false,
            'last_ip' => $this->last_ip,
            'settings' => $this->settings,
            'branch' => $this->whenLoaded('branch', fn (): array => [
                'id' => $this->branch->id,
                'code' => $this->branch->code,
                'name' => $this->branch->name,
            ]),
            'assigned_user' => $this->whenLoaded('assignedUser', fn (): ?array =>
                $this->assignedUser
                    ? [
                        'id' => $this->assignedUser->id,
                        'name' => $this->assignedUser->name,
                        'username' => $this->assignedUser->username,
                        'email' => $this->assignedUser->email,
                        'is_active' => $this->assignedUser->is_active,
                    ]
                    : null,
            ),
            'assignments' => StationPrintAssignmentResource::collection(
                $this->whenLoaded('stationAssignments'),
            ),
            'pending_jobs_count' => $this->whenCounted('printJobs'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
