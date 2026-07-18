<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BranchMenuItem;
use App\Models\CashRegister;
use App\Models\Customer;
use App\Models\DocumentSeries;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\PaymentMethod;
use App\Models\PreparationStation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OperationalSetupSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $branch = Branch::query()
                ->where('is_main', true)
                ->first()
                ?? Branch::query()->firstOrFail();

            Customer::query()->updateOrCreate(
                [
                    'document_type' => Customer::DOCUMENT_NONE,
                    'document_number' => null,
                ],
                [
                    'name' => 'CLIENTE GENERAL',
                    'trade_name' => null,
                    'address' => null,
                    'phone' => null,
                    'email' => null,
                    'is_active' => true,
                ],
            );

            $paymentMethods = [
                [
                    'code' => PaymentMethod::CASH,
                    'name' => 'Efectivo',
                    'requires_reference' => false,
                    'allows_change' => true,
                    'sort_order' => 1,
                ],
                [
                    'code' => PaymentMethod::YAPE,
                    'name' => 'Yape',
                    'requires_reference' => true,
                    'allows_change' => false,
                    'sort_order' => 2,
                ],
                [
                    'code' => PaymentMethod::PLIN,
                    'name' => 'Plin',
                    'requires_reference' => true,
                    'allows_change' => false,
                    'sort_order' => 3,
                ],
                [
                    'code' => PaymentMethod::CARD,
                    'name' => 'Tarjeta',
                    'requires_reference' => true,
                    'allows_change' => false,
                    'sort_order' => 4,
                ],
                [
                    'code' => PaymentMethod::TRANSFER,
                    'name' => 'Transferencia',
                    'requires_reference' => true,
                    'allows_change' => false,
                    'sort_order' => 5,
                ],
            ];

            foreach ($paymentMethods as $method) {
                PaymentMethod::query()->updateOrCreate(
                    ['code' => $method['code']],
                    [
                        ...$method,
                        'is_active' => true,
                    ],
                );
            }

            CashRegister::query()->updateOrCreate(
                [
                    'branch_id' => $branch->id,
                    'code' => 'CAJA-PRINCIPAL',
                ],
                [
                    'name' => 'Caja Principal',
                    'is_active' => true,
                ],
            );

            $series = [
                [
                    'document_type' => DocumentSeries::TYPE_TICKET,
                    'series' => 'T001',
                ],
                [
                    'document_type' => DocumentSeries::TYPE_BOLETA,
                    'series' => 'B001',
                ],
                [
                    'document_type' => DocumentSeries::TYPE_FACTURA,
                    'series' => 'F001',
                ],
            ];

            foreach ($series as $seriesData) {
                DocumentSeries::query()->updateOrCreate(
                    [
                        'branch_id' => $branch->id,
                        'document_type' => $seriesData['document_type'],
                        'series' => $seriesData['series'],
                    ],
                    [
                        'padding' => 8,
                        'is_active' => true,
                    ],
                );
            }

            $categories = MenuCategory::query()
                ->whereIn('code', [
                    'PLATOS-PRINCIPALES',
                    'COMBOS',
                    'BEBIDAS',
                    'CAFETERIA',
                    'POSTRES',
                ])
                ->get()
                ->keyBy('code');

            $stations = PreparationStation::query()
                ->where('branch_id', $branch->id)
                ->whereIn('code', [
                    'COCINA',
                    'BARRA',
                    'CAFETERIA',
                    'POSTRES',
                ])
                ->get()
                ->keyBy('code');

            $requiredCategories = [
                'PLATOS-PRINCIPALES',
                'COMBOS',
                'BEBIDAS',
                'CAFETERIA',
                'POSTRES',
            ];

            $requiredStations = [
                'COCINA',
                'BARRA',
                'CAFETERIA',
                'POSTRES',
            ];

            foreach ($requiredCategories as $code) {
                if (!$categories->has($code)) {
                    throw new \RuntimeException(
                        "Falta la categoría {$code}. Ejecuta primero MenuCategorySeeder.",
                    );
                }
            }

            foreach ($requiredStations as $code) {
                if (!$stations->has($code)) {
                    throw new \RuntimeException(
                        "Falta la estación {$code}. Ejecuta primero PreparationStationSeeder.",
                    );
                }
            }

            $items = [
                [
                    'code' => 'POLLO-BROASTER',
                    'name' => 'Pollo broaster',
                    'description' => 'Porción de pollo broaster con papas.',
                    'category' => 'PLATOS-PRINCIPALES',
                    'station' => 'COCINA',
                    'price' => 18.00,
                    'sort_order' => 1,
                ],
                [
                    'code' => 'ARROZ-CHAUFA',
                    'name' => 'Arroz chaufa',
                    'description' => 'Arroz chaufa preparado al momento.',
                    'category' => 'PLATOS-PRINCIPALES',
                    'station' => 'COCINA',
                    'price' => 15.00,
                    'sort_order' => 2,
                ],
                [
                    'code' => 'SALCHIPAPA',
                    'name' => 'Salchipapa',
                    'description' => 'Papas fritas con salchicha.',
                    'category' => 'PLATOS-PRINCIPALES',
                    'station' => 'COCINA',
                    'price' => 12.00,
                    'sort_order' => 3,
                ],
                [
                    'code' => 'COMBO-BROASTER-CHAUFA',
                    'name' => 'Combo broaster con chaufa',
                    'description' => 'Pollo broaster, papas y porción de arroz chaufa.',
                    'category' => 'COMBOS',
                    'station' => 'COCINA',
                    'price' => 25.00,
                    'sort_order' => 4,
                ],
                [
                    'code' => 'GASEOSA-PERSONAL',
                    'name' => 'Gaseosa personal',
                    'description' => 'Gaseosa personal fría.',
                    'category' => 'BEBIDAS',
                    'station' => 'BARRA',
                    'price' => 4.00,
                    'sort_order' => 5,
                ],
                [
                    'code' => 'JUGO-NARANJA',
                    'name' => 'Jugo de naranja',
                    'description' => 'Jugo de naranja preparado al momento.',
                    'category' => 'BEBIDAS',
                    'station' => 'BARRA',
                    'price' => 8.00,
                    'sort_order' => 6,
                ],
                [
                    'code' => 'CAFE-AMERICANO',
                    'name' => 'Café americano',
                    'description' => 'Café americano caliente.',
                    'category' => 'CAFETERIA',
                    'station' => 'CAFETERIA',
                    'price' => 6.00,
                    'sort_order' => 7,
                ],
                [
                    'code' => 'TORTA-CHOCOLATE',
                    'name' => 'Torta de chocolate',
                    'description' => 'Porción de torta de chocolate.',
                    'category' => 'POSTRES',
                    'station' => 'POSTRES',
                    'price' => 8.00,
                    'sort_order' => 8,
                ],
            ];

            foreach ($items as $itemData) {
                $menuItem = MenuItem::query()->updateOrCreate(
                    ['code' => $itemData['code']],
                    [
                        'menu_category_id' => $categories[$itemData['category']]->id,
                        'name' => $itemData['name'],
                        'description' => $itemData['description'],
                        'image_path' => null,
                        'unit_code' => 'NIU',
                        'tax_affectation_code' => '10',
                        'tax_rate' => 18.00,
                        'is_active' => true,
                    ],
                );

                BranchMenuItem::query()->updateOrCreate(
                    [
                        'branch_id' => $branch->id,
                        'menu_item_id' => $menuItem->id,
                    ],
                    [
                        'preparation_station_id' => $stations[$itemData['station']]->id,
                        'sale_price' => $itemData['price'],
                        'is_available' => true,
                        'sort_order' => $itemData['sort_order'],
                        'is_active' => true,
                    ],
                );
            }
        });
    }
}
