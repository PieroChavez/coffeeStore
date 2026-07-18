<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StationPrintAssignment extends Model
{
    /** @use HasFactory<\Database\Factories\StationPrintAssignmentFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'branch_id',
        'preparation_station_id',
        'print_terminal_id',
        'copies',
        'auto_print',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'branch_id' => 'integer',
            'preparation_station_id' => 'integer',
            'print_terminal_id' => 'integer',
            'copies' => 'integer',
            'auto_print' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(
            PreparationStation::class,
            'preparation_station_id',
        );
    }

    public function terminal(): BelongsTo
    {
        return $this->belongsTo(
            PrintTerminal::class,
            'print_terminal_id',
        );
    }
}
