<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkShift extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'start_time',
        'end_time',
        'late_tolerance_minutes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'late_tolerance_minutes' => 'integer',
        ];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(User::class, 'default_shift_id');
    }

    public function formattedDuration(): string
    {
        [$sh, $sm] = array_map('intval', explode(':', substr((string) $this->start_time, 0, 5)));
        [$eh, $em] = array_map('intval', explode(':', substr((string) $this->end_time, 0, 5)));

        $startMinutes = $sh * 60 + $sm;
        $endMinutes = $eh * 60 + $em;

        if ($endMinutes <= $startMinutes) {
            $endMinutes += 24 * 60;
        }

        $diff = $endMinutes - $startMinutes;
        $hours = intdiv($diff, 60);
        $mins = $diff % 60;

        return $mins > 0 ? "{$hours}j {$mins}m" : "{$hours} jam";
    }
}
