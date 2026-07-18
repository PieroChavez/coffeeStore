<?php

namespace App\Services;

use App\Models\BranchMenuItem;
use Illuminate\Support\Collection;

class OperationalMenuService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function forBranch(int $branchId): array
    {
        $items = BranchMenuItem::query()
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->where('is_available', true)
            ->whereHas(
                'menuItem',
                fn ($query) => $query->where('is_active', true),
            )
            ->whereHas(
                'menuItem.category',
                fn ($query) => $query->where('is_active', true),
            )
            ->whereHas(
                'preparationStation',
                fn ($query) => $query
                    ->where('is_active', true)
                    ->where('branch_id', $branchId),
            )
            ->with([
                'menuItem.category',
                'preparationStation:id,code,name,station_type',
            ])
            ->orderBy('sort_order')
            ->get();

        return $items
            ->groupBy(
                fn (BranchMenuItem $item): int => $item->menuItem->menu_category_id,
            )
            ->map(function (Collection $group): array {
                /** @var BranchMenuItem $first */
                $first = $group->first();
                $category = $first->menuItem->category;

                return [
                    'id' => $category->id,
                    'code' => $category->code,
                    'name' => $category->name,
                    'description' => $category->description,
                    'color' => $category->color,
                    'sort_order' => $category->sort_order,
                    'items' => $group
                        ->sortBy(
                            fn (BranchMenuItem $item): string => sprintf(
                                '%010d-%s',
                                $item->sort_order,
                                $item->menuItem->name,
                            ),
                        )
                        ->values()
                        ->map(function (BranchMenuItem $item): array {
                            return [
                                'branch_menu_item_id' => $item->id,
                                'menu_item_id' => $item->menu_item_id,
                                'code' => $item->menuItem->code,
                                'name' => $item->menuItem->name,
                                'description' => $item->menuItem->description,
                                'image_path' => $item->menuItem->image_path,
                                'unit_code' => $item->menuItem->unit_code,
                                'price' => (float) $item->sale_price,
                                'is_available' => $item->is_available,
                                'station' => [
                                    'id' => $item->preparationStation->id,
                                    'code' => $item->preparationStation->code,
                                    'name' => $item->preparationStation->name,
                                    'type' => $item->preparationStation->station_type,
                                ],
                            ];
                        })
                        ->all(),
                ];
            })
            ->sortBy('sort_order')
            ->values()
            ->all();
    }
}
