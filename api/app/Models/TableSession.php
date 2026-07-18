<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class TableSession extends Model
{
    /** @use HasFactory<\Database\Factories\TableSessionFactory> */
    use HasFactory;

    public const STATUS_OPEN = 'OPEN';
    public const STATUS_BILL_REQUESTED = 'BILL_REQUESTED';
    public const STATUS_CLOSED = 'CLOSED';
    public const STATUS_CANCELLED = 'CANCELLED';

    protected $fillable = [
        'public_id',
        'branch_id',
        'dining_room_id',
        'restaurant_table_id',
        'waiter_id',
        'guest_count',
        'status',
        'active_marker',
        'notes',
        'opened_at',
        'bill_requested_at',
        'closed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'branch_id' => 'integer',
            'dining_room_id' => 'integer',
            'restaurant_table_id' => 'integer',
            'waiter_id' => 'integer',
            'guest_count' => 'integer',
            'active_marker' => 'integer',
            'opened_at' => 'datetime',
            'bill_requested_at' => 'datetime',
            'closed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (TableSession $session): void {
            if (!$session->public_id) {
                $session->public_id = (string) Str::uuid();
            }
        });
    }

    public static function activeStatuses(): array
    {
        return [
            self::STATUS_OPEN,
            self::STATUS_BILL_REQUESTED,
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function diningRoom(): BelongsTo
    {
        return $this->belongsTo(DiningRoom::class);
    }

    public function restaurantTable(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class);
    }

    public function waiter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waiter_id');
    }

    public function commands(): HasMany
    {
        return $this->hasMany(OrderCommand::class);
    }

    public function preparationTickets(): HasMany
    {
        return $this->hasMany(PreparationTicket::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function account(): HasOne
    {
        return $this->hasOne(DiningAccount::class);
    }

    public function saleDocument(): HasOne
    {
        return $this->hasOne(SaleDocument::class);
    }
}
