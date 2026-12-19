<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendanceRecapController extends Controller
{
    public function index(Request $request): View
    {
        $query = Attendance::with(['employee', 'shift', 'overtimeApprover']);

        if ($request->filled('date')) {
            $query->whereDate('attendance_date', $request->string('date')->toString());
        }

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->integer('employee_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $attendances = $query->latest('attendance_date')->latest('id')->paginate(15)->withQueryString();
        $employees = User::orderBy('name')->get();
        $shifts = WorkShift::where('is_active', true)->orderBy('start_time')->get();

        return view('attendance.recap', compact('attendances', 'employees', 'shifts'));
    }

    public function correct(Request $request, Attendance $attendance): RedirectResponse
    {
        $validated = $request->validate([
            'shift_id' => ['required', 'exists:work_shifts,id'],
            'status' => ['required', Rule::in(array_keys(Attendance::STATUSES))],
            'approved_overtime_hours' => ['required', 'numeric', 'min:0', 'max:24'],
            'overtime_notes' => ['nullable', 'string', 'max:255'],
            'correction_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $shift = WorkShift::findOrFail($validated['shift_id']);
        $old = $attendance->toArray();

        $attendance->update([
            'shift_id' => $shift->id,
            'shift_name_snapshot' => $shift->name,
            'shift_start_snapshot' => $shift->start_time,
            'shift_end_snapshot' => $shift->end_time,
            'status' => $validated['status'],
            'approved_overtime_hours' => $validated['approved_overtime_hours'],
            'overtime_notes' => $validated['overtime_notes'] ?? null,
            'overtime_approved_by' => (float) $validated['approved_overtime_hours'] > 0 ? Auth::id() : null,
            'correction_notes' => $validated['correction_notes'] ?? null,
        ]);

        AuditLog::record('correct_attendance_and_overtime', $attendance, $old, $attendance->fresh()->toArray());

        return back()->with('success', "Rekap kehadiran {$attendance->employee?->name} berhasil diperbarui.");
    }
}
