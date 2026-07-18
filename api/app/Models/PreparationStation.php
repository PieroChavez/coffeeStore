<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PreparationStation extends Model
{
    /** @use HasFactory<\Database\Factories\PreparationStationFactory> */
    use HasFactory, SoftDeletes;

    public const TYPE_KITCHEN = 'KITCHEN';
    public const TYPE_BAR = 'BAR';
    public const TYPE_COFFEE = 'COFFEE';
    public const TYPE_DESSERT = 'DESSERT';
    public const TYPE_GRILL = 'GRILL';
    public const TYPE_FRYER = 'FRYER';
    public const TYPE_COLD_KITCHEN = 'COLD_KITCHEN';
    public const TYPE_DISPATCH = 'DISPATCH';
    public const TYPE_OTHER = 'OTHER';

    protected $fillable = [
        'branch_id',
        'code',
        'name',
        'station_type',
        'description',
        'kds_enabled',
        'prints_commands',
        'requires_acceptance',
        'target_minutes',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'branch_id' => 'integer',
            'kds_enabled' => 'boolean',
            'prints_commands' => 'boolean',
            'requires_acceptance' => 'boolean',
            'target_minutes' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function stationTypes(): array
    {
        return [
            self::TYPE_KITCHEN,
            self::TYPE_BAR,
            self::TYPE_COFFEE,
            self::TYPE_DESSERT,
            self::TYPE_GRILL,
            self::TYPE_FRYER,
            self::TYPE_COLD_KITCHEN,
            self::TYPE_DISPATCH,
            self::TYPE_OTHER,
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function branchMenuItems(): HasMany
    {
        return $this->hasMany(BranchMenuItem::class);
    }

    public function preparationTickets(): HasMany
    {
        return $this->hasMany(PreparationTicket::class);
    }
}
