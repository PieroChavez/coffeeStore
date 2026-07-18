<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchMenuItem;
use App\Models\CashRegister;
use App\Models\DiningRoom;
use App\Models\DocumentSeries;
use App\Models\PaymentMethod;
use App\Models\PreparationStation;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OperationalFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_restaurant_operational_flow(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()
            ->where('username', 'admin')
            ->firstOrFail();

        Sanctum::actingAs($user);

        $branch = Branch::query()
            ->where('is_main', true)
            ->firstOrFail();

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
            'notes' => 'Prueba automatizada.',
        ])->assertCreated();

        $sessionId = (int) $sessionResponse->json('data.id');

        $this->postJson('/api/v1/table-sessions', [
            'branch_id' => $branch->id,
            'dining_room_id' => $room->id,
            'restaurant_table_id' => $table->id,
            'guest_count' => 2,
        ])->assertUnprocessable();

        $stationCodes = ['COCINA', 'BARRA', 'POSTRES'];

        $branchItems = collect($stationCodes)->map(function (string $code) use ($branch) {
            $station = PreparationStation::query()
                ->where('branch_id', $branch->id)
                ->where('code', $code)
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
                'notes' => 'Comanda de prueba.',
                'items' => $branchItems
                    ->map(fn (BranchMenuItem $item): array => [
                        'branch_menu_item_id' => $item->id,
                        'quantity' => 1,
                        'notes' => null,
                    ])
                    ->values()
                    ->all(),
            ],
        )->assertCreated();

        $ticketIds = collect(
            $commandResponse->json('data.preparation_tickets'),
        )->pluck('id');

        $this->assertCount(3, $ticketIds);

        $this->postJson(
            "/api/v1/table-sessions/{$sessionId}/request-bill",
        )->assertUnprocessable();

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

        $register = CashRegister::query()
            ->where('branch_id', $branch->id)
            ->firstOrFail();

        $cashSessionResponse = $this->postJson('/api/v1/cash-sessions/open', [
            'cash_register_id' => $register->id,
            'opening_amount' => 100,
        ])->assertCreated();

        $cashSessionId = (int) $cashSessionResponse->json('data.id');

        $cashMethod = PaymentMethod::query()
            ->where('code', PaymentMethod::CASH)
            ->firstOrFail();

        $documentResponse = $this->postJson(
            "/api/v1/table-sessions/{$sessionId}/checkout",
            [
                'cash_session_id' => $cashSessionId,
                'document_type' => DocumentSeries::TYPE_TICKET,
                'payments' => [
                    [
                        'payment_method_id' => $cashMethod->id,
                        'amount' => $total,
                        'received_amount' => $total + 10,
                    ],
                ],
            ],
        )->assertCreated();

        $documentResponse
            ->assertJsonPath('data.document_type', 'TICKET')
            ->assertJsonPath('data.series', 'T001')
            ->assertJsonPath('data.number', 1)
            ->assertJsonPath('data.status', 'ISSUED');

        $this->assertDatabaseHas('table_sessions', [
            'id' => $sessionId,
            'status' => TableSession::STATUS_CLOSED,
            'active_marker' => null,
        ]);

        $this->assertDatabaseHas('payments', [
            'cash_session_id' => $cashSessionId,
            'payment_method_id' => $cashMethod->id,
            'status' => 'COMPLETED',
        ]);

        $this->assertDatabaseHas('sale_documents', [
            'table_session_id' => $sessionId,
            'document_type' => 'TICKET',
            'series' => 'T001',
            'number' => 1,
            'status' => 'ISSUED',
        ]);
    }
}
