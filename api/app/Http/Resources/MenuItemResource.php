<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MenuItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'menu_category_id' =>
                $this->menu_category_id,

            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,

            'image_path' => $this->image_path,
            'image_url' => $this->imageUrl(),

            'unit_code' => $this->unit_code,

            'tax_affectation_code' =>
                $this->tax_affectation_code,

            'tax_rate' => (float) $this->tax_rate,
            'is_active' => $this->is_active,

            'branch_settings_count' =>
                $this->whenCounted(
                    'branchItems',
                ),

            'category' => $this->whenLoaded(
                'category',
                function (): array {
                    return [
                        'id' => $this->category->id,
                        'code' => $this->category->code,
                        'name' => $this->category->name,
                        'color' => $this->category->color,
                        'is_active' =>
                            $this->category->is_active,
                    ];
                },
            ),

            'branch_settings' =>
                BranchMenuItemResource::collection(
                    $this->whenLoaded(
                        'branchItems',
                    ),
                ),

            'created_at' => $this->created_at
                ?->toIso8601String(),

            'updated_at' => $this->updated_at
                ?->toIso8601String(),
        ];
    }

    private function imageUrl(): ?string
    {
        if (!$this->image_path) {
            return null;
        }

        if (
            Str::startsWith(
                $this->image_path,
                [
                    'http://',
                    'https://',
                    '/',
                ],
            )
        ) {
            return $this->image_path;
        }

        return url(
            Storage::disk('public')->url(
                $this->image_path,
            ),
        );
    }
}