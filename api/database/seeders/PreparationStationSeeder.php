<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\PreparationStation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PreparationStationSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $branch = Branch::query()
                ->where('is_main', true)
                ->first()
                ?? Branch::query()->firstOrFail();

            $stations = [
                [
                    'code' => 'COCINA',
                    'name' => 'Cocina principal',

                    'station_type' =>
                        PreparationStation::TYPE_KITCHEN,

                    'description' =>
                        'Preparación general de platos del restaurante.',

                    'kds_enabled' => true,
                    'prints_commands' => true,
                    'requires_acceptance' => true,
                    'target_minutes' => 20,
                    'sort_order' => 1,
                ],

                [
                    'code' => 'BARRA',
                    'name' => 'Barra',

                    'station_type' =>
                        PreparationStation::TYPE_BAR,

                    'description' =>
                        'Preparación y despacho de bebidas frías.',

                    'kds_enabled' => true,
                    'prints_commands' => true,
                    'requires_acceptance' => true,
                    'target_minutes' => 5,
                    'sort_order' => 2,
                ],

                [
                    'code' => 'CAFETERIA',
                    'name' => 'Cafetería',

                    'station_type' =>
                        PreparationStation::TYPE_COFFEE,

                    'description' =>
                        'Preparación de café, infusiones y bebidas calientes.',

                    'kds_enabled' => true,
                    'prints_commands' => true,
                    'requires_acceptance' => true,
                    'target_minutes' => 8,
                    'sort_order' => 3,
                ],

                [
                    'code' => 'POSTRES',
                    'name' => 'Postres',

                    'station_type' =>
                        PreparationStation::TYPE_DESSERT,

                    'description' =>
                        'Preparación, decoración y salida de postres.',

                    'kds_enabled' => true,
                    'prints_commands' => true,
                    'requires_acceptance' => true,
                    'target_minutes' => 10,
                    'sort_order' => 4,
                ],

                [
                    'code' => 'DESPACHO',
                    'name' => 'Despacho',

                    'station_type' =>
                        PreparationStation::TYPE_DISPATCH,

                    'description' =>
                        'Control, consolidación y entrega de pedidos terminados.',

                    'kds_enabled' => true,
                    'prints_commands' => false,
                    'requires_acceptance' => false,
                    'target_minutes' => null,
                    'sort_order' => 5,
                ],
            ];

            foreach ($stations as $stationData) {
                PreparationStation::query()->updateOrCreate(
                    [
                        'branch_id' => $branch->id,
                        'code' => $stationData['code'],
                    ],
                    [
                        'name' => $stationData['name'],

                        'station_type' =>
                            $stationData['station_type'],

                        'description' =>
                            $stationData['description'],

                        'kds_enabled' =>
                            $stationData['kds_enabled'],

                        'prints_commands' =>
                            $stationData['prints_commands'],

                        'requires_acceptance' =>
                            $stationData['requires_acceptance'],

                        'target_minutes' =>
                            $stationData['target_minutes'],

                        'sort_order' =>
                            $stationData['sort_order'],

                        'is_active' => true,
                    ],
                );
            }
        });
    }
}