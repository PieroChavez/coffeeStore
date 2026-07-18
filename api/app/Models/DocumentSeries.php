<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentSeries extends Model
{
    /** @use HasFactory<\Database\Factories\DocumentSeriesFactory> */
    use HasFactory;

    protected $table = 'document_series';

    public const TYPE_TICKET = 'TICKET';
    public const TYPE_BOLETA = 'BOLETA';
    public const TYPE_FACTURA = 'FACTURA';

    protected $fillable = [
        'branch_id',
        'document_type',
        'series',
        'current_number',
        'padding',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'branch_id' => 'integer',
            'current_number' => 'integer',
            'padding' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function documentTypes(): array
    {
        return [
            self::TYPE_TICKET,
            self::TYPE_BOLETA,
            self::TYPE_FACTURA,
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(SaleDocument::class);
    }
}
