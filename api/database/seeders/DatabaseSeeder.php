<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            OperationalUsersSeeder::class,
            BranchSeeder::class,
            SeatingSeeder::class,
            PreparationStationSeeder::class,
            MenuCategorySeeder::class,
            OperationalSetupSeeder::class,
            PrintingSetupSeeder::class,
        ]);
    }
}
