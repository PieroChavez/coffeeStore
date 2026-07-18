<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleDocumentItem extends Model
{
    /** @use HasFactory<\Database\Factories\SaleDocumentItemFactory> */
    use HasFactory;

    protected $fillable = [
        'sale_document_id',
        'menu_item_id',
        'item_code',
        'description',
        'unit_code',
        'quantity',
        'unit_price',
        'subtotal',
        'tax_amount',
        'total',
        'tax_rate',
        'tax_affectation_code',
    ];

    protected function casts(): array
    {
        return [
            'sale_document_id' => 'integer',
            'menu_item_id' => 'integer',
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'tax_rate' => 'decimal:2',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(
            SaleDocument::class,
            'sale_document_id',
        );
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }
}
