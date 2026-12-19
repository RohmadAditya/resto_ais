<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Reservation extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUSES = [
        'scheduled' => 'Terjadwal',
        'ongoing' => 'Berlangsung',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    protected $fillable = [
        'reservation_code',
        'customer_name',
        'customer_phone',
        'event_category',
        'event_date',
        'event_time',
        'catering_package',
        'pax_count',
        'price_per_pax',
        'total_contract_value',
        'payment_due_date',
        'status',
        'special_requests',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'payment_due_date' => 'date',
            'pax_count' => 'integer',
            'price_per_pax' => 'decimal:2',
            'total_contract_value' => 'decimal:2',
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ReservationPayment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function totalPaidIn(): float
    {
        return (float) $this->payments->whereIn('payment_type', ['dp', 'settlement'])->sum('amount');
    }

    public function totalRefunded(): float
    {
        return (float) $this->payments->where('payment_type', 'refund')->sum('amount');
    }

    public function netPaid(): float
    {
        return max(0, $this->totalPaidIn() - $this->totalRefunded());
    }

    public function remainingBalance(): float
    {
        if ($this->status === 'cancelled') {
            return 0;
        }

        return max(0, (float) $this->total_contract_value - $this->netPaid());
    }

    public function receivableStatus(): string
    {
        if ($this->totalRefunded() > 0) {
            return 'Direfund';
        }

        if ($this->status === 'cancelled') {
            return $this->netPaid() > 0 ? 'Menunggu Refund' : 'Dibatalkan';
        }

        $net = $this->netPaid();
        $contract = (float) $this->total_contract_value;

        if ($net >= $contract && $contract > 0) {
            return 'Lunas';
        }

        if ($this->payment_due_date && $this->payment_due_date->lte(today()->addDays(3))) {
            return 'Mendekati Jatuh Tempo';
        }

        return $net > 0 ? 'DP Diterima' : 'Belum DP';
    }
}
