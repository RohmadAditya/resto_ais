<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\RestaurantSetting;
use App\Models\WorkShift;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $shifts = WorkShift::where('is_active', true)->orderBy('start_time')->get();
        $setting = RestaurantSetting::current();

        $todayAttendances = Attendance::where('employee_id', $user->id)
            ->whereDate('attendance_date', today())
            ->orderBy('clock_in_at')
            ->get();

        $monthlyLogs = Attendance::where('employee_id', $user->id)
            ->whereMonth('attendance_date', now()->month)
            ->whereYear('attendance_date', now()->year)
            ->latest('attendance_date')
            ->latest('id')
            ->get();

        return view('attendance.index', compact('user', 'shifts', 'setting', 'todayAttendances', 'monthlyLogs'));
    }

    public function clockIn(Request $request, AttendanceService $service): RedirectResponse
    {
        $validated = $request->validate([
            'shift_id' => ['required', 'integer', 'exists:work_shifts,id'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'selfie_base64' => ['required', 'string'],
        ], [
            'latitude.required' => 'Koordinat GPS wajib aktif untuk melakukan absensi.',
            'selfie_base64.required' => 'Swafoto (selfie) langsung wajib diambil sebelum Clock-In.',
        ]);

        $service->clockIn(
            Auth::user(),
            (int) $validated['shift_id'],
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            $validated['selfie_base64']
        );

        return back()->with('success', 'Clock-In berhasil dicatat!');
    }

    public function clockOut(Attendance $attendance, AttendanceService $service): RedirectResponse
    {
        if ($attendance->employee_id !== Auth::id()) {
            abort(403, 'Anda tidak dapat melakukan Clock-Out untuk akun pegawai lain.');
        }

        $service->clockOut($attendance);

        return back()->with('success', 'Clock-Out berhasil dicatat. Terima kasih atas kerja keras Anda!');
    }
}
