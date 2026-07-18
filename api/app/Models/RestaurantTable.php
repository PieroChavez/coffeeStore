<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class RestaurantTable extends Model
{
    /** @use HasFactory<\Database\Factories\RestaurantTableFactory> */
    use HasFactory, SoftDeletes;

    public const SHAPE_SQUARE = 'SQUARE';
    public const SHAPE_ROUND = 'ROUND';
    public const SHAPE_RECTANGULAR = 'RECTANGULAR';

    protected $fillable = [
        'dining_room_id',
        'code',
        'name',
        'capacity',
        'shape',
        'sort_order',
        'public_token',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'dining_room_id' => 'integer',
            'capacity' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (RestaurantTable $table): void {
            if (!$table->public_token) {
                $table->public_token = (string) Str::uuid();
            }
        });
    }

    public function diningRoom(): BelongsTo
    {
        return $this->belongsTo(DiningRoom::class);
    }

    public function tableSessions(): HasMany
    {
        return $this->hasMany(TableSession::class);
    }

    public function activeSession(): HasOne
    {
        return $this->hasOne(TableSession::class)
            ->where('active_marker', 1);
    }
}
