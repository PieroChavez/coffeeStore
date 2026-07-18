<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchMenuItem;
use App\Models\CashRegister;
use App\Models\DiningRoom;
use App\Models\DocumentSeries;
use App\Models\PaymentMethod;
use App\Models\PreparationStation;
use App\Models\PrintJob;
use App\Models\PrintTerminal;
use App\Models\RestaurantTable;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PrintingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_print_jobs_are_routed_to_logged_in_terminal_users(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()
            ->where('username', 'admin')
            ->firstOrFail();
        $kitchenUser = User::query()
            ->where('email', 'cocina@florycanela.com')
            ->firstOrFail();
        $barUser = User::query()
            ->where('email', 'barra@florycanela.com')
            ->firstOrFail();
        $waiterUser = User::query()
            ->where('email', '75866296@florycanela.com')
            ->firstOrFail();

        $this->assertTrue($kitchenUser->hasRole('COCINA'));
        $this->assertTrue($barUser->hasRole('COCINA'));
        $this->assertTrue($barUser->hasRole('DESPACHO'));
        $this->assertTrue($waiterUser->hasRole('MOZO'));

        Sanctum::actingAs($admin);

        $branch = Branch::query()
            ->where('is_main', true)
            ->firstOrFail();

        $this->assertSame('20616217942', $branch->ruc);
        $this->assertSame(3, PrintTerminal::query()->count());
        $this->assertDatabaseCount('station_print_assignments', 5);

        $cashTerminal = PrintTerminal::query()
            ->where('code', 'TERMINAL-CAJA')
            ->firstOrFail();
        $kitchenTerminal = PrintTerminal::query()
            ->where('code', 'TERMINAL-COCINA')
            ->firstOrFail();
        $barTerminal = PrintTerminal::query()
            ->where('code', 'TERMINAL-BARRA')
            ->firstOrFail();

        $this->assertSame($admin->id, $cashTerminal->assigned_user_id);
        $this->assertSame($kitchenUser->id, $kitchenTerminal->assigned_user_id);
        $this->assertSame($barUser->id, $barTerminal->assigned_user_id);
        $this->assertSame('Basic 200', $cashTerminal->printer_name);
        $this->assertSame('Basic 200', $kitchenTerminal->printer_name);
        $this->assertSame('Basic 200', $barTerminal->printer_name);

        $room = DiningRoom::query()
            ->where('branch_id', $branch->id)
            ->firstOrFail();
        $table = RestaurantTable::query()
            ->where('dining_room_id', $room->id)
            ->firstOrFail();

        $sessionResponse = $this->postJson('/api/v1/table-sessions', [
            'branch_id' => $branch->id,
            'dining_room_id' => $room->id,
            'restaurant_table_id' => $table->id,
            'guest_count' => 3,
            'notes' => 'Prueba de impresión automática.',
        ])->assertCreated();

        $sessionId = (int) $sessionResponse->json('data.id');

        $branchItems = collect(['COCINA', 'BARRA', 'POSTRES'])
            ->map(function (string $stationCode) use ($branch): BranchMenuItem {
                $station = PreparationStation::query()
                    ->where('branch_id', $branch->id)
                    ->where('code', $stationCode)
                    ->firstOrFail();

                return BranchMenuItem::query()
                    ->where('branch_id', $branch->id)
                    ->where('preparation_station_id', $station->id)
                    ->where('is_available', true)
                    ->firstOrFail();
            });

        $commandResponse = $this->postJson(
            "/api/v1/table-sessions/{$sessionId}/commands",
            [
                'notes' => 'Imprimir inmediatamente.',
                'items' => $branchItems
                    ->map(fn (BranchMenuItem $item): array => [
                        'branch_menu_item_id' => $item->id,
                        'quantity' => 1,
                        'notes' => 'Observación de prueba.',
                    ])
                    ->values()
                    ->all(),
            ],
        )->assertCreated();

        $ticketIds = collect(
            $commandResponse->json('data.preparation_tickets'),
        )->pluck('id');

        $this->assertCount(3, $ticketIds);
        $this->assertDatabaseCount('print_jobs', 3);

        $this->assertSame(
            2,
            PrintJob::query()
                ->where('print_terminal_id', $kitchenTerminal->id)
                ->where('job_type', PrintJob::TYPE_PREPARATION)
                ->count(),
        );
        $this->assertSame(
            1,
            PrintJob::query()
                ->where('print_terminal_id', $barTerminal->id)
                ->where('job_type', PrintJob::TYPE_PREPARATION)
                ->count(),
        );

        /* Un mozo no puede usar el token de la PC de Cocina. */
        Sanctum::actingAs($waiterUser);
        $this->withHeader(
            'X-Print-Terminal-Token',
            'FC-COCINA-LOCAL-2026',
        )->postJson('/api/v1/print-agent/jobs/claim')
            ->assertForbidden();

        $this->claimAndSend(
            $kitchenUser,
            'FC-COCINA-LOCAL-2026',
            PrintJob::TYPE_PREPARATION,
        );
        $this->claimAndSend(
            $kitchenUser,
            'FC-COCINA-LOCAL-2026',
            PrintJob::TYPE_PREPARATION,
        );

        Sanctum::actingAs($kitchenUser);
        $this->withHeader(
            'X-Print-Terminal-Token',
            'FC-COCINA-LOCAL-2026',
        )->postJson('/api/v1/print-agent/jobs/claim')
            ->assertOk()
            ->assertJsonPath('data', null);

        $this->claimAndSend(
            $barUser,
            'FC-BARRA-LOCAL-2026',
            PrintJob::TYPE_PREPARATION,
        );

        Sanctum::actingAs($admin);
        foreach ($ticketIds as $ticketId) {
            $this->postJson(
                "/api/v1/kitchen/tickets/{$ticketId}/accept",
            )->assertOk();
            $this->postJson(
                "/api/v1/kitchen/tickets/{$ticketId}/start",
            )->assertOk();
            $this->postJson(
                "/api/v1/kitchen/tickets/{$ticketId}/ready",
            )->assertOk();
        }

        $this->assertDatabaseHas('print_jobs', [
            'print_terminal_id' => $barTerminal->id,
            'job_type' => PrintJob::TYPE_DISPATCH_SUMMARY,
            'status' => PrintJob::STATUS_PENDING,
        ]);

        $this->claimAndSend(
            $barUser,
            'FC-BARRA-LOCAL-2026',
            PrintJob::TYPE_DISPATCH_SUMMARY,
        );

        Sanctum::actingAs($admin);
        foreach ($ticketIds as $ticketId) {
            $this->postJson(
                "/api/v1/dispatch/tickets/{$ticketId}/dispatch",
            )->assertOk();
            $this->postJson(
                "/api/v1/waiter/tickets/{$ticketId}/deliver",
            )->assertOk();
        }

        $billResponse = $this->postJson(
            "/api/v1/table-sessions/{$sessionId}/request-bill",
        )->assertOk();

        $total = (float) $billResponse->json('data.account.total');
        $accountId = (int) $billResponse->json('data.account.id');

        $this->assertDatabaseHas('print_jobs', [
            'print_terminal_id' => $cashTerminal->id,
            'table_session_id' => $sessionId,
            'dining_account_id' => $accountId,
            'job_type' => PrintJob::TYPE_PRE_BILL,
            'status' => PrintJob::STATUS_PENDING,
        ]);

        Sanctum::actingAs($admin);
        $preBillResponse = $this->withHeader(
            'X-Print-Terminal-Token',
            'FC-CAJA-LOCAL-2026',
        )->postJson('/api/v1/print-agent/jobs/claim')
            ->assertOk()
            ->assertJsonPath('data.job_type', PrintJob::TYPE_PRE_BILL)
            ->assertJsonPath('data.payload.title', 'PRECUENTA')
            ->assertJsonPath('data.payload.table.session_id', $sessionId);

        $this->assertEquals(
            $total,
            (float) $preBillResponse->json('data.payload.totals.total'),
        );

        $preBillJobId = (int) $preBillResponse->json('data.id');
        $preBillClaimToken = (string) $preBillResponse->json('data.claim_token');

        $this->withHeader(
            'X-Print-Terminal-Token',
            'FC-CAJA-LOCAL-2026',
        )->postJson(
            "/api/v1/print-agent/jobs/{$preBillJobId}/sent",
            ['claim_token' => $preBillClaimToken],
        )->assertOk();

        $this->postJson(
            "/api/v1/table-sessions/{$sessionId}/pre-bill/reprint",
        )->assertCreated()
            ->assertJsonPath('data.job_type', PrintJob::TYPE_PRE_BILL)
            ->assertJsonPath('data.table_session_id', $sessionId);

        $this->claimAndSend(
            $admin,
            'FC-CAJA-LOCAL-2026',
            PrintJob::TYPE_PRE_BILL,
        );

        $register = CashRegister::query()
            ->where('branch_id', $branch->id)
            ->firstOrFail();

        $cashSessionResponse = $this->postJson('/api/v1/cash-sessions/open', [
            'cash_register_id' => $register->id,
            'opening_amount' => 100,
        ])->assertCreated();

        $cashMethod = PaymentMethod::query()
            ->where('code', PaymentMethod::CASH)
            ->firstOrFail();

        $this->postJson(
            "/api/v1/table-sessions/{$sessionId}/checkout",
            [
                'cash_session_id' => (int) $cashSessionResponse->json('data.id'),
                'document_type' => DocumentSeries::TYPE_TICKET,
                'payments' => [
                    [
                        'payment_method_id' => $cashMethod->id,
                        'amount' => $total,
                        'received_amount' => $total,
                    ],
                ],
            ],
        )->assertCreated();

        $this->assertDatabaseHas('print_jobs', [
            'print_terminal_id' => $cashTerminal->id,
            'job_type' => PrintJob::TYPE_SALE_DOCUMENT,
            'status' => PrintJob::STATUS_PENDING,
        ]);

        Sanctum::actingAs($admin);
        $cashJobResponse = $this->withHeader(
            'X-Print-Terminal-Token',
            'FC-CAJA-LOCAL-2026',
        )->postJson('/api/v1/print-agent/jobs/claim')
            ->assertOk()
            ->assertJsonPath('data.job_type', PrintJob::TYPE_SALE_DOCUMENT)
            ->assertJsonPath('data.payload.issuer.ruc', '20616217942');

        $cashJobId = (int) $cashJobResponse->json('data.id');
        $claimToken = (string) $cashJobResponse->json('data.claim_token');

        $this->withHeader(
            'X-Print-Terminal-Token',
            'FC-CAJA-LOCAL-2026',
        )->postJson(
            "/api/v1/print-agent/jobs/{$cashJobId}/sent",
            ['claim_token' => $claimToken],
        )->assertOk();

        $this->assertSame(7, PrintJob::query()->count());
        $this->assertSame(
            7,
            PrintJob::query()
                ->where('status', PrintJob::STATUS_SENT)
                ->count(),
        );
    }

    private function claimAndSend(
        User $user,
        string $terminalToken,
        string $expectedType,
    ): void {
        Sanctum::actingAs($user);

        $claimResponse = $this->withHeader(
            'X-Print-Terminal-Token',
            $terminalToken,
        )->postJson('/api/v1/print-agent/jobs/claim')
            ->assertOk()
            ->assertJsonPath('data.job_type', $expectedType);

        $jobId = (int) $claimResponse->json('data.id');
        $claimToken = (string) $claimResponse->json('data.claim_token');

        $this->withHeader(
            'X-Print-Terminal-Token',
            $terminalToken,
        )->postJson(
            "/api/v1/print-agent/jobs/{$jobId}/sent",
            ['claim_token' => $claimToken],
        )->assertOk()
            ->assertJsonPath('data.status', PrintJob::STATUS_SENT);
    }
}
