<?php

namespace Database\Seeders;

use App\Models\MenuCategory;
use Illuminate\Database\Seeder;

class MenuCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'code' => 'ENTRADAS',
                'name' => 'Entradas',
                'description' => 'Platos y porciones para iniciar el servicio.',
                'color' => '#F97316',
                'sort_order' => 1,
            ],
            [
                'code' => 'PLATOS-PRINCIPALES',
                'name' => 'Platos principales',
                'description' => 'Platos principales de la carta.',
                'color' => '#DC2626',
                'sort_order' => 2,
            ],
            [
                'code' => 'COMBOS',
                'name' => 'Combos',
                'description' => 'Promociones y combinaciones de productos.',
                'color' => '#7C3AED',
                'sort_order' => 3,
            ],
            [
                'code' => 'BEBIDAS',
                'name' => 'Bebidas',
                'description' => 'Bebidas frías, gaseosas, jugos y refrescos.',
                'color' => '#0284C7',
                'sort_order' => 4,
            ],
            [
                'code' => 'CAFETERIA',
                'name' => 'Cafetería',
                'description' => 'Café, infusiones y bebidas calientes.',
                'color' => '#92400E',
                'sort_order' => 5,
            ],
            [
                'code' => 'POSTRES',
                'name' => 'Postres',
                'description' => 'Postres, tortas y dulces.',
                'color' => '#DB2777',
                'sort_order' => 6,
            ],
        ];

        foreach ($categories as $category) {
            MenuCategory::query()->updateOrCreate(
                [
                    'code' => $category['code'],
                ],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                    'color' => $category['color'],
                    'sort_order' => $category['sort_order'],
                    'is_active' => true,
                ],
            );
        }
    }
}