<?php

namespace App\Services;

use App\Models\OrderCommand;
use App\Models\PreparationStation;
use App\Models\PreparationTicket;
use App\Models\PrintJob;
use App\Models\PrintTerminal;
use App\Models\SaleDocument;
use App\Models\StationPrintAssignment;
use App\Models\TableSession;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PrintJobService
{
    public function __construct(
        private readonly PrintPayloadBuilder $payloadBuilder,
    ) {
    }

    /**
     * @return Collection<int, PrintJob>
     */
    public function createPreparationJobsForCommand(
        OrderCommand $command,
    ): Collection {
        $tickets = PreparationTicket::query()
            ->where('order_command_id', $command->id)
            ->with([
                'station',
                'items',
                'tableSession.branch',
                'tableSession.restaurantTable',
                'tableSession.diningRoom',
                'tableSession.waiter',
                'orderCommand.creator',
            ])
            ->orderBy('id')
            ->get();

        return $tickets
            ->map(function (PreparationTicket $ticket): ?PrintJob {
                if (!$ticket->station?->prints_commands) {
                    return null;
                }

                $assignment = $this->assignmentForStation(
                    $ticket->preparation_station_id,
                );

                if (!$assignment) {
                    Log::warning('No existe una impresora asignada a la estación.', [
                        'preparation_ticket_id' => $ticket->id,
                        'preparation_station_id' => $ticket->preparation_station_id,
                    ]);

                    return null;
                }

                return PrintJob::query()->firstOrCreate(
                    [
                        'idempotency_key' => sprintf(
                            'PREPARATION:%d:%d',
                            $ticket->id,
                            $assignment->print_terminal_id,
                        ),
                    ],
                    [
                        'branch_id' => $assignment->branch_id,
                        'print_terminal_id' => $assignment->print_terminal_id,
                        'preparation_ticket_id' => $ticket->id,
                        'order_command_id' => $ticket->order_command_id,
                        'sale_document_id' => null,
                        'job_type' => PrintJob::TYPE_PREPARATION,
                        'status' => PrintJob::STATUS_PENDING,
                        'priority' => 20,
                        'payload' => $this->payloadBuilder->preparationTicket(
                            $ticket,
                            $assignment->terminal,
                        ),
                        'copies' => $assignment->copies,
                        'attempts' => 0,
                        'max_attempts' => 5,
                        'available_at' => now(),
                    ],
                );
            })
            ->filter()
            ->values();
    }

    public function createDispatchSummaryForCommandIfReady(
        int|OrderCommand $command,
    ): ?PrintJob {
        $commandId = $command instanceof OrderCommand
            ? $command->id
            : $command;

        $lockedCommand = OrderCommand::query()
            ->lockForUpdate()
            ->with('tableSession')
            ->findOrFail($commandId);

        if ($lockedCommand->status !== OrderCommand::STATUS_READY) {
            return null;
        }

        $dispatchStation = PreparationStation::query()
            ->where('branch_id', $lockedCommand->tableSession->branch_id)
            ->where('station_type', PreparationStation::TYPE_DISPATCH)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->first();

        if (!$dispatchStation) {
            Log::warning('No existe una estación de despacho activa.', [
                'order_command_id' => $lockedCommand->id,
                'branch_id' => $lockedCommand->tableSession->branch_id,
            ]);

            return null;
        }

        $assignment = $this->assignmentForStation($dispatchStation->id);

        if (!$assignment) {
            Log::warning('Despacho no tiene una terminal de impresión asignada.', [
                'order_command_id' => $lockedCommand->id,
                'preparation_station_id' => $dispatchStation->id,
            ]);

            return null;
        }

        return PrintJob::query()->firstOrCreate(
            [
                'idempotency_key' => sprintf(
                    'DISPATCH_SUMMARY:%d:%d',
                    $lockedCommand->id,
                    $assignment->print_terminal_id,
                ),
            ],
            [
                'branch_id' => $assignment->branch_id,
                'print_terminal_id' => $assignment->print_terminal_id,
                'preparation_ticket_id' => null,
                'order_command_id' => $lockedCommand->id,
                'sale_document_id' => null,
                'job_type' => PrintJob::TYPE_DISPATCH_SUMMARY,
                'status' => PrintJob::STATUS_PENDING,
                'priority' => 30,
                'payload' => $this->payloadBuilder->dispatchSummary(
                    $lockedCommand,
                    $assignment->terminal,
                ),
                'copies' => $assignment->copies,
                'attempts' => 0,
                'max_attempts' => 5,
                'available_at' => now(),
            ],
        );
    }


    public function createPreBillJob(
        TableSession $session,
        bool $forceNewCopy = false,
    ): ?PrintJob {
        $session->loadMissing('account');

        $terminal = PrintTerminal::query()
            ->where('branch_id', $session->branch_id)
            ->where('terminal_type', PrintTerminal::TYPE_CASH)
            ->where('auto_print', true)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();

        if (!$terminal) {
            Log::warning('No existe una terminal de caja activa para imprimir la precuenta.', [
                'table_session_id' => $session->id,
                'branch_id' => $session->branch_id,
            ]);

            return null;
        }

        $idempotencyKey = $forceNewCopy
            ? sprintf(
                'PRE_BILL_REPRINT:%d:%d:%s',
                $session->id,
                $terminal->id,
                Str::uuid(),
            )
            : sprintf(
                'PRE_BILL:%d:%d',
                $session->id,
                $terminal->id,
            );

        $attributes = [
            'branch_id' => $session->branch_id,
            'print_terminal_id' => $terminal->id,
            'table_session_id' => $session->id,
            'dining_account_id' => $session->account?->id,
            'preparation_ticket_id' => null,
            'order_command_id' => null,
            'sale_document_id' => null,
            'job_type' => PrintJob::TYPE_PRE_BILL,
            'status' => PrintJob::STATUS_PENDING,
            'priority' => 5,
            'payload' => $this->payloadBuilder->preBill(
                $session,
                $terminal,
            ),
            'copies' => 1,
            'attempts' => 0,
            'max_attempts' => 5,
            'available_at' => now(),
        ];

        if ($forceNewCopy) {
            return PrintJob::query()->create([
                'idempotency_key' => $idempotencyKey,
                ...$attributes,
            ]);
        }

        return PrintJob::query()->firstOrCreate(
            ['idempotency_key' => $idempotencyKey],
            $attributes,
        );
    }

    public function createSaleDocumentJob(
        SaleDocument $document,
    ): ?PrintJob {
        $terminal = PrintTerminal::query()
            ->where('branch_id', $document->branch_id)
            ->where('terminal_type', PrintTerminal::TYPE_CASH)
            ->where('auto_print', true)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();

        if (!$terminal) {
            Log::warning('No existe una terminal de caja activa para imprimir.', [
                'sale_document_id' => $document->id,
                'branch_id' => $document->branch_id,
            ]);

            return null;
        }

        return PrintJob::query()->firstOrCreate(
            [
                'idempotency_key' => sprintf(
                    'SALE_DOCUMENT:%d:%d',
                    $document->id,
                    $terminal->id,
                ),
            ],
            [
                'branch_id' => $document->branch_id,
                'print_terminal_id' => $terminal->id,
                'preparation_ticket_id' => null,
                'order_command_id' => null,
                'sale_document_id' => $document->id,
                'job_type' => PrintJob::TYPE_SALE_DOCUMENT,
                'status' => PrintJob::STATUS_PENDING,
                'priority' => 10,
                'payload' => $this->payloadBuilder->saleDocument(
                    $document,
                    $terminal,
                ),
                'copies' => 1,
                'attempts' => 0,
                'max_attempts' => 5,
                'available_at' => now(),
            ],
        );
    }

    public function createTestJob(PrintTerminal $terminal): PrintJob
    {
        return PrintJob::query()->create([
            'branch_id' => $terminal->branch_id,
            'print_terminal_id' => $terminal->id,
            'preparation_ticket_id' => null,
            'order_command_id' => null,
            'sale_document_id' => null,
            'job_type' => PrintJob::TYPE_TEST,
            'status' => PrintJob::STATUS_PENDING,
            'priority' => 1,
            'payload' => $this->payloadBuilder->test($terminal),
            'idempotency_key' => 'TEST:'.$terminal->id.':'.Str::uuid(),
            'copies' => 1,
            'attempts' => 0,
            'max_attempts' => 3,
            'available_at' => now(),
        ]);
    }

    public function claimNext(PrintTerminal $terminal): ?PrintJob
    {
        return DB::transaction(function () use ($terminal): ?PrintJob {
            $this->releaseExpiredClaims($terminal->id);

            $job = PrintJob::query()
                ->where('print_terminal_id', $terminal->id)
                ->where('status', PrintJob::STATUS_PENDING)
                ->whereColumn('attempts', '<', 'max_attempts')
                ->where(function ($query): void {
                    $query
                        ->whereNull('available_at')
                        ->orWhere('available_at', '<=', now());
                })
                ->orderBy('priority')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (!$job) {
                return null;
            }

            $job->update([
                'status' => PrintJob::STATUS_CLAIMED,
                'claim_token' => (string) Str::uuid(),
                'claimed_at' => now(),
                'claimed_until' => now()->addSeconds(
                    max(30, (int) config('printing.claim_seconds', 120)),
                ),
                'attempts' => $job->attempts + 1,
                'failed_at' => null,
            ]);

            return $job->refresh()->load('terminal');
        }, 3);
    }

    public function markSent(
        PrintTerminal $terminal,
        PrintJob $job,
        string $claimToken,
    ): PrintJob {
        return DB::transaction(function () use (
            $terminal,
            $job,
            $claimToken,
        ): PrintJob {
            $lockedJob = $this->lockedClaimedJob(
                $terminal,
                $job,
                $claimToken,
            );

            $lockedJob->update([
                'status' => PrintJob::STATUS_SENT,
                'sent_at' => now(),
                'claim_token' => null,
                'claimed_at' => null,
                'claimed_until' => null,
                'failed_at' => null,
                'last_error' => null,
            ]);

            return $lockedJob->refresh()->load('terminal');
        }, 3);
    }

    public function markFailed(
        PrintTerminal $terminal,
        PrintJob $job,
        string $claimToken,
        string $errorMessage,
    ): PrintJob {
        return DB::transaction(function () use (
            $terminal,
            $job,
            $claimToken,
            $errorMessage,
        ): PrintJob {
            $lockedJob = $this->lockedClaimedJob(
                $terminal,
                $job,
                $claimToken,
            );

            $exhausted = $lockedJob->attempts >= $lockedJob->max_attempts;

            $lockedJob->update([
                'status' => $exhausted
                    ? PrintJob::STATUS_FAILED
                    : PrintJob::STATUS_PENDING,
                'available_at' => $exhausted
                    ? null
                    : now()->addSeconds(
                        max(3, (int) config('printing.retry_seconds', 10)),
                    ),
                'claim_token' => null,
                'claimed_at' => null,
                'claimed_until' => null,
                'failed_at' => now(),
                'last_error' => mb_substr($errorMessage, 0, 2000),
            ]);

            return $lockedJob->refresh()->load('terminal');
        }, 3);
    }

    public function retry(PrintJob $job): PrintJob
    {
        return DB::transaction(function () use ($job): PrintJob {
            $lockedJob = PrintJob::query()
                ->lockForUpdate()
                ->findOrFail($job->id);

            if ($lockedJob->status === PrintJob::STATUS_SENT) {
                throw ValidationException::withMessages([
                    'print_job' => 'Un trabajo enviado no se reintenta automáticamente. Crea una reimpresión desde el comprobante.',
                ]);
            }

            if ($lockedJob->status === PrintJob::STATUS_CLAIMED) {
                throw ValidationException::withMessages([
                    'print_job' => 'El trabajo está siendo procesado por una terminal.',
                ]);
            }

            $lockedJob->update([
                'status' => PrintJob::STATUS_PENDING,
                'attempts' => 0,
                'available_at' => now(),
                'claim_token' => null,
                'claimed_at' => null,
                'claimed_until' => null,
                'sent_at' => null,
                'failed_at' => null,
                'last_error' => null,
            ]);

            return $lockedJob->refresh()->load('terminal');
        }, 3);
    }

    private function assignmentForStation(
        int $stationId,
    ): ?StationPrintAssignment {
        return StationPrintAssignment::query()
            ->where('preparation_station_id', $stationId)
            ->where('auto_print', true)
            ->where('is_active', true)
            ->whereHas('terminal', fn ($query) => $query
                ->where('auto_print', true)
                ->where('is_active', true))
            ->with('terminal')
            ->first();
    }

    private function releaseExpiredClaims(int $terminalId): void
    {
        PrintJob::query()
            ->where('print_terminal_id', $terminalId)
            ->where('status', PrintJob::STATUS_CLAIMED)
            ->whereNotNull('claimed_until')
            ->where('claimed_until', '<=', now())
            ->update([
                'status' => PrintJob::STATUS_PENDING,
                'claim_token' => null,
                'claimed_at' => null,
                'claimed_until' => null,
                'available_at' => now(),
                'last_error' => 'La terminal no confirmó el trabajo antes de vencer el bloqueo.',
                'updated_at' => now(),
            ]);
    }

    private function lockedClaimedJob(
        PrintTerminal $terminal,
        PrintJob $job,
        string $claimToken,
    ): PrintJob {
        $lockedJob = PrintJob::query()
            ->lockForUpdate()
            ->findOrFail($job->id);

        if ($lockedJob->print_terminal_id !== $terminal->id) {
            throw ValidationException::withMessages([
                'print_job' => 'El trabajo no pertenece a esta terminal.',
            ]);
        }

        if (
            $lockedJob->status !== PrintJob::STATUS_CLAIMED
            || !$lockedJob->claim_token
            || !hash_equals($lockedJob->claim_token, $claimToken)
        ) {
            throw ValidationException::withMessages([
                'claim_token' => 'El bloqueo del trabajo no es válido o ya venció.',
            ]);
        }

        return $lockedJob;
    }
}
