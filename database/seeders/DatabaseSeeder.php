<?php

namespace Database\Seeders;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\PaymentMethod;
use App\Models\ReservationCategory;
use App\Models\RestaurantSetting;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            TipeCoaSeeder::class,
            CoaSeeder::class,
        ]);

        $roleIds = [];
        $roles = [
            ['kode' => 'owner', 'nama' => 'Owner', 'deskripsi' => 'Pemilik restoran dengan akses penuh', 'is_system' => true],
            ['kode' => 'supervisor', 'nama' => 'Supervisor (SPV)', 'deskripsi' => 'Supervisor operasional restoran', 'is_system' => true],
            ['kode' => 'kasir', 'nama' => 'Staff — Kasir', 'deskripsi' => 'Operator POS dan kasir', 'is_system' => true],
            ['kode' => 'gudang', 'nama' => 'Staff — Gudang/Dapur', 'deskripsi' => 'Pengelolaan stok, pembelian, dan dapur', 'is_system' => true],
            ['kode' => 'pelayan', 'nama' => 'Staff — Pelayan', 'deskripsi' => 'Pelayanan dan reservasi acara', 'is_system' => true],
        ];
        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(
                ['kode' => $role['kode']],
                array_merge($role, ['created_at' => now(), 'updated_at' => now()])
            );
            $roleIds[$role['kode']] = DB::table('roles')->where('kode', $role['kode'])->value('id');
        }

        $shiftPagi = WorkShift::firstOrCreate(
            ['name' => 'Shift Pagi'],
            ['start_time' => '07:00:00', 'end_time' => '15:00:00', 'late_tolerance_minutes' => 15, 'is_active' => true]
        );
        $shiftSore = WorkShift::firstOrCreate(
            ['name' => 'Shift Sore'],
            ['start_time' => '14:00:00', 'end_time' => '22:00:00', 'late_tolerance_minutes' => 15, 'is_active' => true]
        );
        $shiftFull = WorkShift::firstOrCreate(
            ['name' => 'Full Day'],
            ['start_time' => '08:00:00', 'end_time' => '17:00:00', 'late_tolerance_minutes' => 15, 'is_active' => true]
        );

        RestaurantSetting::current();

        $users = [
            [
                'username' => 'owner',
                'email' => 'owner@buais.id',
                'phone' => '081234567890',
                'password' => 'password',
                'role' => 'owner',
                'default_shift_id' => $shiftFull->id,
                'base_salary' => 0,
                'joined_at' => '2025-01-01',
                'is_active' => true,
            ],
            [
                'username' => 'spv',
                'email' => 'spv@buais.id',
                'phone' => '081234567891',
                'password' => 'password',
                'role' => 'supervisor',
                'default_shift_id' => $shiftPagi->id,
                'base_salary' => 3800000,
                'joined_at' => '2025-02-01',
                'is_active' => true,
            ],
            [
                'username' => 'kasir',
                'email' => 'kasir@buais.id',
                'phone' => '081234567892',
                'password' => 'password',
                'role' => 'kasir',
                'default_shift_id' => $shiftPagi->id,
                'base_salary' => 2600000,
                'joined_at' => '2025-03-10',
                'is_active' => true,
            ],
            [
                'username' => 'gudang',
                'email' => 'gudang@buais.id',
                'phone' => '081234567893',
                'password' => 'password',
                'role' => 'gudang',
                'default_shift_id' => $shiftPagi->id,
                'base_salary' => 2500000,
                'joined_at' => '2025-03-15',
                'is_active' => true,
            ],
            [
                'username' => 'pelayan',
                'email' => 'pelayan@buais.id',
                'phone' => '081234567894',
                'password' => 'password',
                'role' => 'pelayan',
                'default_shift_id' => $shiftSore->id,
                'base_salary' => 2400000,
                'joined_at' => '2025-04-01',
                'is_active' => true,
            ],
        ];

        foreach ($users as $userData) {
            $userData['name'] = $userData['username'];
            $userData['nama_lengkap'] = ucfirst($userData['username']);
            $userData['role_id'] = $roleIds[$userData['role']] ?? null;
            User::firstOrCreate(['username' => $userData['username']], $userData);
        }

        foreach (['Wedding', 'Arisan', 'Corporate Meeting', 'Syukuran', 'Ulang Tahun'] as $index => $categoryName) {
            ReservationCategory::firstOrCreate(
                ['name' => $categoryName],
                ['sort_order' => $index + 1, 'is_active' => true]
            );
        }

        $paymentMethods = [
            ['name' => 'Tunai', 'type' => 'cash', 'account_info' => 'Laci Kasir Utama', 'requires_reference' => false, 'sort_order' => 1, 'is_active' => true],
            ['name' => 'QRIS', 'type' => 'non_cash', 'account_info' => 'QRIS Dinamis / Statis Bu Ais', 'requires_reference' => false, 'sort_order' => 2, 'is_active' => true],
            ['name' => 'Mesin EDC', 'type' => 'non_cash', 'account_info' => 'Terminal EDC BCA / Mandiri', 'requires_reference' => true, 'sort_order' => 3, 'is_active' => true],
            ['name' => 'Transfer Bank Manual', 'type' => 'non_cash', 'account_info' => 'BCA 1234567890 a.n. Bu Ais', 'requires_reference' => true, 'sort_order' => 4, 'is_active' => true],
        ];

        foreach ($paymentMethods as $pm) {
            PaymentMethod::firstOrCreate(['name' => $pm['name']], $pm);
        }

        $catLauk = MenuCategory::firstOrCreate(['name' => 'Lauk Utama'], ['sort_order' => 1, 'is_active' => true]);
        $catSayur = MenuCategory::firstOrCreate(['name' => 'Sayur & Tumisan'], ['sort_order' => 2, 'is_active' => true]);
        $catSambal = MenuCategory::firstOrCreate(['name' => 'Sambal & Pelengkap'], ['sort_order' => 3, 'is_active' => true]);
        $catMinuman = MenuCategory::firstOrCreate(['name' => 'Minuman Café'], ['sort_order' => 4, 'is_active' => true]);
        $catPaket = MenuCategory::firstOrCreate(['name' => 'Paket Menu'], ['sort_order' => 5, 'is_active' => true]);

        $items = [
            ['code' => 'LK-001', 'name' => 'Ayam Goreng Lengkuas', 'category_id' => $catLauk->id, 'type' => 'single_portion', 'selling_price' => 18000, 'stock_qty' => 24, 'low_stock_threshold' => 8],
            ['code' => 'LK-002', 'name' => 'Rendang Daging Sapi', 'category_id' => $catLauk->id, 'type' => 'single_portion', 'selling_price' => 26000, 'stock_qty' => 4, 'low_stock_threshold' => 6],
            ['code' => 'LK-003', 'name' => 'Ikan Kembung Balado', 'category_id' => $catLauk->id, 'type' => 'single_portion', 'selling_price' => 16000, 'stock_qty' => 0, 'low_stock_threshold' => 5],
            ['code' => 'SY-001', 'name' => 'Sayur Asem Jakarta', 'category_id' => $catSayur->id, 'type' => 'single_portion', 'selling_price' => 8000, 'stock_qty' => 18, 'low_stock_threshold' => 5],
            ['code' => 'SY-002', 'name' => 'Tumis Kangkung Terasi', 'category_id' => $catSayur->id, 'type' => 'single_portion', 'selling_price' => 9000, 'stock_qty' => 3, 'low_stock_threshold' => 5],
            ['code' => 'SM-001', 'name' => 'Sambal Terasi Dadak', 'category_id' => $catSambal->id, 'type' => 'single_portion', 'selling_price' => 4000, 'stock_qty' => 35, 'low_stock_threshold' => 10],
            ['code' => 'MN-001', 'name' => 'Es Kopi Susu Bu Ais', 'category_id' => $catMinuman->id, 'type' => 'single_portion', 'selling_price' => 18000, 'stock_qty' => 20, 'low_stock_threshold' => 5],
            ['code' => 'PK-001', 'name' => 'Paket Hemat Ayam + Sayur + Teh', 'category_id' => $catPaket->id, 'type' => 'package', 'selling_price' => 28000, 'stock_qty' => 0, 'low_stock_threshold' => 0, 'package_items' => ['Nasi Putih', 'Ayam Goreng Lengkuas', 'Sayur Asem', 'Es Teh Manis']],
        ];

        foreach ($items as $item) {
            MenuItem::firstOrCreate(['code' => $item['code']], $item);
        }

        Supplier::firstOrCreate(
            ['nama_supplier' => 'UD Sumber Pangan Segar'],
            ['kode_supplier' => 'SUP-0001', 'pic_name' => 'Pak Hendra', 'phone' => '081398765432', 'alamat_supplier' => 'Pasar Induk Blok C-12', 'kategori_supplier' => 'Daging & Ayam', 'status_aktif' => true]
        );
        Supplier::firstOrCreate(
            ['nama_supplier' => 'Tani Makmur Sayur'],
            ['kode_supplier' => 'SUP-0002', 'pic_name' => 'Bu Sari', 'phone' => '081311223344', 'alamat_supplier' => 'Jl. Kebun Raya No. 45', 'kategori_supplier' => 'Sayuran & Bumbu', 'status_aktif' => true]
        );

        $payrollComponents = [
            ['name' => 'Tunjangan Uang Makan', 'type' => 'addition', 'calculation_scheme' => 'per_present_day', 'default_amount' => 20000, 'is_active' => true],
            ['name' => 'Tunjangan Transport', 'type' => 'addition', 'calculation_scheme' => 'per_present_day', 'default_amount' => 15000, 'is_active' => true],
            ['name' => 'Kompensasi Lembur', 'type' => 'addition', 'calculation_scheme' => 'per_overtime_hour', 'default_amount' => 25000, 'is_active' => true],
            ['name' => 'Penalti Keterlambatan', 'type' => 'deduction', 'calculation_scheme' => 'per_late_count', 'default_amount' => 15000, 'is_active' => true],
            ['name' => 'Potongan Alpha', 'type' => 'deduction', 'calculation_scheme' => 'per_alpha_day', 'default_amount' => 100000, 'is_active' => true],
        ];

        foreach ($payrollComponents as $pc) {
            \App\Models\PayrollComponent::firstOrCreate(['name' => $pc['name']], $pc);
        }
    }
}
