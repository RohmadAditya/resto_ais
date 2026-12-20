<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\PaymentMethod;
use App\Models\PayrollComponent;
use App\Models\PayrollRecord;
use App\Models\PosTransaction;
use App\Models\Purchase;
use App\Models\Reservation;
use App\Models\StockMovementWaste;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WorkShift;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataTablesTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->owner = User::where('username', 'owner')->firstOrFail();

        $supplier = Supplier::firstOrFail();
        $menu = MenuItem::where('type', 'single_portion')->firstOrFail();
        $method = PaymentMethod::firstOrFail();
        $shift = WorkShift::firstOrFail();
        $kasir = User::where('username', 'kasir')->firstOrFail();

        PosTransaction::create([
            'transaction_code' => 'TRX-TEST-001',
            'cashier_id' => $kasir->id,
            'payment_method_id' => $method->id,
            'payment_method_name_snapshot' => $method->name,
            'subtotal' => 18000,
            'pb1_rate_snapshot' => 10,
            'pb1_amount' => 1800,
            'grand_total' => 19800,
            'cash_received' => 20000,
            'change_amount' => 200,
            'status' => 'completed',
        ]);

        $purchase = Purchase::create([
            'purchase_code' => 'PO-TEST-001',
            'supplier_id' => $supplier->id,
            'purchase_date' => now()->format('Y-m-d'),
            'total_cost' => 150000,
            'status' => 'paid',
            'created_by' => $this->owner->id,
        ]);
        $purchase->items()->create([
            'item_name' => 'Beras Pandan Wangi',
            'quantity' => 10,
            'unit' => 'kg',
            'total_cost' => 150000,
        ]);

        StockMovementWaste::create([
            'menu_item_id' => $menu->id,
            'type' => 'waste',
            'quantity_change' => -2,
            'stock_before' => $menu->stock_qty,
            'stock_after' => max(0, $menu->stock_qty - 2),
            'waste_reason' => 'basi',
            'unit_selling_price_snapshot' => $menu->selling_price,
            'estimated_loss_amount' => $menu->selling_price * 2,
            'notes' => 'Uji waste',
            'created_by' => $this->owner->id,
        ]);

        Reservation::create([
            'reservation_code' => 'RSV-TEST-001',
            'customer_name' => 'Bapak Hendra',
            'customer_phone' => '081200001111',
            'event_category' => 'Arisan',
            'event_date' => now()->addDays(7)->format('Y-m-d'),
            'event_time' => '11:00:00',
            'catering_package' => 'Paket Arisan A',
            'pax_count' => 30,
            'price_per_pax' => 35000,
            'total_contract_value' => 1050000,
            'status' => 'scheduled',
            'created_by' => $this->owner->id,
        ]);

        Attendance::create([
            'employee_id' => $kasir->id,
            'attendance_date' => now()->format('Y-m-d'),
            'shift_id' => $shift->id,
            'shift_name_snapshot' => $shift->name,
            'shift_start_snapshot' => $shift->start_time,
            'shift_end_snapshot' => $shift->end_time,
            'clock_in_at' => now()->subHours(8),
            'clock_out_at' => now(),
            'work_duration_minutes' => 480,
            'status' => 'on_time',
            'approved_overtime_hours' => 1,
        ]);

        PayrollRecord::create([
            'employee_id' => $kasir->id,
            'period_month' => now()->month,
            'period_year' => now()->year,
            'present_days' => 1,
            'late_days' => 0,
            'alpha_days' => 0,
            'approved_overtime_hours' => 1,
            'base_salary' => 2600000,
            'total_additions' => 60000,
            'total_deductions' => 0,
            'adjustment_amount' => 0,
            'net_salary' => 2660000,
            'status' => 'draft',
        ]);
    }

    public function test_all_14_main_list_pages_render_html_and_return_server_side_datatables_json(): void
    {
        $endpoints = [
            '/master/kategori-menu',
            '/master/menu-paket',
            '/master/supplier',
            '/master/metode-pembayaran',
            '/master/pegawai',
            '/riwayat-transaksi',
            '/pembelian',
            '/stok-porsi',
            '/waste',
            '/reservasi',
            '/reservasi/pembayaran',
            '/rekap-kehadiran',
            '/komponen-gaji',
            '/payroll?month='.now()->month.'&year='.now()->year,
        ];

        foreach ($endpoints as $endpoint) {
            // Normal HTML view
            $this->actingAs($this->owner)
                ->get($endpoint)
                ->assertOk();

            // AJAX DataTables JSON
            $separator = str_contains($endpoint, '?') ? '&' : '?';
            $ajaxUrl = $endpoint.$separator.'draw=1&start=0&length=10';

            $response = $this->actingAs($this->owner)
                ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
                ->getJson($ajaxUrl);

            $response->assertOk()
                ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
                ->assertJsonMissingPath('error')
                ->assertJsonPath('draw', 1);

            $this->assertGreaterThan(0, $response->json('recordsTotal'), "Expected recordsTotal > 0 for {$endpoint}");
        }
    }

    public function test_server_side_search_and_filters_work_correctly(): void
    {
        $category = MenuCategory::firstOrFail();
        $res = $this->actingAs($this->owner)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson('/master/kategori-menu?draw=2&start=0&length=10&'.http_build_query([
                'search' => ['value' => $category->name, 'regex' => 'false'],
                'columns' => [
                    ['data' => 'sort_order', 'name' => 'sort_order', 'searchable' => 'true', 'orderable' => 'true'],
                    ['data' => 'name', 'name' => 'name', 'searchable' => 'true', 'orderable' => 'true'],
                ],
            ]));

        $res->assertOk()
            ->assertJsonPath('draw', 2)
            ->assertJsonPath('recordsFiltered', 1);

        // Payroll AJAX returns dynamic totalPayrollExpenseFormatted
        $payrollRes = $this->actingAs($this->owner)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson('/payroll?draw=1&start=0&length=10&month='.now()->month.'&year='.now()->year);

        $payrollRes->assertOk()
            ->assertJsonStructure(['totalPayrollExpenseFormatted']);
        $this->assertEquals('Rp 2.660.000', $payrollRes->json('totalPayrollExpenseFormatted'));

        // Filter supplier on purchases returns 0 when non-existent supplier_id passed
        $purchaseRes = $this->actingAs($this->owner)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson('/pembelian?draw=1&start=0&length=10&supplier_id=999999');

        $purchaseRes->assertOk()
            ->assertJsonPath('recordsFiltered', 0);

        // RBAC still blocks unauthorized AJAX requests
        $kasir = User::where('username', 'kasir')->firstOrFail();
        $this->actingAs($kasir)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson('/master/pegawai?draw=1&start=0&length=10')
            ->assertForbidden();

        // Components check
        $this->assertGreaterThan(0, PayrollComponent::count());
    }
}
