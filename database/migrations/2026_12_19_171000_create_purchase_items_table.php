<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained('purchases')->cascadeOnDelete();
            $table->string('item_name', 150);
            $table->decimal('quantity', 12, 2);
            $table->string('unit', 40);
            $table->decimal('total_cost', 15, 2);
            $table->timestamps();
        });

        // Migrasikan data lama dari purchases ke purchase_items agar tidak hilang
        if (Schema::hasColumn('purchases', 'item_name')) {
            $existing = DB::table('purchases')->get();
            foreach ($existing as $row) {
                DB::table('purchase_items')->insert([
                    'purchase_id' => $row->id,
                    'item_name' => $row->item_name,
                    'quantity' => $row->quantity,
                    'unit' => $row->unit,
                    'total_cost' => $row->total_cost,
                    'created_at' => $row->created_at ?? now(),
                    'updated_at' => $row->updated_at ?? now(),
                ]);
            }

            Schema::table('purchases', function (Blueprint $table) {
                $table->dropColumn(['item_name', 'quantity', 'unit']);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('purchases', 'item_name')) {
            Schema::table('purchases', function (Blueprint $table) {
                $table->string('item_name', 150)->default('')->after('purchase_date');
                $table->decimal('quantity', 12, 2)->default(0)->after('item_name');
                $table->string('unit', 40)->default('')->after('quantity');
            });

            $items = DB::table('purchase_items')
                ->orderBy('id')
                ->get()
                ->groupBy('purchase_id');

            foreach ($items as $purchaseId => $rows) {
                $first = $rows->first();
                DB::table('purchases')
                    ->where('id', $purchaseId)
                    ->update([
                        'item_name' => $first->item_name,
                        'quantity' => $first->quantity,
                        'unit' => $first->unit,
                    ]);
            }
        }

        Schema::dropIfExists('purchase_items');
    }
};
