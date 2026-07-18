<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MenuItem extends Model
{
    /** @use HasFactory<\Database\Factories\MenuItemFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'menu_category_id',
        'code',
        'name',
        'description',
        'image_path',
        'unit_code',
        'tax_affectation_code',
        'tax_rate',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'menu_category_id' => 'integer',
            'tax_rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'menu_category_id');
    }

    public function branchItems(): HasMany
    {
        return $this->hasMany(BranchMenuItem::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
