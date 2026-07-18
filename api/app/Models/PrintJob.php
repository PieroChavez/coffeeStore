<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrintJob extends Model
{
    /** @use HasFactory<\Database\Factories\PrintJobFactory> */
    use HasFactory;

    public const TYPE_PREPARATION = 'PREPARATION';
    public const TYPE_DISPATCH_SUMMARY = 'DISPATCH_SUMMARY';
    public const TYPE_PRE_BILL = 'PRE_BILL';
    public const TYPE_SALE_DOCUMENT = 'SALE_DOCUMENT';
    public const TYPE_TEST = 'TEST';

    public const STATUS_PENDING = 'PENDING';
    public const STATUS_CLAIMED = 'CLAIMED';
    public const STATUS_SENT = 'SENT';
    public const STATUS_FAILED = 'FAILED';
    public const STATUS_CANCELLED = 'CANCELLED';

    protected $fillable = [
        'branch_id',
        'print_terminal_id',
        'table_session_id',
        'dining_account_id',
        'preparation_ticket_id',
        'order_command_id',
        'sale_document_id',
        'job_type',
        'status',
        'priority',
        'payload',
        'idempotency_key',
        'copies',
        'attempts',
        'max_attempts',
        'available_at',
        'claim_token',
        'claimed_at',
        'claimed_until',
        'sent_at',
        'failed_at',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'branch_id' => 'integer',
            'print_terminal_id' => 'integer',
            'table_session_id' => 'integer',
            'dining_account_id' => 'integer',
            'preparation_ticket_id' => 'integer',
            'order_command_id' => 'integer',
            'sale_document_id' => 'integer',
            'priority' => 'integer',
            'payload' => 'array',
            'copies' => 'integer',
            'attempts' => 'integer',
            'max_attempts' => 'integer',
            'available_at' => 'datetime',
            'claimed_at' => 'datetime',
            'claimed_until' => 'datetime',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function terminal(): BelongsTo
    {
        return $this->belongsTo(
            PrintTerminal::class,
            'print_terminal_id',
        );
    }

    public function tableSession(): BelongsTo
    {
        return $this->belongsTo(TableSession::class);
    }

    public function diningAccount(): BelongsTo
    {
        return $this->belongsTo(DiningAccount::class);
    }

    public function preparationTicket(): BelongsTo
    {
        return $this->belongsTo(PreparationTicket::class);
    }

    public function orderCommand(): BelongsTo
    {
        return $this->belongsTo(OrderCommand::class);
    }

    public function saleDocument(): BelongsTo
    {
        return $this->belongsTo(SaleDocument::class);
    }
}
