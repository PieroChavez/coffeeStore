<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PrintTerminal extends Model
{
    /** @use HasFactory<\Database\Factories\PrintTerminalFactory> */
    use HasFactory, SoftDeletes;

    public const TYPE_CASH = 'CASH';
    public const TYPE_KITCHEN = 'KITCHEN';
    public const TYPE_BAR = 'BAR';
    public const TYPE_GENERAL = 'GENERAL';

    protected $fillable = [
        'branch_id',
        'assigned_user_id',
        'code',
        'name',
        'terminal_type',
        'printer_name',
        'paper_width_mm',
        'token_hash',
        'token_hint',
        'is_default',
        'auto_print',
        'is_active',
        'last_seen_at',
        'last_ip',
        'last_user_agent',
        'settings',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'branch_id' => 'integer',
            'assigned_user_id' => 'integer',
            'paper_width_mm' => 'integer',
            'is_default' => 'boolean',
            'auto_print' => 'boolean',
            'is_active' => 'boolean',
            'last_seen_at' => 'datetime',
            'settings' => 'array',
        ];
    }

    public static function terminalTypes(): array
    {
        return [
            self::TYPE_CASH,
            self::TYPE_KITCHEN,
            self::TYPE_BAR,
            self::TYPE_GENERAL,
        ];
    }

    public static function generatePlainToken(): string
    {
        return Str::random(64);
    }

    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    public function setPlainToken(string $plainToken): void
    {
        $this->token_hash = self::hashToken($plainToken);
        $this->token_hint = '••••'.substr($plainToken, -6);
    }

    public function matchesToken(string $plainToken): bool
    {
        return hash_equals(
            (string) $this->token_hash,
            self::hashToken($plainToken),
        );
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function stationAssignments(): HasMany
    {
        return $this->hasMany(StationPrintAssignment::class);
    }

    public function printJobs(): HasMany
    {
        return $this->hasMany(PrintJob::class);
    }
}
