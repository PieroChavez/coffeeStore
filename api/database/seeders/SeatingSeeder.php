<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\DiningRoom;
use App\Models\RestaurantTable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SeatingSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $branch = Branch::query()
                ->where('is_main', true)
                ->first()
                ?? Branch::query()->firstOrFail();

            $room = DiningRoom::query()->updateOrCreate(
                [
                    'branch_id' => $branch->id,
                    'code' => 'SALON-PRINCIPAL',
                ],
                [
                    'name' => 'Salón Principal',
                    'description' => 'Área principal de atención del restaurante.',
                    'floor' => 1,
                    'sort_order' => 1,
                    'is_active' => true,
                ],
            );

            foreach (range(1, 10) as $number) {
                $formattedNumber = str_pad(
                    (string) $number,
                    2,
                    '0',
                    STR_PAD_LEFT,
                );

                RestaurantTable::query()->updateOrCreate(
                    [
                        'dining_room_id' => $room->id,
                        'code' => "MESA-{$formattedNumber}",
                    ],
                    [
                        'name' => "Mesa {$formattedNumber}",
                        'capacity' => 4,
                        'shape' => RestaurantTable::SHAPE_SQUARE,
                        'sort_order' => $number,
                        'is_active' => true,
                    ],
                );
            }
        });
    }
}