<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150)->unique();
            $table->foreignId('category_id')->constrained('menu_categories')->restrictOnDelete();
            $table->enum('type', ['single_portion', 'package'])->default('single_portion');
            $table->decimal('selling_price', 18, 2);
            $table->integer('stock_qty')->default(0);
            $table->unsignedInteger('low_stock_threshold')->default(5);
            $table->json('package_items')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->enum('type', ['cash', 'non_cash'])->default('non_cash');
            $table->string('account_info', 255)->nullable();
            $table->boolean('requires_reference')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->string('key', 128);
            $table->foreignId('user_id')->nullable()->index();
            $table->string('method', 10);
            $table->string('path', 255);
            $table->unsignedSmallInteger('response_status')->default(200);
            $table->text('response_redirect')->nullable();
            $table->timestamps();

            $table->unique(['key', 'user_id', 'path']);
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('purchase_code', 50)->unique();
            $table->foreignId('supplier_id')->constrained('supplier')->restrictOnDelete();
            $table->date('purchase_date');
            $table->decimal('total_cost', 18, 2);
            $table->text('notes')->nullable();
            $table->enum('status', ['paid'])->default('paid');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained('purchases')->cascadeOnDelete();
            $table->string('item_name', 150);
            $table->decimal('quantity', 12, 2);
            $table->string('unit', 40);
            $table->decimal('total_cost', 18, 2);
            $table->timestamps();
        });

        Schema::create('pos_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_code', 50)->unique();
            $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->string('payment_method_name_snapshot', 100);
            $table->decimal('subtotal', 18, 2);
            $table->decimal('pb1_rate_snapshot', 5, 2)->default(0);
            $table->decimal('pb1_amount', 18, 2)->default(0);
            $table->decimal('grand_total', 18, 2);
            $table->decimal('cash_received', 18, 2)->nullable();
            $table->decimal('change_amount', 18, 2)->nullable();
            $table->string('payment_reference', 120)->nullable();
            $table->enum('status', ['completed', 'void'])->default('completed');
            $table->text('void_reason')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('cashier_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('pos_transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pos_transaction_id')->constrained('pos_transactions')->cascadeOnDelete();
            $table->foreignId('menu_item_id')->constrained('menu_items')->restrictOnDelete();
            $table->string('menu_name_snapshot', 150);
            $table->enum('menu_type_snapshot', ['single_portion', 'package']);
            $table->decimal('unit_price', 18, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('subtotal', 18, 2);
            $table->timestamps();
        });

        Schema::create('stock_movements_waste', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_item_id')->constrained('menu_items')->restrictOnDelete();
            $table->enum('type', ['restock', 'pos_sale', 'pos_void', 'adjustment', 'waste']);
            $table->integer('quantity_change');
            $table->integer('stock_before');
            $table->integer('stock_after');
            $table->enum('waste_reason', ['basi', 'tumpah', 'kualitas_menurun', 'lainnya'])->nullable();
            $table->decimal('unit_selling_price_snapshot', 18, 2)->nullable();
            $table->decimal('estimated_loss_amount', 18, 2)->nullable();
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('reservation_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('reservation_code', 50)->unique();
            $table->string('customer_name', 150);
            $table->string('customer_phone', 30);
            $table->string('event_category', 100);
            $table->date('event_date');
            $table->time('event_time');
            $table->string('catering_package', 200);
            $table->unsignedInteger('pax_count');
            $table->decimal('price_per_pax', 18, 2);
            $table->decimal('total_contract_value', 18, 2);
            $table->date('payment_due_date')->nullable();
            $table->enum('status', ['scheduled', 'ongoing', 'completed', 'cancelled'])->default('scheduled');
            $table->text('special_requests')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('reservation_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->enum('payment_type', ['dp', 'settlement', 'refund']);
            $table->decimal('amount', 18, 2);
            $table->date('payment_date');
            $table->string('proof_file_path')->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('users')->restrictOnDelete();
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
            $table->foreignId('overtime_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('correction_notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'attendance_date'], 'attendances_emp_date_unique');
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
            $table->decimal('default_amount', 18, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('payrolls_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('period_month');
            $table->unsignedSmallInteger('period_year');
            $table->decimal('base_salary', 18, 2)->default(0);
            $table->unsignedInteger('present_days')->default(0);
            $table->unsignedInteger('late_count')->default(0);
            $table->unsignedInteger('alpha_count')->default(0);
            $table->decimal('approved_overtime_hours', 6, 2)->default(0);
            $table->decimal('total_additions', 18, 2)->default(0);
            $table->decimal('total_deductions', 18, 2)->default(0);
            $table->decimal('adjustment_amount', 18, 2)->default(0);
            $table->string('adjustment_notes', 255)->nullable();
            $table->decimal('net_salary', 18, 2)->default(0);
            $table->json('details_breakdown')->nullable();
            $table->enum('status', ['draft', 'final'])->default('draft');
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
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
        Schema::dropIfExists('reservation_payments');
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('reservation_categories');
        Schema::dropIfExists('stock_movements_waste');
        Schema::dropIfExists('pos_transaction_items');
        Schema::dropIfExists('pos_transactions');
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menu_categories');
    }
};
