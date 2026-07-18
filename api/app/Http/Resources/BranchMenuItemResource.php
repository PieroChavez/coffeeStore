<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BranchMenuItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'menu_item_id' => $this->menu_item_id,

            'preparation_station_id' =>
                $this->preparation_station_id,

            'sale_price' => (float) $this->sale_price,
            'is_available' => $this->is_available,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,

            'branch' => $this->whenLoaded(
                'branch',
                function (): array {
                    return [
                        'id' => $this->branch->id,
                        'code' => $this->branch->code,
                        'name' => $this->branch->name,
                        'is_main' => $this->branch->is_main,
                        'is_active' => $this->branch->is_active,
                    ];
                },
            ),

            'preparation_station' =>
                $this->whenLoaded(
                    'preparationStation',
                    function (): array {
                        return [
                            'id' =>
                                $this->preparationStation->id,

                            'branch_id' =>
                                $this->preparationStation
                                    ->branch_id,

                            'code' =>
                                $this->preparationStation->code,

                            'name' =>
                                $this->preparationStation->name,

                            'station_type' =>
                                $this->preparationStation
                                    ->station_type,

                            'is_active' =>
                                $this->preparationStation
                                    ->is_active,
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