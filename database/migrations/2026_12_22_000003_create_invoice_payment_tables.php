<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan_pembelian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('supplier');
            $table->foreignId('pelanggan_id')->constrained('pelanggan');
            $table->integer('akun_diskon_id')->default(0);
            $table->integer('akun_ppn_id')->default(0);
            $table->integer('akun_biaya_kirim')->default(0);
            $table->integer('gudang_id')->default(0);
            $table->string('created_by')->nullable();
            $table->string('updated_by')->nullable();
            $table->string('nomer_pesanan')->unique();
            $table->integer('jatuh_tempo')->default(0)->comment('Menggunakan hari');
            $table->date('tanggal');
            $table->integer('ppn')->default(0);
            $table->decimal('nilai_ppn', 18, 2)->default(0);
            $table->decimal('biaya_kirim', 18, 2)->default(0);
            $table->decimal('diskon_persen', 8, 2)->default(0);
            $table->decimal('diskon_rupiah', 18, 2)->default(0);
            $table->decimal('grandtotal_sebelum_diskon', 18, 2)->default(0);
            $table->decimal('grandtotal_setelah_diskon', 18, 2)->default(0);
            $table->decimal('grandtotal_akhir', 18, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->integer('status_proses')->default(0)->comment('0=belum,1=sudah');
            $table->timestamps();
        });

        Schema::create('pesanan_pembelian_rinci', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_pembelian_id')->constrained('pesanan_pembelian')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('barang_id')->constrained('barang');
            $table->decimal('kuantitas', 12, 2)->default(0);
            $table->decimal('kuantitas_diterima', 12, 2)->default(0);
            $table->decimal('harga_barang', 18, 2)->default(0);
            $table->decimal('diskon_persen', 8, 2)->default(0);
            $table->decimal('diskon_rupiah', 18, 2)->default(0);
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->string('catatan')->nullable();
            $table->timestamps();
        });

        // Faktur Pembelian (tanpa kolom SIMRS: kategori_faktur, kode_bangsal)
        Schema::create('faktur_pembelian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->nullable()->constrained('supplier')->nullOnDelete();
            $table->foreignId('akun_hutang_id')->nullable()->constrained('coa')->nullOnDelete();
            $table->string('nomer_faktur')->unique();
            $table->date('tanggal_faktur');
            $table->date('tanggal_jatuh_tempo')->nullable();
            $table->date('tanggal_pesan')->nullable();
            $table->text('keterangan')->nullable();
            $table->decimal('nilai_ppn', 18, 2)->default(0);
            $table->decimal('biaya_kirim', 18, 2)->nullable()->default(0);
            $table->decimal('grandtotal', 18, 2)->default(0);
            $table->decimal('sudah_terbayar', 18, 2)->default(0);
            $table->string('status_proses')->default('0');
            $table->string('created_by')->nullable();
            $table->string('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('faktur_pembelian_rinci', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faktur_pembelian_id')->constrained('faktur_pembelian')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('coa_id')->nullable()->constrained('coa')->nullOnDelete();
            $table->decimal('kuantitas', 12, 2);
            $table->decimal('harga_barang', 18, 2);
            $table->decimal('diskon_rupiah', 18, 2)->nullable()->default(0);
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->string('kode_barang', 50)->nullable();
            $table->string('nama_barang', 200)->nullable();
            $table->string('satuan_barang', 50)->nullable();
            $table->string('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('pembayaran_pembelian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->nullable()->constrained('supplier')->nullOnDelete();
            $table->foreignId('akun_bank_id')->constrained('coa');
            $table->foreignId('akun_hutang_id')->nullable()->constrained('coa')->nullOnDelete();
            $table->foreignId('akun_potongan_admin_id')->nullable()->constrained('coa')->nullOnDelete();
            $table->string('created_by')->nullable();
            $table->string('updated_by')->nullable();
            $table->string('nomer_pembayaran')->unique();
            $table->date('tanggal');
            $table->decimal('total_bayar', 18, 2);
            $table->decimal('potongan_admin', 18, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('pembayaran_pembelian_rinci', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembayaran_pembelian_id')->constrained('pembayaran_pembelian')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('faktur_pembelian_id')->constrained('faktur_pembelian');
            $table->decimal('nominal_bayar', 18, 2);
            $table->timestamps();
        });

        // Faktur Penjualan (tanpa kolom SIMRS: pasien, dokter, poli, penjamin, rekam medis)
        Schema::create('faktur_penjualan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pelanggan_id')->constrained('pelanggan');
            $table->foreignId('ppn_id')->nullable()->constrained('ppn')->nullOnDelete();
            $table->foreignId('akun_piutang_id')->nullable()->constrained('coa')->nullOnDelete();
            $table->string('nomor_faktur')->unique();
            $table->date('tanggal_faktur');
            $table->string('keterangan')->nullable();
            $table->decimal('ppn_persen', 5, 2)->nullable()->default(0);
            $table->decimal('ppn_rupiah', 18, 2)->nullable()->default(0);
            $table->decimal('diskon_persen', 5, 2)->nullable();
            $table->decimal('diskon_rupiah', 18, 2)->nullable();
            $table->decimal('grandtotal', 18, 2)->default(0)->comment('Dengan PPN');
            $table->decimal('sudah_terbayar', 18, 2)->default(0)->comment('Nominal yang sudah dibayar');
            $table->integer('status_proses')->default(0)->comment('0: Belum | 1: Sudah');
            $table->string('created_by')->nullable();
            $table->string('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('faktur_penjualan_rinci', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faktur_penjualan_id')->constrained('faktur_penjualan')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('pelaksana_id')->nullable()->constrained('pelaksana')->nullOnDelete();
            $table->string('kode_proyek')->nullable()->index();
            $table->foreignId('coa_id')->nullable()->constrained('coa')->nullOnDelete();
            $table->decimal('kuantitas', 12, 2)->nullable();
            $table->decimal('harga', 18, 2)->nullable();
            $table->decimal('diskon_persen', 8, 2)->nullable();
            $table->decimal('diskon_rupiah', 18, 2)->nullable();
            $table->decimal('subtotal', 18, 2)->nullable();
            $table->string('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('penerimaan_penjualan', function (Blueprint $table) {
            $table->id();
            $table->string('created_by')->nullable();
            $table->string('updated_by')->nullable();
            $table->foreignId('pelanggan_id')->constrained('pelanggan');
            $table->foreignId('akun_bank_id')->constrained('coa');
            $table->foreignId('akun_piutang_id')->nullable()->constrained('coa')->nullOnDelete();
            $table->foreignId('akun_selisih_tarif_id')->nullable()->constrained('coa')->nullOnDelete();
            $table->string('nomer')->unique();
            $table->date('tanggal');
            $table->decimal('jumlah_pembayaran', 18, 2)->default(0);
            $table->decimal('selisih_tarif', 18, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('penerimaan_penjualan_rinci', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penerimaan_penjualan_id')->constrained('penerimaan_penjualan')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('faktur_penjualan_id')->constrained('faktur_penjualan');
            $table->decimal('nominal_bayar', 18, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penerimaan_penjualan_rinci');
        Schema::dropIfExists('penerimaan_penjualan');
        Schema::dropIfExists('faktur_penjualan_rinci');
        Schema::dropIfExists('faktur_penjualan');
        Schema::dropIfExists('pembayaran_pembelian_rinci');
        Schema::dropIfExists('pembayaran_pembelian');
        Schema::dropIfExists('faktur_pembelian_rinci');
        Schema::dropIfExists('faktur_pembelian');
        Schema::dropIfExists('pesanan_pembelian_rinci');
        Schema::dropIfExists('pesanan_pembelian');
    }
};
