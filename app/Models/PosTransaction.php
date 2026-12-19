<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PosTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_code',
        'payment_method_id',
        'payment_method_name_snapshot',
        'subtotal',
        'pb1_rate_snapshot',
        'pb1_amount',
        'grand_total',
        'cash_received',
        'change_amount',
        'payment_reference',
        'status',
        'void_reason',
        'voided_by',
        'voided_at',
        'cashier_id',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'pb1_rate_snapshot' => 'decimal:2',
            'pb1_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'cash_received' => 'decimal:2',
            'change_amount' => 'decimal:2',
            'voided_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PosTransactionItem::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}
