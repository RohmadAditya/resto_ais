<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class AttendanceRecapController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = Attendance::with(['employee', 'shift', 'overtimeApprover'])->select('attendances.*');

            if ($request->filled('date')) {
                $query->whereDate('attendance_date', $request->string('date')->toString());
            }

            if ($request->filled('employee_id')) {
                $query->where('employee_id', $request->integer('employee_id'));
            }

            if ($request->filled('status')) {
                $query->where('status', $request->string('status')->toString());
            }

            return DataTables::eloquent($query)
                ->editColumn('attendance_date', fn (Attendance $a) => '<span class="tabular-nums text-slate-600">'.e($a->attendance_date->format('d/m/Y')).'</span>')
                ->addColumn('employee_name', function (Attendance $a) {
                    $img = '';
                    if ($a->selfie_path) {
                        $url = e(asset('storage/'.$a->selfie_path));
                        $img = '<a href="'.$url.'" target="_blank" class="w-8 h-8 rounded-lg overflow-hidden border border-slate-200 shrink-0"><img src="'.$url.'" alt="Selfie" class="w-full h-full object-cover"></a>';
                    }

                    return '<div class="flex items-center gap-2.5">'.$img.'<span class="font-semibold text-slate-800">'.e($a->employee?->username ?? '-').'</span></div>';
                })
                ->editColumn('shift_name_snapshot', fn (Attendance $a) => '<span class="text-slate-600">'.e($a->shift_name_snapshot).'</span>')
                ->addColumn('in_out', fn (Attendance $a) => '<span class="tabular-nums">'.e($a->clock_in_at?->format('H:i') ?? '-').' / '.e($a->clock_out_at?->format('H:i') ?? '-').'</span>')
                ->editColumn('distance_meters', fn (Attendance $a) => '<span class="tabular-nums text-slate-500">'.($a->distance_meters !== null ? e($a->distance_meters).' m' : '-').'</span>')
                ->editColumn('status', function (Attendance $a) {
                    $cls = $a->status === 'on_time'
                        ? 'bg-emerald-50 text-emerald-700'
                        : ($a->status === 'alpha' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700');

                    return '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold '.$cls.'">'.e($a->statusLabel()).'</span>';
                })
                ->editColumn('approved_overtime_hours', fn (Attendance $a) => '<span class="font-bold tabular-nums text-[#5D3A1A]">'.number_format((float) $a->approved_overtime_hours, 1).' jam</span>')
                ->addColumn('action', function (Attendance $a) {
                    $payload = e(json_encode([
                        'url' => route('absensi.recap.correct', $a),
                        'employee' => $a->employee?->username ?? '-',
                        'date' => $a->attendance_date->format('d/m/Y'),
                        'shift_id' => $a->shift_id,
                        'status' => $a->status,
                        'approved_overtime_hours' => (float) $a->approved_overtime_hours,
                        'overtime_notes' => $a->overtime_notes ?? '',
                        'correction_notes' => $a->correction_notes ?? '',
                    ]));

                    return '<button type="button" data-open-recap="'.$payload.'" class="inline-flex items-center rounded-lg bg-amber-50 hover:bg-amber-100 text-[#5D3A1A] px-3 py-1.5 font-semibold whitespace-nowrap">Koreksi / Lembur</button>';
                })
                ->filterColumn('employee_name', function ($query, $keyword) {
                    $query->whereHas('employee', fn ($q) => $q->where('username', 'like', "%{$keyword}%"));
                })
                ->rawColumns(['attendance_date', 'employee_name', 'shift_name_snapshot', 'in_out', 'distance_meters', 'status', 'approved_overtime_hours', 'action'])
                ->toJson();
        }

        $employees = User::orderBy('username')->get();
        $shifts = WorkShift::where('is_active', true)->orderBy('start_time')->get();

        return view('attendance.recap', compact('employees', 'shifts'));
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

        return back()->with('success', "Rekap kehadiran {$attendance->employee?->username} berhasil diperbarui.");
    }
}
