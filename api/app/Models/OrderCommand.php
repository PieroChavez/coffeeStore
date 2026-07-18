<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderCommand extends Model
{
    /** @use HasFactory<\Database\Factories\OrderCommandFactory> */
    use HasFactory;

    public const STATUS_SENT = 'SENT';
    public const STATUS_IN_PROGRESS = 'IN_PROGRESS';
    public const STATUS_READY = 'READY';
    public const STATUS_DELIVERED = 'DELIVERED';
    public const STATUS_CANCELLED = 'CANCELLED';

    protected $fillable = [
        'table_session_id',
        'created_by',
        'command_number',
        'status',
        'notes',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'table_session_id' => 'integer',
            'created_by' => 'integer',
            'command_number' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    public function tableSession(): BelongsTo
    {
        return $this->belongsTo(TableSession::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function preparationTickets(): HasMany
    {
        return $this->hasMany(PreparationTicket::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
