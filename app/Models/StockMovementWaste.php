<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovementWaste extends Model
{
    protected $table = 'stock_movements_waste';

    public const WASTE_REASONS = [
        'basi' => 'Basi / Kedaluwarsa',
        'tumpah' => 'Jatuh / Tumpah',
        'kualitas_menurun' => 'Kualitas Menurun',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'menu_item_id',
        'type',
        'quantity_change',
        'stock_before',
        'stock_after',
        'waste_reason',
        'unit_selling_price_snapshot',
        'estimated_loss_amount',
        'reference_type',
        'reference_id',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity_change' => 'integer',
            'stock_before' => 'integer',
            'stock_after' => 'integer',
            'unit_selling_price_snapshot' => 'decimal:2',
            'estimated_loss_amount' => 'decimal:2',
        ];
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function wasteReasonLabel(): string
    {
        return self::WASTE_REASONS[$this->waste_reason] ?? '-';
    }
}
