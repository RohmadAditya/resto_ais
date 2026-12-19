<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\RestaurantSetting;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return (int) round($earthRadius * $c);
    }

    public function clockIn(
        User $employee,
        int $shiftId,
        float $lat,
        float $lng,
        string $selfieBase64
    ): Attendance {
        $shift = WorkShift::where('id', $shiftId)->where('is_active', true)->first();
        if (! $shift) {
            throw ValidationException::withMessages(['shift_id' => 'Shift kerja tidak valid atau nonaktif.']);
        }

        $setting = RestaurantSetting::current();
        $distance = null;

        if ($setting->latitude !== null && $setting->longitude !== null) {
            $distance = $this->haversineMeters(
                $lat,
                $lng,
                (float) $setting->latitude,
                (float) $setting->longitude
            );

            if ($distance > $setting->geofence_radius_meters) {
                throw ValidationException::withMessages([
                    'location' => "Posisi Anda berada {$distance}m dari restoran (batas toleransi {$setting->geofence_radius_meters}m).",
                ]);
            }
        }

        $selfiePath = $this->storeSelfie($selfieBase64, $employee->id);
        $now = now();
        $today = $now->format('Y-m-d');

        $shiftStart = Carbon::parse("{$today} {$shift->start_time}");
        $lateThreshold = $shiftStart->copy()->addMinutes($shift->late_tolerance_minutes);
        $status = $now->gt($lateThreshold) ? 'late' : 'on_time';

        $alreadyClockedIn = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $today)
            ->exists();

        if ($alreadyClockedIn) {
            throw ValidationException::withMessages([
                'shift_id' => 'Anda sudah melakukan Clock-In hari ini. Maksimal 1 shift per hari; jam tambahan dicatat sebagai lembur manual.',
            ]);
        }

        try {
            $attendance = Attendance::create([
                'employee_id' => $employee->id,
                'attendance_date' => $today,
                'shift_id' => $shift->id,
                'shift_name_snapshot' => $shift->name,
                'shift_start_snapshot' => $shift->start_time,
                'shift_end_snapshot' => $shift->end_time,
                'clock_in_at' => $now,
                'clock_in_lat' => $lat,
                'clock_in_lng' => $lng,
                'distance_meters' => $distance,
                'selfie_path' => $selfiePath,
                'status' => $status,
            ]);
        } catch (QueryException) {
            throw ValidationException::withMessages([
                'shift_id' => 'Anda sudah melakukan Clock-In hari ini. Maksimal 1 shift per hari.',
            ]);
        }

        AuditLog::record('attendance_clock_in', $attendance, null, [
            'shift' => $shift->name,
            'status' => $status,
            'distance_meters' => $distance,
        ]);

        return $attendance;
    }

    public function clockOut(Attendance $attendance): Attendance
    {
        if ($attendance->clock_out_at !== null) {
            throw ValidationException::withMessages(['clock_out' => 'Anda sudah melakukan Clock-Out untuk shift ini.']);
        }

        $now = now();
        $duration = $attendance->clock_in_at
            ? (int) $attendance->clock_in_at->diffInMinutes($now)
            : 0;

        $attendance->update([
            'clock_out_at' => $now,
            'work_duration_minutes' => max(0, $duration),
        ]);

        AuditLog::record('attendance_clock_out', $attendance, null, [
            'work_duration_minutes' => $attendance->work_duration_minutes,
        ]);

        return $attendance;
    }

    private function storeSelfie(string $base64, int $employeeId): string
    {
        if (! preg_match('/^data:image\/(\w+);base64,/', $base64, $matches)) {
            throw ValidationException::withMessages(['selfie' => 'Format swafoto tidak valid. Gunakan kamera langsung.']);
        }

        $ext = strtolower($matches[1]) === 'png' ? 'png' : 'jpg';
        $data = base64_decode(substr($base64, strpos($base64, ',') + 1), true);
        if ($data === false) {
            throw ValidationException::withMessages(['selfie' => 'Data swafoto gagal didekode.']);
        }

        $filename = "attendance-selfies/{$employeeId}-".now()->format('Ymd-His').'-'.Str::random(4).".{$ext}";
        Storage::disk('public')->put($filename, $data);

        return $filename;
    }
}
