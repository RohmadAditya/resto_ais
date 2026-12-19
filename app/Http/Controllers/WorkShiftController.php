<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\WorkShift;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class WorkShiftController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = WorkShift::query()->withCount('employees');

            return DataTables::eloquent($query)
                ->editColumn('name', fn (WorkShift $s) => '<span class="font-semibold text-slate-800">'.e($s->name).'</span>')
                ->editColumn('start_time', fn (WorkShift $s) => '<span class="tabular-nums text-slate-600">'.e(substr($s->start_time, 0, 5)).'</span>')
                ->editColumn('end_time', fn (WorkShift $s) => '<span class="tabular-nums text-slate-600">'.e(substr($s->end_time, 0, 5)).'</span>')
                ->addColumn('duration', fn (WorkShift $s) => '<span class="tabular-nums text-slate-600">'.e($s->formattedDuration()).'</span>')
                ->editColumn('late_tolerance_minutes', fn (WorkShift $s) => '<span class="tabular-nums text-slate-600">'.(int) $s->late_tolerance_minutes.' menit</span>')
                ->addColumn('employees_count', fn (WorkShift $s) => '<span class="tabular-nums text-slate-600">'.(int) $s->employees_count.' pegawai</span>')
                ->editColumn('is_active', fn (WorkShift $s) => $s->is_active
                    ? '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-emerald-50 text-emerald-700">Aktif</span>'
                    : '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-slate-100 text-slate-500">Nonaktif</span>')
                ->addColumn('action', function (WorkShift $s) {
                    $payload = [
                        'title' => 'Edit Shift: '.$s->name,
                        'action' => route('master.shifts.update', $s),
                        'deleteAction' => route('master.shifts.destroy', $s),
                        'data' => [
                            'name' => $s->name,
                            'start_time' => substr($s->start_time, 0, 5),
                            'end_time' => substr($s->end_time, 0, 5),
                            'late_tolerance_minutes' => (int) $s->late_tolerance_minutes,
                            'is_active' => (bool) $s->is_active,
                        ],
                    ];

                    return '<button type="button" data-open-edit="'.e(json_encode($payload)).'" class="inline-flex items-center rounded-lg bg-amber-50 hover:bg-amber-100 text-[#5D3A1A] px-3 py-1.5 font-semibold transition-colors cursor-pointer">Edit</button>';
                })
                ->rawColumns(['name', 'start_time', 'end_time', 'duration', 'late_tolerance_minutes', 'employees_count', 'is_active', 'action'])
                ->toJson();
        }

        $initialEdit = null;
        if ($request->filled('edit')) {
            $item = WorkShift::find($request->integer('edit'));
            if ($item) {
                $initialEdit = [
                    'title' => 'Edit Shift: '.$item->name,
                    'action' => route('master.shifts.update', $item),
                    'deleteAction' => route('master.shifts.destroy', $item),
                    'data' => [
                        'name' => $item->name,
                        'start_time' => substr($item->start_time, 0, 5),
                        'end_time' => substr($item->end_time, 0, 5),
                        'late_tolerance_minutes' => (int) $item->late_tolerance_minutes,
                        'is_active' => (bool) $item->is_active,
                    ],
                ];
            }
        }

        return view('master.shifts.index', compact('initialEdit'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('work_shifts', 'name')->whereNull('deleted_at')],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Nama shift sudah terdaftar.',
        ]);

        $shift = WorkShift::create([
            'name' => $validated['name'],
            'start_time' => $validated['start_time'].':00',
            'end_time' => $validated['end_time'].':00',
            'late_tolerance_minutes' => $validated['late_tolerance_minutes'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record('create_work_shift', $shift, null, $shift->toArray());

        return redirect()->route('master.shifts.index')->with('success', 'Shift kerja baru berhasil ditambahkan.');
    }

    public function update(Request $request, WorkShift $shift): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('work_shifts', 'name')->ignore($shift->id)->whereNull('deleted_at')],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Nama shift sudah terdaftar.',
        ]);

        $willBeActive = $request->boolean('is_active');
        if ($shift->is_active && ! $willBeActive) {
            $otherActive = WorkShift::where('id', '!=', $shift->id)->where('is_active', true)->count();
            if ($otherActive === 0) {
                return back()->withInput()->withErrors(['shift' => 'Minimal 1 shift kerja harus tetap aktif.']);
            }
        }

        $old = $shift->toArray();
        $shift->update([
            'name' => $validated['name'],
            'start_time' => $validated['start_time'].':00',
            'end_time' => $validated['end_time'].':00',
            'late_tolerance_minutes' => $validated['late_tolerance_minutes'],
            'is_active' => $willBeActive,
        ]);

        AuditLog::record('update_work_shift', $shift, $old, $shift->fresh()->toArray());

        return redirect()->route('master.shifts.index')->with('success', "Shift {$shift->name} berhasil diperbarui.");
    }

    public function destroy(WorkShift $shift): RedirectResponse
    {
        if ($shift->is_active) {
            $otherActive = WorkShift::where('id', '!=', $shift->id)->where('is_active', true)->count();
            if ($otherActive === 0) {
                return back()->withErrors(['shift' => 'Minimal 1 shift kerja harus tetap aktif dan tidak dapat dihapus.']);
            }
        }

        $old = $shift->toArray();
        $shift->delete();

        AuditLog::record('delete_work_shift', $shift, $old, null);

        return redirect()->route('master.shifts.index')->with('success', "Shift {$shift->name} berhasil dihapus.");
    }
}
