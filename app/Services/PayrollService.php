<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\PayrollComponent;
use App\Models\PayrollRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollService
{
    public function generateForPeriod(int $month, int $year): int
    {
        $employees = User::where('is_active', true)->get();
        $components = PayrollComponent::where('is_active', true)->get();
        $generatedCount = 0;

        DB::transaction(function () use ($employees, $components, $month, $year, &$generatedCount) {
            foreach ($employees as $employee) {
                $existing = PayrollRecord::where('employee_id', $employee->id)
                    ->where('period_month', $month)
                    ->where('period_year', $year)
                    ->first();

                // Jangan menimpa slip yang sudah Final
                if ($existing && $existing->status === 'final') {
                    continue;
                }

                $attendances = Attendance::where('employee_id', $employee->id)
                    ->whereMonth('attendance_date', $month)
                    ->whereYear('attendance_date', $year)
                    ->get();

                $presentDays = $attendances->whereIn('status', ['on_time', 'late'])->count();
                $lateCount = $attendances->where('status', 'late')->count();
                $alphaCount = $attendances->where('status', 'alpha')->count();
                $approvedOvertimeHours = (float) $attendances->sum('approved_overtime_hours');

                $totalAdditions = 0.0;
                $totalDeductions = 0.0;
                $breakdown = [];

                foreach ($components as $comp) {
                    $qty = match ($comp->calculation_scheme) {
                        'fixed_monthly' => 1,
                        'per_present_day' => $presentDays,
                        'per_overtime_hour' => $approvedOvertimeHours,
                        'per_late_count' => $lateCount,
                        'per_alpha_day' => $alphaCount,
                        default => 0,
                    };

                    $amount = round((float) $comp->default_amount * $qty, 2);
                    if ($comp->type === 'addition') {
                        $totalAdditions += $amount;
                    } else {
                        $totalDeductions += $amount;
                    }

                    $breakdown[] = [
                        'name' => $comp->name,
                        'type' => $comp->type,
                        'scheme' => $comp->calculation_scheme,
                        'unit_amount' => (float) $comp->default_amount,
                        'qty' => $qty,
                        'subtotal' => $amount,
                    ];
                }

                $baseSalary = (float) $employee->base_salary;
                $adjustment = $existing ? (float) $existing->adjustment_amount : 0.0;
                $netSalary = max(0, $baseSalary + $totalAdditions - $totalDeductions + $adjustment);

                PayrollRecord::updateOrCreate(
                    [
                        'employee_id' => $employee->id,
                        'period_month' => $month,
                        'period_year' => $year,
                    ],
                    [
                        'base_salary' => $baseSalary,
                        'present_days' => $presentDays,
                        'late_count' => $lateCount,
                        'alpha_count' => $alphaCount,
                        'approved_overtime_hours' => $approvedOvertimeHours,
                        'total_additions' => $totalAdditions,
                        'total_deductions' => $totalDeductions,
                        'adjustment_amount' => $adjustment,
                        'adjustment_notes' => $existing?->adjustment_notes,
                        'net_salary' => $netSalary,
                        'details_breakdown' => $breakdown,
                        'status' => 'draft',
                    ]
                );

                $generatedCount++;
            }
        });

        return $generatedCount;
    }

    public function finalize(PayrollRecord $record, User $owner): PayrollRecord
    {
        return DB::transaction(function () use ($record, $owner) {
            /** @var PayrollRecord $locked */
            $locked = PayrollRecord::where('id', $record->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'final') {
                throw ValidationException::withMessages(['status' => 'Slip gaji ini sudah berstatus Final.']);
            }

            $locked->update([
                'status' => 'final',
                'finalized_by' => $owner->id,
                'finalized_at' => now(),
            ]);

            AuditLog::record('finalize_payroll', $locked, ['status' => 'draft'], ['status' => 'final']);

            app(AccountingService::class)->postPayroll($locked);

            return $locked;
        });
    }
}
