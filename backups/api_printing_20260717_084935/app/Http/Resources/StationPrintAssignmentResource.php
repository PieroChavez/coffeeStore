<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StationPrintAssignmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'preparation_station_id' => $this->preparation_station_id,
            'print_terminal_id' => $this->print_terminal_id,
            'copies' => $this->copies,
            'auto_print' => $this->auto_print,
            'is_active' => $this->is_active,
            'station' => $this->whenLoaded('station', fn (): array => [
                'id' => $this->station->id,
                'code' => $this->station->code,
                'name' => $this->station->name,
                'station_type' => $this->station->station_type,
                'prints_commands' => $this->station->prints_commands,
            ]),
            'terminal' => $this->whenLoaded('terminal', fn (): array => [
                'id' => $this->terminal->id,
                'code' => $this->terminal->code,
                'name' => $this->terminal->name,
                'terminal_type' => $this->terminal->terminal_type,
                'printer_name' => $this->terminal->printer_name,
                'paper_width_mm' => $this->terminal->paper_width_mm,
                'is_active' => $this->terminal->is_active,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
