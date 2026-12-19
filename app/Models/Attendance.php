<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory;

    public const STATUSES = [
        'on_time' => 'Tepat Waktu',
        'late' => 'Terlambat',
        'excused' => 'Izin',
        'sick' => 'Sakit',
        'alpha' => 'Alpha',
    ];

    protected $fillable = [
        'employee_id',
        'attendance_date',
        'shift_id',
        'shift_name_snapshot',
        'shift_start_snapshot',
        'shift_end_snapshot',
        'clock_in_at',
        'clock_out_at',
        'work_duration_minutes',
        'clock_in_lat',
        'clock_in_lng',
        'distance_meters',
        'selfie_path',
        'status',
        'approved_overtime_hours',
        'overtime_notes',
        'overtime_approved_by',
        'correction_notes',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'clock_in_at' => 'datetime',
            'clock_out_at' => 'datetime',
            'work_duration_minutes' => 'integer',
            'clock_in_lat' => 'decimal:7',
            'clock_in_lng' => 'decimal:7',
            'distance_meters' => 'integer',
            'approved_overtime_hours' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(WorkShift::class, 'shift_id');
    }

    public function overtimeApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'overtime_approved_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function formattedDuration(): string
    {
        if ($this->work_duration_minutes <= 0) {
            return '-';
        }
        $hours = intdiv($this->work_duration_minutes, 60);
        $mins = $this->work_duration_minutes % 60;

        return "{$hours}j {$mins}m";
    }
}
