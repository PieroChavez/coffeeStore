<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class OperationalUsersSeeder extends Seeder
{
    private const GUARD = 'web';

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::transaction(function (): void {
            $waiterRole = Role::findOrCreate('MOZO', self::GUARD);
            $kitchenRole = Role::findOrCreate('COCINA', self::GUARD);
            $dispatchRole = Role::findOrCreate('DESPACHO', self::GUARD);

            $this->upsertUser(
                name: 'Erick Delso',
                credential: '75866296@florycanela.com',
                roles: [$waiterRole],
            );

            $this->upsertUser(
                name: 'Diego Cerron',
                credential: '71695720@florycanela.com',
                roles: [$waiterRole],
            );

            $this->upsertUser(
                name: 'Aaron Refulio',
                credential: '72658622@florycanela.com',
                roles: [$waiterRole],
            );

            $this->upsertUser(
                name: 'Cocina Flor y Canela',
                credential: 'cocina@florycanela.com',
                roles: [$kitchenRole],
            );

            /*
             * Barra también atiende Cafetería y Despacho. Por eso recibe
             * los permisos combinados de COCINA y DESPACHO.
             */
            $this->upsertUser(
                name: 'Barra Flor y Canela',
                credential: 'barra@florycanela.com',
                roles: [$kitchenRole, $dispatchRole],
            );
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @param array<int, Role> $roles
     */
    private function upsertUser(
        string $name,
        string $credential,
        array $roles,
    ): User {
        $user = User::query()->updateOrCreate(
            ['email' => $credential],
            [
                'name' => $name,
                'username' => $credential,
                'phone' => null,
                'password' => Hash::make($credential),
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $user->syncRoles($roles);

        return $user;
    }
}
