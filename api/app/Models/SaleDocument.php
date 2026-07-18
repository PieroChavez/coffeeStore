<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleDocument extends Model
{
    /** @use HasFactory<\Database\Factories\SaleDocumentFactory> */
    use HasFactory;

    public const STATUS_ISSUED = 'ISSUED';
    public const STATUS_VOIDED = 'VOIDED';

    protected $fillable = [
        'dining_account_id',
        'table_session_id',
        'branch_id',
        'customer_id',
        'document_series_id',
        'issued_by',
        'document_type',
        'series',
        'number',
        'full_number',
        'issued_at',
        'currency_code',
        'customer_document_type',
        'customer_document_number',
        'customer_name',
        'customer_address',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'total',
        'status',
        'sunat_status',
        'sunat_response',
        'voided_by',
        'void_reason',
        'voided_at',
    ];

    protected function casts(): array
    {
        return [
            'dining_account_id' => 'integer',
            'table_session_id' => 'integer',
            'branch_id' => 'integer',
            'customer_id' => 'integer',
            'document_series_id' => 'integer',
            'issued_by' => 'integer',
            'number' => 'integer',
            'issued_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'sunat_response' => 'array',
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

    public function tableSession(): BelongsTo
    {
        return $this->belongsTo(TableSession::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function documentSeries(): BelongsTo
    {
        return $this->belongsTo(DocumentSeries::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleDocumentItem::class);
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}
