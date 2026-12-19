<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PayrollComponent extends Model
{
    use HasFactory, SoftDeletes;

    public const TYPES = [
        'addition' => 'Penambah (Tunjangan/Bonus)',
        'deduction' => 'Pengurang (Potongan)',
    ];

    public const SCHEMES = [
        'fixed_monthly' => 'Tetap Bulanan',
        'per_present_day' => 'Per Hari Hadir',
        'per_overtime_hour' => 'Per Jam Lembur Disetujui',
        'per_late_count' => 'Per Kejadian Terlambat',
        'per_alpha_day' => 'Per Hari Alpha',
    ];

    protected $fillable = [
        'name',
        'type',
        'calculation_scheme',
        'default_amount',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function schemeLabel(): string
    {
        return self::SCHEMES[$this->calculation_scheme] ?? $this->calculation_scheme;
    }
}
