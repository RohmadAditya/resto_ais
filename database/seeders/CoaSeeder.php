<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoaSeeder extends Seeder
{
    public function run(): void
    {
        $tipeMap = DB::table('tipe_coa')->pluck('id', 'nama');
        $now = now();

        $accounts = [
            // 1. Aset / Kasbank
            ['kode' => '1-1000', 'nama' => 'Kas & Bank', 'tipe_coa' => 'Kasbank', 'is_postable' => false, 'parent_kode' => null],
            ['kode' => '1-1001', 'nama' => 'Kas Laci Kasir', 'tipe_coa' => 'Kasbank', 'is_postable' => true, 'parent_kode' => '1-1000', 'arus_kas_aktivitas' => 'Operasional', 'arus_kas_kelompok' => 'Kas'],
            ['kode' => '1-1002', 'nama' => 'Bank / QRIS / EDC', 'tipe_coa' => 'Kasbank', 'is_postable' => true, 'parent_kode' => '1-1000', 'arus_kas_aktivitas' => 'Operasional', 'arus_kas_kelompok' => 'Bank'],
            ['kode' => '1-1200', 'nama' => 'Piutang Usaha', 'tipe_coa' => 'Akun Piutang', 'is_postable' => false, 'parent_kode' => null],
            ['kode' => '1-1201', 'nama' => 'Piutang Reservasi & Katering', 'tipe_coa' => 'Akun Piutang', 'is_postable' => true, 'parent_kode' => '1-1200'],

            // 2. Liabilitas
            ['kode' => '2-1000', 'nama' => 'Hutang Lancar', 'tipe_coa' => 'Akun Hutang', 'is_postable' => false, 'parent_kode' => null],
            ['kode' => '2-1001', 'nama' => 'Utang Usaha Supplier', 'tipe_coa' => 'Akun Hutang', 'is_postable' => true, 'parent_kode' => '2-1000'],
            ['kode' => '2-1101', 'nama' => 'Utang Pajak PB1', 'tipe_coa' => 'Hutang Lancar lainnya', 'is_postable' => true, 'parent_kode' => '2-1000'],
            ['kode' => '2-1201', 'nama' => 'Uang Muka / DP Reservasi', 'tipe_coa' => 'Hutang Lancar lainnya', 'is_postable' => true, 'parent_kode' => '2-1000'],

            // 3. Ekuitas
            ['kode' => '3-1001', 'nama' => 'Modal Pemilik', 'tipe_coa' => 'Ekuitas', 'is_postable' => true, 'parent_kode' => null],

            // 4. Pendapatan
            ['kode' => '4-1000', 'nama' => 'Pendapatan Usaha', 'tipe_coa' => 'Pendapatan', 'is_postable' => false, 'parent_kode' => null],
            ['kode' => '4-1001', 'nama' => 'Pendapatan Penjualan POS', 'tipe_coa' => 'Pendapatan', 'is_postable' => true, 'parent_kode' => '4-1000', 'arus_kas_aktivitas' => 'Operasional', 'arus_kas_kelompok' => 'Penerimaan Penjualan'],
            ['kode' => '4-1002', 'nama' => 'Pendapatan Reservasi & Katering', 'tipe_coa' => 'Pendapatan', 'is_postable' => true, 'parent_kode' => '4-1000', 'arus_kas_aktivitas' => 'Operasional', 'arus_kas_kelompok' => 'Penerimaan Reservasi'],

            // 5. Beban Pokok Penjualan (HPP)
            ['kode' => '5-1000', 'nama' => 'Beban Pokok Penjualan', 'tipe_coa' => 'Beban Pokok Penjualan', 'is_postable' => false, 'parent_kode' => null],
            ['kode' => '5-1001', 'nama' => 'Pembelian Bahan Baku Dapur', 'tipe_coa' => 'Beban Pokok Penjualan', 'is_postable' => true, 'parent_kode' => '5-1000', 'arus_kas_aktivitas' => 'Operasional', 'arus_kas_kelompok' => 'Pembayaran Supplier'],

            // 6. Beban Operasional
            ['kode' => '6-1000', 'nama' => 'Beban Operasional', 'tipe_coa' => 'Beban', 'is_postable' => false, 'parent_kode' => null],
            ['kode' => '6-1001', 'nama' => 'Beban Gaji & Tunjangan Karyawan', 'tipe_coa' => 'Beban', 'is_postable' => true, 'parent_kode' => '6-1000', 'arus_kas_aktivitas' => 'Operasional', 'arus_kas_kelompok' => 'Pembayaran Gaji'],
            ['kode' => '6-1002', 'nama' => 'Beban Kerugian Waste / Basi', 'tipe_coa' => 'Beban', 'is_postable' => true, 'parent_kode' => '6-1000'],
        ];

        $idsByKode = [];
        foreach ($accounts as $acc) {
            $parentId = $acc['parent_kode'] ? ($idsByKode[$acc['parent_kode']] ?? null) : null;
            DB::table('coa')->updateOrInsert(
                ['kode' => $acc['kode']],
                [
                    'status_aktif' => 1,
                    'parent_coa' => $parentId,
                    'tipe_coa_id' => $tipeMap[$acc['tipe_coa']] ?? null,
                    'tipe_coa' => $acc['tipe_coa'],
                    'arus_kas_aktivitas' => $acc['arus_kas_aktivitas'] ?? null,
                    'arus_kas_kelompok' => $acc['arus_kas_kelompok'] ?? null,
                    'nama' => $acc['nama'],
                    'is_postable' => $acc['is_postable'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
            $idsByKode[$acc['kode']] = DB::table('coa')->where('kode', $acc['kode'])->value('id');
        }
    }
}
