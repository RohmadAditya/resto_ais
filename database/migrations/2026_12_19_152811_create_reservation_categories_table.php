<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservation_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // Migrasi data kategori dari restaurant_settings (atau gunakan default)
        $defaults = ['Wedding', 'Arisan', 'Corporate Meeting', 'Syukuran', 'Ulang Tahun'];
        $existing = [];

        if (Schema::hasTable('restaurant_settings') && Schema::hasColumn('restaurant_settings', 'reservation_categories')) {
            $raw = DB::table('restaurant_settings')->where('id', 1)->value('reservation_categories');
            if ($raw) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $existing = array_values(array_unique(array_filter(array_map('trim', $decoded))));
                }
            }
        }

        $categories = $existing ?: $defaults;
        $now = now();
        foreach ($categories as $index => $name) {
            DB::table('reservation_categories')->insertOrIgnore([
                'name' => $name,
                'sort_order' => $index + 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_categories');
    }
};
