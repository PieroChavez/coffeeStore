<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PreparationStationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'code' => $this->code,
            'name' => $this->name,
            'station_type' => $this->station_type,
            'description' => $this->description,
            'kds_enabled' => $this->kds_enabled,
            'prints_commands' => $this->prints_commands,
            'requires_acceptance' =>
                $this->requires_acceptance,
            'target_minutes' => $this->target_minutes,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,

            'branch' => $this->whenLoaded(
                'branch',
                function (): array {
                    return [
                        'id' => $this->branch->id,
                        'code' => $this->branch->code,
                        'name' => $this->branch->name,
                    ];
                },
            ),

            'created_at' => $this->created_at
                ?->toIso8601String(),

            'updated_at' => $this->updated_at
                ?->toIso8601String(),
        ];
    }
}