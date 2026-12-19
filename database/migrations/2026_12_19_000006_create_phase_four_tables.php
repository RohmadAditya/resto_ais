<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('users_employees')->restrictOnDelete();
            $table->date('attendance_date');
            $table->foreignId('shift_id')->constrained('work_shifts')->restrictOnDelete();
            $table->string('shift_name_snapshot', 100);
            $table->time('shift_start_snapshot');
            $table->time('shift_end_snapshot');
            $table->timestamp('clock_in_at')->nullable();
            $table->timestamp('clock_out_at')->nullable();
            $table->unsignedInteger('work_duration_minutes')->default(0);
            $table->decimal('clock_in_lat', 10, 7)->nullable();
            $table->decimal('clock_in_lng', 10, 7)->nullable();
            $table->unsignedInteger('distance_meters')->nullable();
            $table->string('selfie_path')->nullable();
            $table->enum('status', ['on_time', 'late', 'excused', 'sick', 'alpha'])->default('on_time');
            $table->decimal('approved_overtime_hours', 5, 2)->default(0);
            $table->string('overtime_notes', 255)->nullable();
            $table->foreignId('overtime_approved_by')->nullable()->constrained('users_employees')->nullOnDelete();
            $table->string('correction_notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'attendance_date', 'shift_id'], 'attendances_emp_date_shift_unique');
        });

        Schema::create('payroll_components', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->enum('type', ['addition', 'deduction']);
            $table->enum('calculation_scheme', [
                'fixed_monthly',
                'per_present_day',
                'per_overtime_hour',
                'per_late_count',
                'per_alpha_day',
            ]);
            $table->decimal('default_amount', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('payrolls_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('users_employees')->restrictOnDelete();
            $table->unsignedTinyInteger('period_month');
            $table->unsignedSmallInteger('period_year');
            $table->decimal('base_salary', 15, 2)->default(0);
            $table->unsignedInteger('present_days')->default(0);
            $table->unsignedInteger('late_count')->default(0);
            $table->unsignedInteger('alpha_count')->default(0);
            $table->decimal('approved_overtime_hours', 6, 2)->default(0);
            $table->decimal('total_additions', 15, 2)->default(0);
            $table->decimal('total_deductions', 15, 2)->default(0);
            $table->decimal('adjustment_amount', 15, 2)->default(0);
            $table->string('adjustment_notes', 255)->nullable();
            $table->decimal('net_salary', 15, 2)->default(0);
            $table->json('details_breakdown')->nullable();
            $table->enum('status', ['draft', 'final'])->default('draft');
            $table->foreignId('finalized_by')->nullable()->constrained('users_employees')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'period_month', 'period_year'], 'payrolls_emp_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payrolls_records');
        Schema::dropIfExists('payroll_components');
        Schema::dropIfExists('attendances');
    }
};
