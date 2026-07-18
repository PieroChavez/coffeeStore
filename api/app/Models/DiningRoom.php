<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DiningRoom extends Model
{
    /** @use HasFactory<\Database\Factories\DiningRoomFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'branch_id',
        'code',
        'name',
        'description',
        'floor',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'branch_id' => 'integer',
            'floor' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function restaurantTables(): HasMany
    {
        return $this
            ->hasMany(RestaurantTable::class)
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    public function tableSessions(): HasMany
    {
        return $this->hasMany(TableSession::class);
    }
}
