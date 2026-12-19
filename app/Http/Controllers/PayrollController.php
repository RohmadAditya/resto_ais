<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PayrollRecord;
use App\Models\RestaurantSetting;
use App\Services\PayrollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PayrollController extends Controller
{
    public function index(Request $request): View
    {
        $month = $request->integer('month') ?: now()->month;
        $year = $request->integer('year') ?: now()->year;

        $records = PayrollRecord::with(['employee', 'finalizer'])
            ->where('period_month', $month)
            ->where('period_year', $year)
            ->orderBy('id')
            ->get();

        $totalPayrollExpense = (float) $records->sum('net_salary');

        return view('payroll.index', compact('month', 'year', 'records', 'totalPayrollExpense'));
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

        return back()->with('success', "Penyesuaian gaji {$record->employee?->name} berhasil disimpan.");
    }

    public function finalize(PayrollRecord $record, PayrollService $service): RedirectResponse
    {
        $service->finalize($record, Auth::user());

        return back()->with('success', "Payroll {$record->employee?->name} berhasil difinalisasi.");
    }

    public function payslip(PayrollRecord $record): View
    {
        $record->load(['employee', 'finalizer']);
        $setting = RestaurantSetting::current();

        return view('payroll.payslip', compact('record', 'setting'));
    }
}
