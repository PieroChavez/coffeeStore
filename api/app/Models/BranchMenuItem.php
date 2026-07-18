<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BranchMenuItem extends Model
{
    /** @use HasFactory<\Database\Factories\BranchMenuItemFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'branch_id',
        'menu_item_id',
        'preparation_station_id',
        'sale_price',
        'is_available',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'branch_id' => 'integer',
            'menu_item_id' => 'integer',
            'preparation_station_id' => 'integer',
            'sale_price' => 'decimal:2',
            'is_available' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }

    public function preparationStation(): BelongsTo
    {
        return $this->belongsTo(PreparationStation::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
