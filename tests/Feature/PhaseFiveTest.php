<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\PaymentMethod;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_owner_sees_all_7_report_cards_while_supervisor_sees_only_4_operational_cards(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();
        $spv = User::where('username', 'spv')->firstOrFail();

        $this->actingAs($owner)->get('/pusat-laporan')
            ->assertOk()
            ->assertSee('Laba Rugi (Profit &amp; Loss)', false)
            ->assertSee('Arus Kas (Cash Flow)', false)
            ->assertSee('Absensi &amp; Payroll', false)
            ->assertSee('Penjualan Harian (POS)');

        $this->actingAs($spv)->get('/pusat-laporan')
            ->assertOk()
            ->assertDontSee('Laba Rugi (Profit &amp; Loss)', false)
            ->assertDontSee('Arus Kas (Cash Flow)', false)
            ->assertDontSee('Absensi &amp; Payroll', false)
            ->assertSee('Penjualan Harian (POS)')
            ->assertSee('Stok &amp; Waste (Dapur)', false);

        // Supervisor blocked from Owner-only report details & exports
        $this->actingAs($spv)->get('/pusat-laporan/laba-rugi')->assertForbidden();
        $this->actingAs($spv)->get('/pusat-laporan/arus-kas')->assertForbidden();
        $this->actingAs($spv)->get('/pusat-laporan/absensi-payroll')->assertForbidden();
        $this->actingAs($spv)->get('/pusat-laporan/laba-rugi/ekspor')->assertForbidden();

        // Supervisor allowed on operational reports & export
        $this->actingAs($spv)->get('/pusat-laporan/penjualan-pos')->assertOk();
        $this->actingAs($spv)->get('/pusat-laporan/penjualan-pos/ekspor')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_profit_and_loss_report_consolidates_pos_purchases_and_waste(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();
        $kasir = User::where('username', 'kasir')->firstOrFail();
        $gudang = User::where('username', 'gudang')->firstOrFail();

        $menu = MenuItem::where('code', 'LK-001')->firstOrFail(); // 18.000
        $qris = PaymentMethod::where('name', 'QRIS')->firstOrFail();

        // POS Sale: 2 * 18.000 = 36.000 + PB1 10% (3.600) = 39.600
        $this->actingAs($kasir)->postJson('/pos/checkout', [
            'items' => [['menu_item_id' => $menu->id, 'quantity' => 2]],
            'payment_method_id' => $qris->id,
        ])->assertOk();

        // Waste: 1 * 18.000 = 18.000
        $this->actingAs($gudang)->post('/waste', [
            'menu_item_id' => $menu->id,
            'quantity' => 1,
            'waste_reason' => 'basi',
        ])->assertRedirect('/waste');

        // Owner views Profit & Loss
        $this->actingAs($owner)->get('/pusat-laporan/laba-rugi?preset=today')
            ->assertOk()
            ->assertSee('39.600')
            ->assertSee('18.000')
            ->assertSee('21.600'); // Net profit: 39.600 - 18.000

        $this->actingAs($owner)->get('/pusat-laporan/laba-rugi/ekspor?preset=today')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
