<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('kode')->unique();
            $table->text('deskripsi')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('access_modules', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->string('group_nama');
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('access_module_id')->constrained('access_modules')->cascadeOnDelete();
            $table->boolean('can_view')->default(false);
            $table->boolean('can_create')->default(false);
            $table->boolean('can_update')->default(false);
            $table->boolean('can_delete')->default(false);
            $table->timestamps();

            $table->unique(['role_id', 'access_module_id']);
        });

        Schema::create('abilities', function (Blueprint $table) {
            $table->id();
            $table->string('ability_name');
            $table->text('deskripsi');
            $table->timestamps();
        });

        Schema::create('work_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedInteger('late_tolerance_minutes')->default(15);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            // Kolom base skema SiAkurat
            $table->integer('jumlah_ganti_password')->default(0);
            $table->string('name')->default('');
            $table->string('nama_lengkap')->nullable();
            $table->string('jabatan')->nullable();
            $table->string('email')->nullable()->unique();
            $table->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('member')->nullable();
            $table->rememberToken();
            $table->string('profile_picture')->nullable();

            // Kolom operasional restoran (resto_ais)
            $table->string('username', 80)->unique();
            $table->string('phone', 30)->nullable();
            $table->enum('role', ['owner', 'supervisor', 'kasir', 'gudang', 'pelayan'])->default('kasir');
            $table->foreignId('default_shift_id')->nullable()->constrained('work_shifts')->nullOnDelete();
            $table->decimal('base_salary', 18, 2)->default(0);
            $table->date('joined_at')->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('abilities_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ability_id')->constrained('abilities')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('menu', function (Blueprint $table) {
            $table->id();
            $table->string('nama_menu');
            $table->string('route')->nullable();
            $table->enum('type', ['navigasi', 'aksi'])->default('navigasi');
            $table->foreignId('parent_id')->nullable()->constrained('menu')->nullOnDelete();
            $table->integer('order')->default(0);
            $table->string('icon')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('layanan_informasi', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->text('isi');
            $table->string('tipe', 30)->default('info');
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->boolean('tampilkan_popup')->default(false);
            $table->boolean('status_aktif')->default(true);
            $table->integer('urutan')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status_aktif', 'tanggal_mulai', 'tanggal_selesai'], 'idx_info_active');
        });

        Schema::create('nomer_otomatis', function (Blueprint $table) {
            $table->id();
            $table->string('prefix', 50);
            $table->string('periode', 20);
            $table->unsignedBigInteger('nomer_terakhir');

            $table->unique(['prefix', 'periode'], 'nomer_otomatis_prefix_periode_unique');
        });

        Schema::create('ppn', function (Blueprint $table) {
            $table->id();
            $table->string('nama_ppn')->unique();
            $table->decimal('nilai_ppn', 5, 3);
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('log_aktifitas', function (Blueprint $table) {
            $table->id();
            // Kolom base skema SiAkurat
            $table->string('nama_user')->default('system');
            $table->string('modul')->nullable();
            $table->string('tipe')->nullable();
            $table->text('payload')->nullable();

            // Kolom audit trail terstruktur (resto_ais)
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100)->nullable();
            $table->string('auditable_type', 120)->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_aktifitas');
        Schema::dropIfExists('ppn');
        Schema::dropIfExists('nomer_otomatis');
        Schema::dropIfExists('layanan_informasi');
        Schema::dropIfExists('menu');
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('abilities_user');
        Schema::dropIfExists('users');
        Schema::dropIfExists('work_shifts');
        Schema::dropIfExists('abilities');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('access_modules');
        Schema::dropIfExists('roles');
    }
};
