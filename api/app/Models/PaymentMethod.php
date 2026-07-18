<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaymentMethod extends Model
{
    /** @use HasFactory<\Database\Factories\PaymentMethodFactory> */
    use HasFactory, SoftDeletes;

    public const CASH = 'EFECTIVO';
    public const YAPE = 'YAPE';
    public const PLIN = 'PLIN';
    public const CARD = 'TARJETA';
    public const TRANSFER = 'TRANSFERENCIA';

    protected $fillable = [
        'code',
        'name',
        'requires_reference',
        'allows_change',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'requires_reference' => 'boolean',
            'allows_change' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
