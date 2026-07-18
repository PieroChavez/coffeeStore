<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    private const GUARD = 'web';

    public function run(): void
    {
        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();

        DB::transaction(function (): void {
            $permissions = [
                /*
                |--------------------------------------------------------------------------
                | Panel principal
                |--------------------------------------------------------------------------
                */

                'dashboard.view',

                /*
                |--------------------------------------------------------------------------
                | Sucursales
                |--------------------------------------------------------------------------
                */

                'branches.view',
                'branches.manage',

                /*
                |--------------------------------------------------------------------------
                | Usuarios, roles y permisos
                |--------------------------------------------------------------------------
                */

                'users.view',
                'users.manage',
                'roles.view',
                'roles.manage',

                /*
                |--------------------------------------------------------------------------
                | Carta, categorías y productos
                |--------------------------------------------------------------------------
                */

                'catalog.view',
                'catalog.manage',

                /*
                |--------------------------------------------------------------------------
                | Salones y mesas
                |--------------------------------------------------------------------------
                */

                'tables.view',
                'tables.manage',

                /*
                |--------------------------------------------------------------------------
                | Estaciones de preparación
                |--------------------------------------------------------------------------
                */

                'stations.view',
                'stations.manage',

                /*
                |--------------------------------------------------------------------------
                | Pedidos y comandas
                |--------------------------------------------------------------------------
                */

                'orders.view',
                'orders.create',
                'orders.update',
                'orders.transfer',
                'orders.cancel.request',
                'orders.cancel.authorize',

                /*
                |--------------------------------------------------------------------------
                | Cocina
                |--------------------------------------------------------------------------
                */

                'kitchen.view',
                'kitchen.manage',

                /*
                |--------------------------------------------------------------------------
                | Despacho
                |--------------------------------------------------------------------------
                */

                'dispatch.view',
                'dispatch.manage',

                /*
                |--------------------------------------------------------------------------
                | Caja
                |--------------------------------------------------------------------------
                */

                'cash.view',
                'cash.open',
                'cash.close',
                'cash.manage',

                /*
                |--------------------------------------------------------------------------
                | Pagos
                |--------------------------------------------------------------------------
                */

                'payments.create',
                'payments.refund',

                /*
                |--------------------------------------------------------------------------
                | Descuentos
                |--------------------------------------------------------------------------
                */

                'discounts.request',
                'discounts.authorize',

                /*
                |--------------------------------------------------------------------------
                | Inventario
                |--------------------------------------------------------------------------
                */

                'inventory.view',
                'inventory.manage',
                'inventory.adjust',

                /*
                |--------------------------------------------------------------------------
                | Compras y proveedores
                |--------------------------------------------------------------------------
                */

                'purchases.view',
                'purchases.manage',

                /*
                |--------------------------------------------------------------------------
                | Reportes
                |--------------------------------------------------------------------------
                */

                'reports.view',

                /*
                |--------------------------------------------------------------------------
                | Auditoría
                |--------------------------------------------------------------------------
                */

                'audit.view',

                /*
                |--------------------------------------------------------------------------
                | Configuración
                |--------------------------------------------------------------------------
                */

                'settings.view',
                'settings.manage',
            ];

            foreach ($permissions as $permissionName) {
                Permission::findOrCreate(
                    $permissionName,
                    self::GUARD,
                );
            }

            $allPermissions = Permission::query()
                ->where('guard_name', self::GUARD)
                ->pluck('name')
                ->all();

            /*
            |--------------------------------------------------------------------------
            | Roles
            |--------------------------------------------------------------------------
            */

            $superAdmin = Role::findOrCreate(
                'SUPER_ADMIN',
                self::GUARD,
            );

            $admin = Role::findOrCreate(
                'ADMIN',
                self::GUARD,
            );

            $supervisor = Role::findOrCreate(
                'SUPERVISOR',
                self::GUARD,
            );

            $cashier = Role::findOrCreate(
                'CAJERO',
                self::GUARD,
            );

            $waiter = Role::findOrCreate(
                'MOZO',
                self::GUARD,
            );

            $kitchen = Role::findOrCreate(
                'COCINA',
                self::GUARD,
            );

            $dispatch = Role::findOrCreate(
                'DESPACHO',
                self::GUARD,
            );

            $warehouse = Role::findOrCreate(
                'ALMACEN',
                self::GUARD,
            );

            /*
            |--------------------------------------------------------------------------
            | Superadministrador y administrador
            |--------------------------------------------------------------------------
            */

            $superAdmin->syncPermissions(
                $allPermissions,
            );

            $admin->syncPermissions(
                $allPermissions,
            );

            /*
            |--------------------------------------------------------------------------
            | Supervisor
            |--------------------------------------------------------------------------
            */

            $supervisor->syncPermissions([
                'dashboard.view',

                'branches.view',

                'users.view',

                'catalog.view',

                'tables.view',
                'tables.manage',

                'stations.view',
                'stations.manage',

                'orders.view',
                'orders.create',
                'orders.update',
                'orders.transfer',
                'orders.cancel.authorize',

                'kitchen.view',
                'kitchen.manage',

                'dispatch.view',
                'dispatch.manage',

                'cash.view',

                'payments.create',

                'discounts.authorize',

                'inventory.view',

                'reports.view',

                'audit.view',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Cajero
            |--------------------------------------------------------------------------
            */

            $cashier->syncPermissions([
                'dashboard.view',

                'branches.view',

                'catalog.view',

                'tables.view',

                'orders.view',
                'orders.create',
                'orders.update',
                'orders.transfer',
                'orders.cancel.request',

                'cash.view',
                'cash.open',
                'cash.close',
                'cash.manage',

                'payments.create',
                'payments.refund',

                'discounts.request',

                'reports.view',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Mozo
            |--------------------------------------------------------------------------
            */

            $waiter->syncPermissions([
                'dashboard.view',

                'branches.view',

                'catalog.view',

                'tables.view',

                'orders.view',
                'orders.create',
                'orders.update',
                'orders.transfer',
                'orders.cancel.request',

                'discounts.request',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Cocina
            |--------------------------------------------------------------------------
            */

            $kitchen->syncPermissions([
                'dashboard.view',

                'catalog.view',

                'stations.view',

                'orders.view',

                'kitchen.view',
                'kitchen.manage',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Despacho
            |--------------------------------------------------------------------------
            */

            $dispatch->syncPermissions([
                'dashboard.view',

                'stations.view',

                'orders.view',

                'kitchen.view',

                'dispatch.view',
                'dispatch.manage',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Almacén
            |--------------------------------------------------------------------------
            */

            $warehouse->syncPermissions([
                'dashboard.view',

                'catalog.view',

                'inventory.view',
                'inventory.manage',
                'inventory.adjust',

                'purchases.view',
                'purchases.manage',

                'reports.view',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Superadministrador inicial
            |--------------------------------------------------------------------------
            */

            $user = User::query()->updateOrCreate(
                [
                    'email' => env(
                        'SUPER_ADMIN_EMAIL',
                        'admin@restaurantepro.local',
                    ),
                ],
                [
                    'name' => env(
                        'SUPER_ADMIN_NAME',
                        'Administrador General',
                    ),

                    'username' => env(
                        'SUPER_ADMIN_USERNAME',
                        'admin',
                    ),

                    'phone' => null,

                    'password' => Hash::make(
                        env(
                            'SUPER_ADMIN_PASSWORD',
                            'Admin12345*',
                        ),
                    ),

                    'is_active' => true,

                    'email_verified_at' => now(),
                ],
            );

            $user->syncRoles([
                $superAdmin,
            ]);
        });

        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();
    }
}