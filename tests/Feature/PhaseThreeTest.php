<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\PaymentMethod;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseThreeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_reservation_creation_is_isolated_from_kitchen_portion_stock(): void
    {
        $pelayan = User::where('username', 'pelayan')->firstOrFail();
        $menuBefore = MenuItem::where('code', 'LK-001')->firstOrFail()->stock_qty;

        $this->actingAs($pelayan)->post('/reservasi', [
            'customer_name' => 'Keluarga Bapak Hartono',
            'customer_phone' => '081299887766',
            'event_category' => 'Wedding',
            'event_date' => now()->addDays(5)->format('Y-m-d'),
            'event_time' => '11:00',
            'catering_package' => 'Paket Prasmanan Gold',
            'pax_count' => 100,
            'price_per_pax' => 50000,
            'payment_due_date' => now()->addDays(3)->format('Y-m-d'),
        ])->assertRedirect('/reservasi');

        $reservation = Reservation::firstOrFail();
        $this->assertEquals(5000000, (float) $reservation->total_contract_value);
        $this->assertEquals($menuBefore, MenuItem::where('code', 'LK-001')->firstOrFail()->stock_qty);
    }

    public function test_dp_settlement_and_cancellation_refund_flow_with_over_refund_guard(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();
        $transfer = PaymentMethod::where('name', 'Transfer Bank Manual')->firstOrFail();

        $this->actingAs($owner)->post('/reservasi', [
            'customer_name' => 'Ibu Dewi',
            'customer_phone' => '081233445566',
            'event_category' => 'Arisan',
            'event_date' => now()->addDays(4)->format('Y-m-d'),
            'event_time' => '13:00',
            'catering_package' => 'Paket Arisan Hemat',
            'pax_count' => 40,
            'price_per_pax' => 40000, // 1.600.000
        ])->assertRedirect('/reservasi');

        $reservation = Reservation::firstOrFail();

        // Record DP 500.000
        $this->actingAs($owner)->post("/reservasi/{$reservation->id}/pembayaran", [
            'payment_type' => 'dp',
            'payment_method_id' => $transfer->id,
            'amount' => 500000,
            'payment_date' => now()->format('Y-m-d'),
        ])->assertRedirect();

        $reservation->refresh();
        $this->assertEquals(500000, $reservation->netPaid());
        $this->assertEquals(1100000, $reservation->remainingBalance());
        $this->assertEquals('DP Diterima', $reservation->receivableStatus());

        // Cancel reservation
        $this->actingAs($owner)->put("/reservasi/{$reservation->id}", [
            'customer_name' => $reservation->customer_name,
            'customer_phone' => $reservation->customer_phone,
            'event_category' => $reservation->event_category,
            'event_date' => $reservation->event_date->format('Y-m-d'),
            'event_time' => '13:00',
            'catering_package' => $reservation->catering_package,
            'pax_count' => 40,
            'price_per_pax' => 40000,
            'status' => 'cancelled',
        ])->assertRedirect('/reservasi');

        // Over-refund > 500.000 rejected
        $this->actingAs($owner)->post("/reservasi/{$reservation->id}/refund", [
            'amount' => 600000,
            'payment_date' => now()->format('Y-m-d'),
        ])->assertSessionHasErrors('amount');

        // Valid refund 500.000
        $this->actingAs($owner)->post("/reservasi/{$reservation->id}/refund", [
            'payment_method_id' => $transfer->id,
            'amount' => 500000,
            'payment_date' => now()->format('Y-m-d'),
            'notes' => 'Batal karena pindah tanggal',
        ])->assertRedirect();

        $reservation->refresh();
        $this->assertEquals(0, $reservation->netPaid());
        $this->assertEquals(500000, $reservation->totalRefunded());
        $this->assertEquals('Direfund', $reservation->receivableStatus());
    }

    public function test_waiter_has_readonly_payment_status_access_and_cannot_mutate_or_view_report(): void
    {
        $pelayan = User::where('username', 'pelayan')->firstOrFail();
        $spv = User::where('username', 'spv')->firstOrFail();

        $this->actingAs($pelayan)->post('/reservasi', [
            'customer_name' => 'PT Maju Bersama',
            'customer_phone' => '081111222233',
            'event_category' => 'Corporate Meeting',
            'event_date' => now()->addDays(2)->format('Y-m-d'),
            'event_time' => '09:00',
            'catering_package' => 'Paket Meeting',
            'pax_count' => 30,
            'price_per_pax' => 45000,
        ]);

        $reservation = Reservation::firstOrFail();

        // Pelayan can view payment status
        $this->actingAs($pelayan)->get('/reservasi/pembayaran')->assertOk();

        // Pelayan forbidden from mutating payment/refund or viewing report
        $this->actingAs($pelayan)->post("/reservasi/{$reservation->id}/pembayaran", [
            'payment_type' => 'dp',
            'amount' => 100000,
            'payment_date' => now()->format('Y-m-d'),
        ])->assertForbidden();

        $this->actingAs($pelayan)->get('/reservasi/laporan')->assertForbidden();

        // Supervisor can view report & export CSV
        $this->actingAs($spv)->get('/reservasi/laporan')->assertOk();
        $this->actingAs($spv)->get('/reservasi/laporan/ekspor')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
