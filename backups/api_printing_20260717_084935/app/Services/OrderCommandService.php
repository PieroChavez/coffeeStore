<?php

namespace App\Services;

use App\Models\BranchMenuItem;
use App\Models\DiningAccount;
use App\Models\OrderCommand;
use App\Models\OrderItem;
use App\Models\PreparationTicket;
use App\Models\TableSession;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderCommandService
{
    public function __construct(
        private readonly TaxCalculatorService $taxCalculator,
        private readonly DiningAccountService $accountService,
        private readonly PrintJobService $printJobService,
    ) {
    }

    public function create(
        TableSession $session,
        array $data,
        User $user,
    ): OrderCommand {
        return DB::transaction(function () use ($session, $data, $user): OrderCommand {
            $lockedSession = TableSession::query()
                ->lockForUpdate()
                ->findOrFail($session->id);

            if ($lockedSession->status !== TableSession::STATUS_OPEN) {
                throw ValidationException::withMessages([
                    'table_session' => 'Solo puedes agregar productos a una atención abierta.',
                ]);
            }

            $requestedItems = collect($data['items']);
            $ids = $requestedItems
                ->pluck('branch_menu_item_id')
                ->map(fn (mixed $id): int => (int) $id)
                ->values();

            $branchItems = BranchMenuItem::query()
                ->whereIn('id', $ids)
                ->where('branch_id', $lockedSession->branch_id)
                ->where('is_active', true)
                ->where('is_available', true)
                ->with([
                    'menuItem',
                    'preparationStation',
                ])
                ->get()
                ->keyBy('id');

            if ($branchItems->count() !== $ids->unique()->count()) {
                throw ValidationException::withMessages([
                    'items' => 'Uno o más productos no existen, no están disponibles o no pertenecen a la sucursal.',
                ]);
            }

            foreach ($branchItems as $branchItem) {
                if (
                    !$branchItem->menuItem->is_active ||
                    !$branchItem->preparationStation->is_active ||
                    $branchItem->preparationStation->branch_id !== $lockedSession->branch_id
                ) {
                    throw ValidationException::withMessages([
                        'items' => "El producto {$branchItem->menuItem->name} no está disponible para esta operación.",
                    ]);
                }
            }

            $nextNumber = ((int) OrderCommand::query()
                ->where('table_session_id', $lockedSession->id)
                ->max('command_number')) + 1;

            $command = OrderCommand::query()->create([
                'table_session_id' => $lockedSession->id,
                'created_by' => $user->id,
                'command_number' => $nextNumber,
                'status' => OrderCommand::STATUS_SENT,
                'notes' => $data['notes'] ?? null,
                'sent_at' => now(),
            ]);

            /** @var Collection<int, Collection<int, array<string, mixed>>> $itemsByStation */
            $itemsByStation = $requestedItems->groupBy(function (array $line) use ($branchItems): int {
                return $branchItems
                    ->get((int) $line['branch_menu_item_id'])
                    ->preparation_station_id;
            });

            foreach ($itemsByStation as $stationId => $lines) {
                $ticket = PreparationTicket::query()->create([
                    'order_command_id' => $command->id,
                    'table_session_id' => $lockedSession->id,
                    'preparation_station_id' => (int) $stationId,
                    'status' => PreparationTicket::STATUS_RECEIVED,
                    'received_at' => now(),
                ]);

                foreach ($lines as $line) {
                    $branchItem = $branchItems->get(
                        (int) $line['branch_menu_item_id'],
                    );

                    $quantity = (float) $line['quantity'];
                    $unitPrice = (float) $branchItem->sale_price;
                    $taxRate = (float) $branchItem->menuItem->tax_rate;

                    $amounts = $this->taxCalculator->calculateInclusive(
                        $unitPrice,
                        $quantity,
                        $taxRate,
                    );

                    OrderItem::query()->create([
                        'table_session_id' => $lockedSession->id,
                        'order_command_id' => $command->id,
                        'preparation_ticket_id' => $ticket->id,
                        'branch_menu_item_id' => $branchItem->id,
                        'menu_item_id' => $branchItem->menu_item_id,
                        'item_code' => $branchItem->menuItem->code,
                        'item_name' => $branchItem->menuItem->name,
                        'unit_code' => $branchItem->menuItem->unit_code,
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'subtotal' => $amounts['subtotal'],
                        'tax_amount' => $amounts['tax_amount'],
                        'total' => $amounts['total'],
                        'tax_rate' => $taxRate,
                        'tax_affectation_code' => $branchItem->menuItem->tax_affectation_code,
                        'notes' => $line['notes'] ?? null,
                        'status' => PreparationTicket::STATUS_RECEIVED,
                    ]);
                }
            }

            $account = DiningAccount::query()
                ->lockForUpdate()
                ->where('table_session_id', $lockedSession->id)
                ->firstOrFail();

            $this->accountService->recalculate($account);

            /*
             * Los trabajos quedan en PENDING dentro de la misma transacción.
             * Cada PC los recogerá mediante el agente de impresión.
             */
            $this->printJobService->createPreparationJobsForCommand($command);

            return $command->load([
                'creator:id,name,username',
                'items',
                'preparationTickets.station:id,branch_id,code,name,station_type,target_minutes',
                'preparationTickets.items',
            ]);
        }, 3);
    }
}
