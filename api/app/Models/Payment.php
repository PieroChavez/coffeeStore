<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    /** @use HasFactory<\Database\Factories\PaymentFactory> */
    use HasFactory;

    public const STATUS_COMPLETED = 'COMPLETED';
    public const STATUS_VOIDED = 'VOIDED';
    public const STATUS_REFUNDED = 'REFUNDED';

    protected $fillable = [
        'dining_account_id',
        'cash_session_id',
        'payment_method_id',
        'received_by',
        'amount',
        'received_amount',
        'change_amount',
        'reference',
        'status',
        'paid_at',
        'voided_by',
        'void_reason',
        'voided_at',
    ];

    protected function casts(): array
    {
        return [
            'dining_account_id' => 'integer',
            'cash_session_id' => 'integer',
            'payment_method_id' => 'integer',
            'received_by' => 'integer',
            'amount' => 'decimal:2',
            'received_amount' => 'decimal:2',
            'change_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'voided_by' => 'integer',
            'voided_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(
            DiningAccount::class,
            'dining_account_id',
        );
    }

    public function cashSession(): BelongsTo
    {
        return $this->belongsTo(CashSession::class);
    }

    public function method(): BelongsTo
    {
        return $this->belongsTo(
            PaymentMethod::class,
            'payment_method_id',
        );
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
