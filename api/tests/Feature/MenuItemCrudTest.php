<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\MenuCategory;
use App\Models\PreparationStation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MenuItemCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_manage_menu_items(): void
    {
        $this->seed(
            DatabaseSeeder::class,
        );

        $user = User::query()
            ->where('username', 'admin')
            ->firstOrFail();

        Sanctum::actingAs(
            $user,
            ['*'],
        );

        $branch = Branch::query()
            ->where('is_main', true)
            ->firstOrFail();

        $category = MenuCategory::query()
            ->where(
                'code',
                'PLATOS-PRINCIPALES',
            )
            ->firstOrFail();

        $station = PreparationStation::query()
            ->where(
                'branch_id',
                $branch->id,
            )
            ->where('code', 'COCINA')
            ->firstOrFail();

        $createResponse = $this->postJson(
            '/api/v1/menu-items',
            [
                'menu_category_id' =>
                    $category->id,

                'code' =>
                    'LOMO-SALTADO-TEST',

                'name' =>
                    'Lomo saltado de prueba',

                'description' =>
                    'Producto generado por la prueba automática.',

                'image_path' => null,
                'unit_code' => 'NIU',

                'tax_affectation_code' =>
                    '10',

                'tax_rate' => 18,

                'is_active' => true,

                'branch_settings' => [
                    [
                        'branch_id' =>
                            $branch->id,

                        'preparation_station_id' =>
                            $station->id,

                        'sale_price' =>
                            28.50,

                        'is_available' =>
                            true,

                        'sort_order' => 20,
                        'is_active' => true,
                    ],
                ],
            ],
        );

        $createResponse
            ->assertCreated()
            ->assertJsonPath(
                'success',
                true,
            )
            ->assertJsonPath(
                'data.code',
                'LOMO-SALTADO-TEST',
            )
            ->assertJsonPath(
                'data.branch_settings.0.sale_price',
                28.5,
            );

        $menuItemId = (int) $createResponse
            ->json('data.id');

        $branchSettingId =
            (int) $createResponse->json(
                'data.branch_settings.0.id',
            );

        $this->getJson(
            "/api/v1/menu-items/{$menuItemId}",
        )
            ->assertOk()
            ->assertJsonPath(
                'data.name',
                'Lomo saltado de prueba',
            );

        $this->putJson(
            "/api/v1/menu-items/{$menuItemId}",
            [
                'name' =>
                    'Lomo saltado actualizado',

                'branch_settings' => [
                    [
                        'branch_id' =>
                            $branch->id,

                        'preparation_station_id' =>
                            $station->id,

                        'sale_price' =>
                            31.50,

                        'is_available' =>
                            true,

                        'sort_order' => 21,
                        'is_active' => true,
                    ],
                ],
            ],
        )
            ->assertOk()
            ->assertJsonPath(
                'data.name',
                'Lomo saltado actualizado',
            )
            ->assertJsonPath(
                'data.branch_settings.0.sale_price',
                31.5,
            );

        $this->getJson(
            '/api/v1/menu-items'
            . "?branch_id={$branch->id}"
            . '&is_available=1',
        )
            ->assertOk()
            ->assertJsonFragment([
                'code' =>
                    'LOMO-SALTADO-TEST',
            ]);

        $this->deleteJson(
            "/api/v1/menu-items/{$menuItemId}",
        )
            ->assertOk()
            ->assertJsonPath(
                'success',
                true,
            );

        $this->assertSoftDeleted(
            'menu_items',
            [
                'id' => $menuItemId,
            ],
        );

        $this->assertSoftDeleted(
            'branch_menu_items',
            [
                'id' => $branchSettingId,
            ],
        );
    }
}