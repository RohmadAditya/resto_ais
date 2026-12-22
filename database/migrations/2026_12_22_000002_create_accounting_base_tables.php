<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipe_coa', function (Blueprint $table) {
            $table->id();
            $table->boolean('status_aktif')->default(true);
            $table->string('nama')->nullable();
            $table->timestamps();
        });

        Schema::create('coa', function (Blueprint $table) {
            $table->id();
            $table->integer('status_aktif')->default(1)->comment('1=aktif, 0=tidak aktif');
            $table->unsignedBigInteger('parent_coa')->nullable();
            $table->foreignId('tipe_coa_id')->nullable()->constrained('tipe_coa')->nullOnDelete();
            $table->string('tipe_coa')->comment('tipe coa statis, contoh : akun piutang, akun hutang, hpp, kasbank, dll');
            $table->string('arus_kas_aktivitas', 20)->nullable();
            $table->string('arus_kas_kelompok', 150)->nullable();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->boolean('is_postable')->default(false);
            $table->timestamps();

            $table->foreign('parent_coa')->references('id')->on('coa')->nullOnDelete();
        });

        Schema::create('preferensi_perusahaan', function (Blueprint $table) {
            $table->id();
            // Kolom base skema SiAkurat
            $table->foreignId('coa_id')->nullable()->constrained('coa')->nullOnDelete()->cascadeOnUpdate();
            $table->string('nama_perusahaan')->nullable();
            $table->string('shortname', 25)->nullable();
            $table->string('npwp_perusahaan')->nullable();
            $table->string('no_telp_perusahaan')->nullable();
            $table->string('email_perusahaan')->nullable();
            $table->string('nama_penandatangan')->nullable();
            $table->text('alamat_perusahaan')->nullable();
            $table->string('logo_perusahaan')->nullable();
            $table->string('ttd_direktur')->nullable();
            $table->string('ttd_kabag')->nullable();

            // Kolom pengaturan restoran (resto_ais)
            $table->string('restaurant_name', 150)->default('Bu Ais — Prasmanan & Mini Café');
            $table->string('logo_path')->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('receipt_footer', 255)->nullable();
            $table->string('wifi_username', 100)->nullable();
            $table->string('wifi_password', 100)->nullable();
            $table->enum('receipt_paper_width', ['58mm', '80mm'])->default('80mm');
            $table->decimal('pb1_rate', 5, 2)->default(10.00);
            $table->boolean('pb1_enabled')->default(true);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('geofence_radius_meters')->default(100);
            $table->json('reservation_categories')->nullable();

            $table->timestamps();
        });

        Schema::create('barang', function (Blueprint $table) {
            $table->id();
            $table->boolean('status_aktif')->default(true)->comment('1=aktif, 0=tidak aktif');
            $table->string('kode_barang')->unique();
            $table->string('nama_barang');
            $table->string('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::create('pelaksana', function (Blueprint $table) {
            $table->id();
            $table->string('no_proyek')->unique();
            $table->string('nama_pelaksana');
            $table->boolean('status_aktif')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('pelanggan', function (Blueprint $table) {
            $table->id();
            $table->boolean('status_aktif')->default(true)->comment('1=aktif, 0=tidak aktif');
            $table->string('kode_pelanggan');
            $table->string('nama_pelanggan')->unique();
            $table->string('npwp')->nullable();
            $table->text('alamat')->nullable();
            $table->timestamps();
        });

        Schema::create('supplier', function (Blueprint $table) {
            $table->id();
            // Kolom base skema SiAkurat
            $table->boolean('status_aktif')->default(true)->comment('1=aktif, 0=tidak aktif');
            $table->string('kode_supplier', 100)->nullable();
            $table->string('nama_supplier', 200)->nullable();
            $table->string('email_supplier')->nullable();
            $table->text('alamat_supplier')->nullable();
            $table->string('kategori_supplier', 200)->nullable();

            // Kolom operasional restoran (resto_ais)
            $table->string('name', 150);
            $table->string('pic_name', 120)->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('commodity_category', 100)->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('bukubesar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coa_id')->constrained('coa');
            $table->unsignedBigInteger('sumber_id');
            $table->date('tanggal')->index();
            $table->unsignedSmallInteger('periode_tahun')->nullable();
            $table->unsignedTinyInteger('periode_bulan')->nullable();
            $table->string('nomer');
            $table->string('sumber_transaksi');
            $table->decimal('nominal', 18, 2);
            $table->string('tipe_mutasi');
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index(['coa_id', 'tanggal']);
            $table->index(['tanggal', 'coa_id', 'tipe_mutasi', 'nominal'], 'idx_covering_laporan');
        });

        Schema::create('jurnal_umum', function (Blueprint $table) {
            $table->id();
            $table->string('nomer')->unique();
            $table->date('tanggal');
            $table->text('keterangan')->nullable();
            $table->decimal('debit', 18, 2);
            $table->decimal('kredit', 18, 2);
            $table->timestamps();
        });

        Schema::create('jurnal_umum_rinci', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jurnal_umum_id')->constrained('jurnal_umum')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('coa_id')->constrained('coa');
            $table->foreignId('pelaksana_id')->nullable()->constrained('pelaksana')->nullOnDelete();
            $table->decimal('debit', 18, 2);
            $table->decimal('kredit', 18, 2);
            $table->unsignedBigInteger('pelanggan')->nullable();
            $table->unsignedBigInteger('supplier')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('jurnal_umum_template', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('jurnal_umum_template_rinci', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jurnal_umum_template_id')->constrained('jurnal_umum_template')->cascadeOnDelete();
            $table->foreignId('coa_id')->constrained('coa');
            $table->decimal('debit', 18, 2)->default(0);
            $table->decimal('kredit', 18, 2)->default(0);
            $table->string('catatan')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('kasbank_pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coa_id')->constrained('coa');
            $table->string('nomer')->unique();
            $table->date('tanggal');
            $table->text('keterangan')->nullable();
            $table->decimal('total', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('kasbank_pembayaran_rinci', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kasbank_pembayaran_id')->constrained('kasbank_pembayaran')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('coa_id')->constrained('coa');
            $table->foreignId('pelaksana_id')->nullable()->constrained('pelaksana')->nullOnDelete();
            $table->decimal('nominal', 18, 2)->default(0);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('kasbank_pembayaran_template', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->foreignId('coa_id')->nullable()->constrained('coa')->nullOnDelete();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('kasbank_pembayaran_template_rinci', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kasbank_pembayaran_template_id')->constrained('kasbank_pembayaran_template', 'id', 'fk_kb_bayar_tpl_id')->cascadeOnDelete();
            $table->foreignId('coa_id')->constrained('coa', 'id', 'fk_kb_bayar_tpl_coa');
            $table->decimal('nominal', 18, 2)->default(0);
            $table->string('catatan')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('kasbank_penerimaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coa_id')->constrained('coa');
            $table->string('nomer')->unique();
            $table->date('tanggal');
            $table->text('keterangan')->nullable();
            $table->decimal('total', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('kasbank_penerimaan_rinci', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kasbank_penerimaan_id')->constrained('kasbank_penerimaan')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('coa_id')->constrained('coa');
            $table->decimal('nominal', 18, 2)->default(0);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('kasbank_penerimaan_template', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->foreignId('coa_id')->nullable()->constrained('coa')->nullOnDelete();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('kasbank_penerimaan_template_rinci', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kasbank_penerimaan_template_id')->constrained('kasbank_penerimaan_template', 'id', 'fk_kb_pen_tpl_id')->cascadeOnDelete();
            $table->foreignId('coa_id')->constrained('coa', 'id', 'fk_kb_pen_tpl_coa');
            $table->decimal('nominal', 18, 2)->default(0);
            $table->string('catatan')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('saldo_akun', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coa_id')->constrained('coa')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('periode');
            $table->decimal('saldo_awal', 18, 2)->default(0);
            $table->decimal('total_debit', 18, 2)->default(0);
            $table->decimal('total_kredit', 18, 2)->default(0);
            $table->decimal('saldo_akhir', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('saldo_awal', function (Blueprint $table) {
            $table->id();
            $table->string('nomer', 50)->unique();
            $table->date('tanggal_cutoff');
            $table->text('keterangan')->nullable();
            $table->decimal('total_debit', 18, 2)->default(0);
            $table->decimal('total_kredit', 18, 2)->default(0);
            $table->string('status', 20)->default('draft');
            $table->timestamp('locked_at')->nullable();
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('saldo_awal_rinci', function (Blueprint $table) {
            $table->id();
            $table->foreignId('saldo_awal_id')->constrained('saldo_awal')->cascadeOnDelete();
            $table->foreignId('coa_id')->constrained('coa');
            $table->decimal('debit', 18, 2)->default(0);
            $table->decimal('kredit', 18, 2)->default(0);
            $table->string('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saldo_awal_rinci');
        Schema::dropIfExists('saldo_awal');
        Schema::dropIfExists('saldo_akun');
        Schema::dropIfExists('kasbank_penerimaan_template_rinci');
        Schema::dropIfExists('kasbank_penerimaan_template');
        Schema::dropIfExists('kasbank_penerimaan_rinci');
        Schema::dropIfExists('kasbank_penerimaan');
        Schema::dropIfExists('kasbank_pembayaran_template_rinci');
        Schema::dropIfExists('kasbank_pembayaran_template');
        Schema::dropIfExists('kasbank_pembayaran_rinci');
        Schema::dropIfExists('kasbank_pembayaran');
        Schema::dropIfExists('jurnal_umum_template_rinci');
        Schema::dropIfExists('jurnal_umum_template');
        Schema::dropIfExists('jurnal_umum_rinci');
        Schema::dropIfExists('jurnal_umum');
        Schema::dropIfExists('bukubesar');
        Schema::dropIfExists('supplier');
        Schema::dropIfExists('pelanggan');
        Schema::dropIfExists('pelaksana');
        Schema::dropIfExists('barang');
        Schema::dropIfExists('preferensi_perusahaan');
        Schema::dropIfExists('coa');
        Schema::dropIfExists('tipe_coa');
    }
};
