<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    /** @use HasFactory<\Database\Factories\OrderItemFactory> */
    use HasFactory;

    protected $fillable = [
        'table_session_id',
        'order_command_id',
        'preparation_ticket_id',
        'branch_menu_item_id',
        'menu_item_id',
        'item_code',
        'item_name',
        'unit_code',
        'quantity',
        'unit_price',
        'subtotal',
        'tax_amount',
        'total',
        'tax_rate',
        'tax_affectation_code',
        'notes',
        'status',
        'cancelled_by',
        'cancellation_reason',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'table_session_id' => 'integer',
            'order_command_id' => 'integer',
            'preparation_ticket_id' => 'integer',
            'branch_menu_item_id' => 'integer',
            'menu_item_id' => 'integer',
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'cancelled_by' => 'integer',
            'cancelled_at' => 'datetime',
        ];
    }

    public function tableSession(): BelongsTo
    {
        return $this->belongsTo(TableSession::class);
    }

    public function orderCommand(): BelongsTo
    {
        return $this->belongsTo(OrderCommand::class);
    }

    public function preparationTicket(): BelongsTo
    {
        return $this->belongsTo(PreparationTicket::class);
    }

    public function branchMenuItem(): BelongsTo
    {
        return $this->belongsTo(BranchMenuItem::class);
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
