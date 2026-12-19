<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('purchase_code', 50)->unique();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->date('purchase_date');
            $table->string('item_name', 150);
            $table->decimal('quantity', 12, 2);
            $table->string('unit', 40);
            $table->decimal('total_cost', 15, 2);
            $table->text('notes')->nullable();
            $table->enum('status', ['paid'])->default('paid');
            $table->foreignId('created_by')->constrained('users_employees')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pos_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_code', 50)->unique();
            $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->string('payment_method_name_snapshot', 100);
            $table->decimal('subtotal', 15, 2);
            $table->decimal('pb1_rate_snapshot', 5, 2)->default(0);
            $table->decimal('pb1_amount', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2);
            $table->decimal('cash_received', 15, 2)->nullable();
            $table->decimal('change_amount', 15, 2)->nullable();
            $table->string('payment_reference', 120)->nullable();
            $table->enum('status', ['completed', 'void'])->default('completed');
            $table->text('void_reason')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users_employees')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('cashier_id')->constrained('users_employees')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('pos_transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pos_transaction_id')->constrained('pos_transactions')->cascadeOnDelete();
            $table->foreignId('menu_item_id')->constrained('menu_items')->restrictOnDelete();
            $table->string('menu_name_snapshot', 150);
            $table->enum('menu_type_snapshot', ['single_portion', 'package']);
            $table->decimal('unit_price', 15, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('subtotal', 15, 2);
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
            $table->decimal('unit_selling_price_snapshot', 15, 2)->nullable();
            $table->decimal('estimated_loss_amount', 15, 2)->nullable();
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users_employees')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements_waste');
        Schema::dropIfExists('pos_transaction_items');
        Schema::dropIfExists('pos_transactions');
        Schema::dropIfExists('purchases');
    }
};
