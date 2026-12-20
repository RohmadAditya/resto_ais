<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PayrollRecord;
use App\Models\RestaurantSetting;
use App\Services\PayrollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class PayrollController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $month = $request->integer('month') ?: now()->month;
        $year = $request->integer('year') ?: now()->year;

        if ($request->ajax()) {
            $query = PayrollRecord::with(['employee', 'finalizer'])
                ->where('period_month', $month)
                ->where('period_year', $year)
                ->select('payrolls_records.*');

            $totalPayrollExpense = (float) (clone $query)->sum('net_salary');

            return DataTables::eloquent($query)
                ->addColumn('employee_name', fn (PayrollRecord $r) => '<div class="font-semibold text-slate-800">'.e($r->employee?->username ?? '-').'</div><div class="text-[11px] text-slate-400">'.e($r->employee?->roleLabel() ?? '').'</div>')
                ->editColumn('present_days', fn (PayrollRecord $r) => '<span class="tabular-nums">'.e($r->present_days).' hr</span>')
                ->editColumn('approved_overtime_hours', fn (PayrollRecord $r) => '<span class="tabular-nums">'.number_format((float) $r->approved_overtime_hours, 1).' jam</span>')
                ->editColumn('base_salary', fn (PayrollRecord $r) => '<span class="tabular-nums">Rp '.number_format((float) $r->base_salary, 0, ',', '.').'</span>')
                ->editColumn('total_additions', fn (PayrollRecord $r) => '<span class="text-emerald-700 tabular-nums">+Rp '.number_format((float) $r->total_additions, 0, ',', '.').'</span>')
                ->editColumn('total_deductions', fn (PayrollRecord $r) => '<span class="text-rose-600 tabular-nums">-Rp '.number_format((float) $r->total_deductions, 0, ',', '.').'</span>')
                ->editColumn('net_salary', fn (PayrollRecord $r) => '<span class="font-bold text-[#5D3A1A] tabular-nums">Rp '.number_format((float) $r->net_salary, 0, ',', '.').'</span>')
                ->editColumn('status', fn (PayrollRecord $r) => $r->status === 'final'
                    ? '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-emerald-50 text-emerald-700">Final / Dibayar</span>'
                    : '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-amber-50 text-amber-700">Draf</span>')
                ->addColumn('action', function (PayrollRecord $r) {
                    $html = '<a href="'.e(route('payroll.payslip', $r)).'" class="inline-flex items-center rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 px-2.5 py-1 font-semibold">Slip Gaji</a>';
                    if ($r->status === 'draft') {
                        $adjPayload = e(json_encode([
                            'url' => route('payroll.adjust', $r),
                            'employee' => $r->employee?->username ?? '-',
                            'amount' => (int) $r->adjustment_amount,
                            'notes' => $r->adjustment_notes ?? '',
                        ]));
                        $csrf = e(csrf_token());
                        $finalizeUrl = e(route('payroll.finalize', $r));
                        $html .= ' <button type="button" data-open-adjust="'.$adjPayload.'" class="inline-flex items-center rounded-lg bg-amber-50 hover:bg-amber-100 text-[#5D3A1A] px-2.5 py-1 font-semibold">Sesuaikan</button>';
                        $html .= ' <form method="POST" action="'.$finalizeUrl.'" class="inline"><input type="hidden" name="_token" value="'.$csrf.'"><button type="submit" data-loading-text="..." class="inline-flex items-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-2.5 py-1 font-semibold">Finalisasi</button></form>';
                    }

                    return '<div class="inline-flex items-center justify-end gap-1 whitespace-nowrap">'.$html.'</div>';
                })
                ->filterColumn('employee_name', function ($query, $keyword) {
                    $query->whereHas('employee', fn ($q) => $q->where('username', 'like', "%{$keyword}%"));
                })
                ->with('totalPayrollExpenseFormatted', 'Rp '.number_format($totalPayrollExpense, 0, ',', '.'))
                ->rawColumns(['employee_name', 'present_days', 'approved_overtime_hours', 'base_salary', 'total_additions', 'total_deductions', 'net_salary', 'status', 'action'])
                ->toJson();
        }

        $totalPayrollExpense = (float) PayrollRecord::where('period_month', $month)
            ->where('period_year', $year)
            ->sum('net_salary');

        return view('payroll.index', compact('month', 'year', 'totalPayrollExpense'));
    }

    public function generate(Request $request, PayrollService $service): RedirectResponse
    {
        $validated = $request->validate([
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2024,2100'],
        ]);

        $count = $service->generateForPeriod((int) $validated['month'], (int) $validated['year']);

        return redirect()->route('payroll.index', [
            'month' => $validated['month'],
            'year' => $validated['year'],
        ])->with('success', "Draf payroll berhasil digenerate untuk {$count} pegawai.");
    }

    public function adjust(Request $request, PayrollRecord $record): RedirectResponse
    {
        if ($record->status === 'final') {
            return back()->withErrors(['status' => 'Payroll yang sudah Final tidak dapat diubah.']);
        }

        $validated = $request->validate([
            'adjustment_amount' => ['required', 'numeric'],
            'adjustment_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $old = $record->toArray();
        $adjustment = (float) $validated['adjustment_amount'];
        $net = max(0, (float) $record->base_salary + (float) $record->total_additions - (float) $record->total_deductions + $adjustment);

        $record->update([
            'adjustment_amount' => $adjustment,
            'adjustment_notes' => $validated['adjustment_notes'] ?? null,
            'net_salary' => $net,
        ]);

        AuditLog::record('adjust_payroll', $record, $old, $record->fresh()->toArray());

        return back()->with('success', "Penyesuaian gaji {$record->employee?->username} berhasil disimpan.");
    }

    public function finalize(PayrollRecord $record, PayrollService $service): RedirectResponse
    {
        $service->finalize($record, Auth::user());

        return back()->with('success', "Payroll {$record->employee?->username} berhasil difinalisasi.");
    }

    public function payslip(PayrollRecord $record): View
    {
        $record->load(['employee', 'finalizer']);
        $setting = RestaurantSetting::current();

        return view('payroll.payslip', compact('record', 'setting'));
    }
}
