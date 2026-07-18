<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RestaurantTableResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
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

            'dining_room' => $this->whenLoaded(
                'diningRoom',
                function (): array {
                    return [
                        'id' => $this->diningRoom->id,
                        'code' => $this->diningRoom->code,
                        'name' => $this->diningRoom->name,

                        'branch' => $this->diningRoom
                            ->relationLoaded('branch')
                                ? [
                                    'id' => $this
                                        ->diningRoom
                                        ->branch
                                        ->id,

                                    'code' => $this
                                        ->diningRoom
                                        ->branch
                                        ->code,

                                    'name' => $this
                                        ->diningRoom
                                        ->branch
                                        ->name,
                                ]
                                : null,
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