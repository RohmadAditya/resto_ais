<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_settings', function (Blueprint $table) {
            $table->string('wifi_username', 100)->nullable()->after('receipt_footer');
            $table->string('wifi_password', 100)->nullable()->after('wifi_username');
        });
    }

    public function down(): void
    {
        Schema::table('restaurant_settings', function (Blueprint $table) {
            $table->dropColumn(['wifi_username', 'wifi_password']);
        });
    }
};
