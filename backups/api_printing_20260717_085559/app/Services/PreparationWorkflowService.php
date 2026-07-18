<?php

namespace App\Services;

use App\Models\OrderCommand;
use App\Models\PreparationTicket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PreparationWorkflowService
{
    public function __construct(
        private readonly PrintJobService $printJobService,
    ) {
    }

    public function accept(
        PreparationTicket $ticket,
        User $user,
    ): PreparationTicket {
        return $this->transition(
            $ticket,
            PreparationTicket::STATUS_RECEIVED,
            PreparationTicket::STATUS_ACCEPTED,
            [
                'accepted_by' => $user->id,
                'accepted_at' => now(),
            ],
        );
    }

    public function start(
        PreparationTicket $ticket,
        User $user,
    ): PreparationTicket {
        return $this->transition(
            $ticket,
            PreparationTicket::STATUS_ACCEPTED,
            PreparationTicket::STATUS_PREPARING,
            [
                'started_by' => $user->id,
                'started_at' => now(),
            ],
        );
    }

    public function ready(
        PreparationTicket $ticket,
        User $user,
    ): PreparationTicket {
        return $this->transition(
            $ticket,
            PreparationTicket::STATUS_PREPARING,
            PreparationTicket::STATUS_READY,
            [
                'ready_by' => $user->id,
                'ready_at' => now(),
            ],
            createDispatchSummary: true,
        );
    }

    public function dispatch(
        PreparationTicket $ticket,
        User $user,
    ): PreparationTicket {
        return $this->transition(
            $ticket,
            PreparationTicket::STATUS_READY,
            PreparationTicket::STATUS_DISPATCHED,
            [
                'dispatched_by' => $user->id,
                'dispatched_at' => now(),
            ],
        );
    }

    public function deliver(
        PreparationTicket $ticket,
        User $user,
    ): PreparationTicket {
        $ticket->loadMissing('tableSession:id,waiter_id');

        if (
            $ticket->tableSession->waiter_id !== $user->id &&
            !$user->can('dispatch.manage')
        ) {
            throw ValidationException::withMessages([
                'ticket' => 'Solo el mozo responsable o un usuario de despacho autorizado puede entregar este pedido a la mesa.',
            ]);
        }

        return $this->transition(
            $ticket,
            PreparationTicket::STATUS_DISPATCHED,
            PreparationTicket::STATUS_DELIVERED,
            [
                'delivered_by' => $user->id,
                'delivered_at' => now(),
            ],
        );
    }

    private function transition(
        PreparationTicket $ticket,
        string $expectedStatus,
        string $newStatus,
        array $timestampsAndUsers,
        bool $createDispatchSummary = false,
    ): PreparationTicket {
        return DB::transaction(function () use (
            $ticket,
            $expectedStatus,
            $newStatus,
            $timestampsAndUsers,
            $createDispatchSummary,
        ): PreparationTicket {
            $lockedTicket = PreparationTicket::query()
                ->lockForUpdate()
                ->findOrFail($ticket->id);

            if ($lockedTicket->status !== $expectedStatus) {
                throw ValidationException::withMessages([
                    'ticket' => "El ticket debe estar en estado {$expectedStatus} para pasar a {$newStatus}.",
                ]);
            }

            $lockedTicket->update([
                'status' => $newStatus,
                ...$timestampsAndUsers,
            ]);

            $lockedTicket->items()
                ->where('status', '!=', PreparationTicket::STATUS_CANCELLED)
                ->update([
                    'status' => $newStatus,
                    'updated_at' => now(),
                ]);

            $this->synchronizeCommandStatus(
                $lockedTicket->order_command_id,
            );

            if ($createDispatchSummary) {
                $this->printJobService
                    ->createDispatchSummaryForCommandIfReady(
                        $lockedTicket->order_command_id,
                    );
            }

            return $lockedTicket->refresh()->load([
                'station:id,branch_id,code,name,station_type,target_minutes',
                'tableSession.restaurantTable:id,dining_room_id,code,name',
                'tableSession.diningRoom:id,branch_id,code,name',
                'tableSession.waiter:id,name,username',
                'orderCommand.creator:id,name,username',
                'items',
            ]);
        }, 3);
    }

    private function synchronizeCommandStatus(int $commandId): void
    {
        $command = OrderCommand::query()
            ->lockForUpdate()
            ->findOrFail($commandId);

        $statuses = $command
            ->preparationTickets()
            ->pluck('status');

        if ($statuses->every(
            fn (string $status): bool => $status === PreparationTicket::STATUS_CANCELLED,
        )) {
            $status = OrderCommand::STATUS_CANCELLED;
        } elseif ($statuses->every(
            fn (string $status): bool => in_array(
                $status,
                [
                    PreparationTicket::STATUS_DELIVERED,
                    PreparationTicket::STATUS_CANCELLED,
                ],
                true,
            ),
        )) {
            $status = OrderCommand::STATUS_DELIVERED;
        } elseif ($statuses->every(
            fn (string $status): bool => in_array(
                $status,
                [
                    PreparationTicket::STATUS_READY,
                    PreparationTicket::STATUS_DISPATCHED,
                    PreparationTicket::STATUS_DELIVERED,
                    PreparationTicket::STATUS_CANCELLED,
                ],
                true,
            ),
        )) {
            $status = OrderCommand::STATUS_READY;
        } elseif ($statuses->contains(
            fn (string $status): bool => in_array(
                $status,
                [
                    PreparationTicket::STATUS_ACCEPTED,
                    PreparationTicket::STATUS_PREPARING,
                    PreparationTicket::STATUS_READY,
                    PreparationTicket::STATUS_DISPATCHED,
                    PreparationTicket::STATUS_DELIVERED,
                ],
                true,
            ),
        )) {
            $status = OrderCommand::STATUS_IN_PROGRESS;
        } else {
            $status = OrderCommand::STATUS_SENT;
        }

        $command->update(['status' => $status]);
    }
}
