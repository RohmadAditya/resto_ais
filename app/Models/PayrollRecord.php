<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollRecord extends Model
{
    use HasFactory;

    protected $table = 'payrolls_records';

    protected $fillable = [
        'employee_id',
        'period_month',
        'period_year',
        'base_salary',
        'present_days',
        'late_count',
        'alpha_count',
        'approved_overtime_hours',
        'total_additions',
        'total_deductions',
        'adjustment_amount',
        'adjustment_notes',
        'net_salary',
        'details_breakdown',
        'status',
        'finalized_by',
        'finalized_at',
    ];

    protected function casts(): array
    {
        return [
            'period_month' => 'integer',
            'period_year' => 'integer',
            'base_salary' => 'decimal:2',
            'present_days' => 'integer',
            'late_count' => 'integer',
            'alpha_count' => 'integer',
            'approved_overtime_hours' => 'decimal:2',
            'total_additions' => 'decimal:2',
            'total_deductions' => 'decimal:2',
            'adjustment_amount' => 'decimal:2',
            'net_salary' => 'decimal:2',
            'details_breakdown' => 'array',
            'finalized_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function periodLabel(): string
    {
        return \Illuminate\Support\Carbon::create($this->period_year, $this->period_month, 1)->translatedFormat('F Y');
    }
}
