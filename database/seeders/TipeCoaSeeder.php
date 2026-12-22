<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TipeCoaSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['status_aktif' => 1, 'nama' => 'Kasbank', 'created_at' => '2025-07-18 07:35:57', 'updated_at' => '2025-07-18 07:35:57'],
            ['status_aktif' => 1, 'nama' => 'Akun Piutang', 'created_at' => '2025-07-18 07:35:57', 'updated_at' => '2025-07-18 07:35:57'],
            ['status_aktif' => 1, 'nama' => 'Persediaan', 'created_at' => '2025-07-18 07:35:57', 'updated_at' => '2025-07-18 07:35:57'],
            ['status_aktif' => 1, 'nama' => 'Aktiva Lancar lainnya', 'created_at' => '2025-07-18 07:35:57', 'updated_at' => '2025-07-18 07:35:57'],
            ['status_aktif' => 1, 'nama' => 'Akumulasi Penyusutan', 'created_at' => '2025-07-18 07:35:57', 'updated_at' => '2025-07-18 07:35:57'],
            ['status_aktif' => 1, 'nama' => 'Aktiva Lainnya', 'created_at' => '2025-07-18 07:35:57', 'updated_at' => '2025-07-18 07:35:57'],
            ['status_aktif' => 1, 'nama' => 'Akun Hutang', 'created_at' => '2025-07-18 07:35:57', 'updated_at' => '2025-07-18 07:35:57'],
            ['status_aktif' => 1, 'nama' => 'Hutang Lancar lainnya', 'created_at' => '2025-07-18 07:35:57', 'updated_at' => '2025-07-18 07:35:57'],
            ['status_aktif' => 1, 'nama' => 'Hutang Jangka Panjang', 'created_at' => '2025-07-18 07:35:57', 'updated_at' => '2025-07-18 07:35:57'],
            ['status_aktif' => 1, 'nama' => 'Ekuitas', 'created_at' => '2025-07-18 07:35:57', 'updated_at' => '2025-07-18 07:35:57'],
            ['status_aktif' => 1, 'nama' => 'Pendapatan', 'created_at' => '2025-07-18 07:35:57', 'updated_at' => '2025-07-18 07:35:57'],
            ['status_aktif' => 1, 'nama' => 'Beban Pokok Penjualan', 'created_at' => '2025-07-18 07:35:57', 'updated_at' => '2025-07-18 07:35:57'],
            ['status_aktif' => 1, 'nama' => 'Beban', 'created_at' => '2025-07-18 07:35:57', 'updated_at' => '2025-07-18 07:35:57'],
            ['status_aktif' => 1, 'nama' => 'Beban lain', 'created_at' => '2025-07-18 07:35:57', 'updated_at' => '2025-07-18 07:35:57'],
            ['status_aktif' => 1, 'nama' => 'Pendapatan lain', 'created_at' => '2025-07-18 07:35:57', 'updated_at' => '2025-07-18 07:35:57'],
            ['status_aktif' => 1, 'nama' => 'Piutang Usaha', 'created_at' => '2025-07-18 07:35:57', 'updated_at' => '2025-07-18 07:35:57'],
            ['status_aktif' => 1, 'nama' => 'Utang Usaha', 'created_at' => '2025-07-18 07:35:57', 'updated_at' => '2025-07-18 07:35:57'],
            ['status_aktif' => 1, 'nama' => 'Aset Lancar lainnya', 'created_at' => '2025-07-18 07:35:57', 'updated_at' => '2025-07-18 07:35:57'],
            ['status_aktif' => 1, 'nama' => 'Aset Tetap', 'created_at' => '2025-07-18 07:35:57', 'updated_at' => '2025-07-18 07:35:57'],
            ['status_aktif' => 1, 'nama' => 'Liabilitas Jangka Pendek', 'created_at' => '2025-07-18 07:35:57', 'updated_at' => '2025-07-18 07:35:57'],
        ];

        foreach ($items as $item) {
            DB::table('tipe_coa')->updateOrInsert(
                ['nama' => $item['nama']],
                $item
            );
        }
    }
}
