<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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
            $table->decimal('price_per_pax', 15, 2);
            $table->decimal('total_contract_value', 15, 2);
            $table->date('payment_due_date')->nullable();
            $table->enum('status', ['scheduled', 'ongoing', 'completed', 'cancelled'])->default('scheduled');
            $table->text('special_requests')->nullable();
            $table->foreignId('created_by')->constrained('users_employees')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('reservation_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->enum('payment_type', ['dp', 'settlement', 'refund']);
            $table->decimal('amount', 15, 2);
            $table->date('payment_date');
            $table->string('proof_file_path')->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->constrained('users_employees')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_payments');
        Schema::dropIfExists('reservations');
    }
};
