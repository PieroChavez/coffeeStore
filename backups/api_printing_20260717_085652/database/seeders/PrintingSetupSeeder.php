<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\PreparationStation;
use App\Models\PrintTerminal;
use App\Models\StationPrintAssignment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PrintingSetupSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $branch = Branch::query()
                ->where('is_main', true)
                ->first()
                ?? Branch::query()->firstOrFail();

            $branch->update([
                'legal_name' => 'FLOR Y CANELA LOUNGE BAR',
                'ruc' => '20616217942',
                'phone' => '987359511',
                'email' => 'florycanelahyo@gmail.com',
                'address' => 'AV. GIRALDEZ NRO. 675 (COSTADO DE MIGRACIONES)',
                'district' => 'HUANCAYO',
                'province' => 'HUANCAYO',
                'department' => 'JUNIN',
                'timezone' => 'America/Lima',
                'currency_code' => 'PEN',
            ]);

            $admin = User::query()
                ->where('username', env('SUPER_ADMIN_USERNAME', 'admin'))
                ->firstOrFail();
            $kitchenUser = User::query()
                ->where('email', 'cocina@florycanela.com')
                ->firstOrFail();
            $barUser = User::query()
                ->where('email', 'barra@florycanela.com')
                ->firstOrFail();

            $terminals = [
                [
                    'code' => 'TERMINAL-CAJA',
                    'name' => 'Terminal de Caja',
                    'terminal_type' => PrintTerminal::TYPE_CASH,
                    'assigned_user_id' => $admin->id,
                    'printer_name' => env(
                        'PRINT_TERMINAL_CAJA_PRINTER',
                        'Basic 200',
                    ),
                    'paper_width_mm' => 80,
                    'plain_token' => env(
                        'PRINT_TERMINAL_CAJA_TOKEN',
                        'FC-CAJA-LOCAL-2026',
                    ),
                ],
                [
                    'code' => 'TERMINAL-COCINA',
                    'name' => 'Terminal de Cocina',
                    'terminal_type' => PrintTerminal::TYPE_KITCHEN,
                    'assigned_user_id' => $kitchenUser->id,
                    'printer_name' => env(
                        'PRINT_TERMINAL_COCINA_PRINTER',
                        'Basic 200',
                    ),
                    'paper_width_mm' => 80,
                    'plain_token' => env(
                        'PRINT_TERMINAL_COCINA_TOKEN',
                        'FC-COCINA-LOCAL-2026',
                    ),
                ],
                [
                    'code' => 'TERMINAL-BARRA',
                    'name' => 'Terminal de Barra, Cafetería y Despacho',
                    'terminal_type' => PrintTerminal::TYPE_BAR,
                    'assigned_user_id' => $barUser->id,
                    'printer_name' => env(
                        'PRINT_TERMINAL_BARRA_PRINTER',
                        'Basic 200',
                    ),
                    'paper_width_mm' => 80,
                    'plain_token' => env(
                        'PRINT_TERMINAL_BARRA_TOKEN',
                        'FC-BARRA-LOCAL-2026',
                    ),
                ],
            ];

            $terminalModels = [];

            foreach ($terminals as $terminalData) {
                $terminal = PrintTerminal::withTrashed()
                    ->where('branch_id', $branch->id)
                    ->where('code', $terminalData['code'])
                    ->first();

                if (!$terminal) {
                    $terminal = new PrintTerminal();
                    $terminal->branch_id = $branch->id;
                    $terminal->code = $terminalData['code'];
                } elseif ($terminal->trashed()) {
                    $terminal->restore();
                }

                $terminal->fill([
                    'assigned_user_id' => $terminalData['assigned_user_id'],
                    'name' => $terminalData['name'],
                    'terminal_type' => $terminalData['terminal_type'],
                    'printer_name' => $terminalData['printer_name'],
                    'paper_width_mm' => $terminalData['paper_width_mm'],
                    'is_default' => true,
                    'auto_print' => true,
                    'is_active' => true,
                    'settings' => [
                        'cut_paper' => true,
                        'open_cash_drawer' => $terminalData['terminal_type']
                            === PrintTerminal::TYPE_CASH,
                        'local_printer_model' => 'Basic 200',
                    ],
                ]);
                $terminal->setPlainToken($terminalData['plain_token']);
                $terminal->save();

                $terminalModels[$terminalData['code']] = $terminal;
            }

            $assignments = [
                'COCINA' => 'TERMINAL-COCINA',
                'POSTRES' => 'TERMINAL-COCINA',
                'BARRA' => 'TERMINAL-BARRA',
                'CAFETERIA' => 'TERMINAL-BARRA',
                'DESPACHO' => 'TERMINAL-BARRA',
            ];

            $stations = PreparationStation::query()
                ->where('branch_id', $branch->id)
                ->whereIn('code', array_keys($assignments))
                ->get()
                ->keyBy('code');

            foreach ($assignments as $stationCode => $terminalCode) {
                $station = $stations->get($stationCode);

                if (!$station) {
                    throw new \RuntimeException(
                        "Falta la estación {$stationCode}. Ejecuta primero PreparationStationSeeder.",
                    );
                }

                $assignment = StationPrintAssignment::withTrashed()
                    ->where('preparation_station_id', $station->id)
                    ->first();

                if (!$assignment) {
                    $assignment = new StationPrintAssignment();
                    $assignment->preparation_station_id = $station->id;
                } elseif ($assignment->trashed()) {
                    $assignment->restore();
                }

                $assignment->fill([
                    'branch_id' => $branch->id,
                    'print_terminal_id' => $terminalModels[$terminalCode]->id,
                    'copies' => 1,
                    'auto_print' => true,
                    'is_active' => true,
                ]);
                $assignment->save();
            }
        });
    }
}
