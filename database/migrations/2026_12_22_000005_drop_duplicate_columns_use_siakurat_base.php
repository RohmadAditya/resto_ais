<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Supplier: migrasikan data ke kolom base SiAkurat lalu hapus kolom ganda
        if (Schema::hasTable('supplier')) {
            if (Schema::hasColumn('supplier', 'name')) {
                DB::table('supplier')
                    ->whereNull('nama_supplier')
                    ->update(['nama_supplier' => DB::raw('name')]);
            }
            if (Schema::hasColumn('supplier', 'address')) {
                DB::table('supplier')
                    ->whereNull('alamat_supplier')
                    ->update(['alamat_supplier' => DB::raw('address')]);
            }
            if (Schema::hasColumn('supplier', 'commodity_category')) {
                DB::table('supplier')
                    ->whereNull('kategori_supplier')
                    ->update(['kategori_supplier' => DB::raw('commodity_category')]);
            }
            if (Schema::hasColumn('supplier', 'is_active')) {
                DB::table('supplier')->update(['status_aktif' => DB::raw('is_active')]);
            }

            // Pastikan nama_supplier tidak null
            DB::table('supplier')->whereNull('nama_supplier')->update(['nama_supplier' => '-']);

            Schema::table('supplier', function (Blueprint $table) {
                $drop = array_values(array_filter(
                    ['name', 'address', 'commodity_category', 'is_active'],
                    fn ($col) => Schema::hasColumn('supplier', $col)
                ));
                if ($drop) {
                    $table->dropColumn($drop);
                }
            });
        }

        // 2. Preferensi Perusahaan: migrasikan data ke kolom base SiAkurat lalu hapus kolom ganda
        if (Schema::hasTable('preferensi_perusahaan')) {
            if (Schema::hasColumn('preferensi_perusahaan', 'restaurant_name')) {
                DB::table('preferensi_perusahaan')
                    ->whereNull('nama_perusahaan')
                    ->update(['nama_perusahaan' => DB::raw('restaurant_name')]);
            }
            if (Schema::hasColumn('preferensi_perusahaan', 'logo_path')) {
                DB::table('preferensi_perusahaan')
                    ->whereNull('logo_perusahaan')
                    ->update(['logo_perusahaan' => DB::raw('logo_path')]);
            }
            if (Schema::hasColumn('preferensi_perusahaan', 'address')) {
                DB::table('preferensi_perusahaan')
                    ->whereNull('alamat_perusahaan')
                    ->update(['alamat_perusahaan' => DB::raw('address')]);
            }
            if (Schema::hasColumn('preferensi_perusahaan', 'phone')) {
                DB::table('preferensi_perusahaan')
                    ->whereNull('no_telp_perusahaan')
                    ->update(['no_telp_perusahaan' => DB::raw('phone')]);
            }

            Schema::table('preferensi_perusahaan', function (Blueprint $table) {
                $drop = array_values(array_filter(
                    ['restaurant_name', 'logo_path', 'address', 'phone'],
                    fn ($col) => Schema::hasColumn('preferensi_perusahaan', $col)
                ));
                if ($drop) {
                    $table->dropColumn($drop);
                }
            });
        }

        // 3. Log Aktifitas: migrasikan action -> tipe, auditable_type -> modul lalu hapus kolom ganda
        if (Schema::hasTable('log_aktifitas')) {
            if (Schema::hasColumn('log_aktifitas', 'action')) {
                DB::table('log_aktifitas')
                    ->whereNull('tipe')
                    ->update(['tipe' => DB::raw('action')]);
            }
            if (Schema::hasColumn('log_aktifitas', 'auditable_type')) {
                DB::table('log_aktifitas')
                    ->whereNull('modul')
                    ->update(['modul' => DB::raw('auditable_type')]);
            }

            Schema::table('log_aktifitas', function (Blueprint $table) {
                $drop = array_values(array_filter(
                    ['action', 'auditable_type'],
                    fn ($col) => Schema::hasColumn('log_aktifitas', $col)
                ));
                if ($drop) {
                    $table->dropColumn($drop);
                }
            });
        }

        // 4. Users: pastikan role_id, name, nama_lengkap tersinkronisasi dari data eksisting
        if (Schema::hasTable('users') && Schema::hasTable('roles')) {
            $roles = DB::table('roles')->pluck('id', 'kode');
            foreach ($roles as $kode => $roleId) {
                DB::table('users')
                    ->where('role', $kode)
                    ->whereNull('role_id')
                    ->update(['role_id' => $roleId]);
            }
            DB::table('users')
                ->where(function ($q) {
                    $q->whereNull('name')->orWhere('name', '');
                })
                ->update(['name' => DB::raw('username')]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('supplier')) {
            Schema::table('supplier', function (Blueprint $table) {
                $table->string('name', 150)->nullable()->after('kategori_supplier');
                $table->text('address')->nullable()->after('phone');
                $table->string('commodity_category', 100)->nullable()->after('address');
                $table->boolean('is_active')->default(true)->after('commodity_category');
            });
        }

        if (Schema::hasTable('preferensi_perusahaan')) {
            Schema::table('preferensi_perusahaan', function (Blueprint $table) {
                $table->string('restaurant_name', 150)->default('Bu Ais — Prasmanan & Mini Café');
                $table->string('logo_path')->nullable();
                $table->text('address')->nullable();
                $table->string('phone', 30)->nullable();
            });
        }

        if (Schema::hasTable('log_aktifitas')) {
            Schema::table('log_aktifitas', function (Blueprint $table) {
                $table->string('action', 100)->nullable();
                $table->string('auditable_type', 120)->nullable();
            });
        }
    }
};
