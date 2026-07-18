<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    /** @use HasFactory<\Database\Factories\CustomerFactory> */
    use HasFactory, SoftDeletes;

    public const DOCUMENT_NONE = 'NONE';
    public const DOCUMENT_DNI = 'DNI';
    public const DOCUMENT_RUC = 'RUC';
    public const DOCUMENT_CE = 'CE';
    public const DOCUMENT_PASSPORT = 'PASSPORT';

    protected $fillable = [
        'document_type',
        'document_number',
        'name',
        'trade_name',
        'address',
        'phone',
        'email',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public static function documentTypes(): array
    {
        return [
            self::DOCUMENT_NONE,
            self::DOCUMENT_DNI,
            self::DOCUMENT_RUC,
            self::DOCUMENT_CE,
            self::DOCUMENT_PASSPORT,
        ];
    }

    public function diningAccounts(): HasMany
    {
        return $this->hasMany(DiningAccount::class);
    }

    public function saleDocuments(): HasMany
    {
        return $this->hasMany(SaleDocument::class);
    }
}
