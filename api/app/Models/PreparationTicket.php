<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PreparationTicket extends Model
{
    /** @use HasFactory<\Database\Factories\PreparationTicketFactory> */
    use HasFactory;

    public const STATUS_RECEIVED = 'RECEIVED';
    public const STATUS_ACCEPTED = 'ACCEPTED';
    public const STATUS_PREPARING = 'PREPARING';
    public const STATUS_READY = 'READY';
    public const STATUS_DISPATCHED = 'DISPATCHED';
    public const STATUS_DELIVERED = 'DELIVERED';
    public const STATUS_CANCELLED = 'CANCELLED';

    protected $fillable = [
        'order_command_id',
        'table_session_id',
        'preparation_station_id',
        'status',
        'accepted_by',
        'started_by',
        'ready_by',
        'dispatched_by',
        'delivered_by',
        'received_at',
        'accepted_at',
        'started_at',
        'ready_at',
        'dispatched_at',
        'delivered_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'order_command_id' => 'integer',
            'table_session_id' => 'integer',
            'preparation_station_id' => 'integer',
            'accepted_by' => 'integer',
            'started_by' => 'integer',
            'ready_by' => 'integer',
            'dispatched_by' => 'integer',
            'delivered_by' => 'integer',
            'received_at' => 'datetime',
            'accepted_at' => 'datetime',
            'started_at' => 'datetime',
            'ready_at' => 'datetime',
            'dispatched_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function orderCommand(): BelongsTo
    {
        return $this->belongsTo(OrderCommand::class);
    }

    public function tableSession(): BelongsTo
    {
        return $this->belongsTo(TableSession::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(
            PreparationStation::class,
            'preparation_station_id',
        );
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function acceptedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accepted_by');
    }

    public function startedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    public function readyBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ready_by');
    }

    public function dispatchedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispatched_by');
    }

    public function deliveredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }
}
