<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            Branch::query()->update([
                'is_main' => false,
            ]);

            Branch::query()->updateOrCreate(
                [
                    'code' => 'PRINCIPAL',
                ],
                [
                    'name' => 'Sucursal Principal',
                    'legal_name' => null,
                    'ruc' => null,
                    'phone' => null,
                    'email' => null,
                    'address' => null,
                    'district' => 'Huancayo',
                    'province' => 'Huancayo',
                    'department' => 'Junín',
                    'timezone' => 'America/Lima',
                    'currency_code' => 'PEN',
                    'is_main' => true,
                    'is_active' => true,
                ],
            );
        });
    }
}