<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\PaymentMethod;
use App\Models\PosTransaction;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseTwoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_pos_checkout_calculates_pb1_and_deducts_only_single_portion_stock(): void
    {
        $kasir = User::where('username', 'kasir')->firstOrFail();
        $singleItem = MenuItem::where('code', 'LK-001')->firstOrFail(); // stock 24, price 18000
        $packageItem = MenuItem::where('code', 'PK-001')->firstOrFail(); // package, price 28000
        $cashMethod = PaymentMethod::where('type', 'cash')->firstOrFail();

        $initialStock = $singleItem->stock_qty;

        $response = $this->actingAs($kasir)->postJson('/pos/checkout', [
            'items' => [
                ['menu_item_id' => $singleItem->id, 'quantity' => 2],
                ['menu_item_id' => $packageItem->id, 'quantity' => 1],
            ],
            'payment_method_id' => $cashMethod->id,
            'cash_received' => 100000,
        ]);

        $response->assertOk()->assertJsonStructure(['transaction_id', 'transaction_code', 'receipt_url']);

        // Subtotal = 2*18000 + 28000 = 64000; PB1 10% = 6400; Grand Total = 70400
        $tx = PosTransaction::findOrFail($response->json('transaction_id'));
        $this->assertEquals(64000, (float) $tx->subtotal);
        $this->assertEquals(10.00, (float) $tx->pb1_rate_snapshot);
        $this->assertEquals(6400, (float) $tx->pb1_amount);
        $this->assertEquals(70400, (float) $tx->grand_total);
        $this->assertEquals(29600, (float) $tx->change_amount);

        // Single portion stock deducted, package untouched
        $this->assertEquals($initialStock - 2, $singleItem->fresh()->stock_qty);
        $this->assertEquals(0, $packageItem->fresh()->stock_qty);
    }

    public function test_pos_checkout_prevents_overselling_and_rolls_back(): void
    {
        $kasir = User::where('username', 'kasir')->firstOrFail();
        $lowItem = MenuItem::where('code', 'LK-002')->firstOrFail(); // stock 4
        $cashMethod = PaymentMethod::where('type', 'cash')->firstOrFail();

        $this->actingAs($kasir)->postJson('/pos/checkout', [
            'items' => [
                ['menu_item_id' => $lowItem->id, 'quantity' => 10],
            ],
            'payment_method_id' => $cashMethod->id,
            'cash_received' => 500000,
        ])->assertStatus(422);

        $this->assertEquals(4, $lowItem->fresh()->stock_qty);
        $this->assertDatabaseCount('pos_transactions', 0);
    }

    public function test_void_transaction_restores_stock_and_blocks_kasir_or_double_void(): void
    {
        $kasir = User::where('username', 'kasir')->firstOrFail();
        $spv = User::where('username', 'spv')->firstOrFail();
        $singleItem = MenuItem::where('code', 'LK-001')->firstOrFail(); // stock 24
        $qrisMethod = PaymentMethod::where('name', 'QRIS')->firstOrFail();

        $checkout = $this->actingAs($kasir)->postJson('/pos/checkout', [
            'items' => [['menu_item_id' => $singleItem->id, 'quantity' => 3]],
            'payment_method_id' => $qrisMethod->id,
        ])->assertOk();

        $txId = $checkout->json('transaction_id');
        $this->assertEquals(21, $singleItem->fresh()->stock_qty);

        // Kasir forbidden from Void
        $this->actingAs($kasir)->post("/riwayat-transaksi/{$txId}/void", [
            'void_reason' => 'Coba void sendiri',
        ])->assertForbidden();

        // Supervisor executes Void -> stock returns to 24
        $this->actingAs($spv)->post("/riwayat-transaksi/{$txId}/void", [
            'void_reason' => 'Salah input pesanan',
        ])->assertRedirect();

        $this->assertEquals(24, $singleItem->fresh()->stock_qty);
        $this->assertEquals('void', PosTransaction::findOrFail($txId)->status);

        // Double void rejected
        $this->actingAs($spv)->post("/riwayat-transaksi/{$txId}/void", [
            'void_reason' => 'Void ulang',
        ])->assertSessionHasErrors('status');

        $this->assertEquals(24, $singleItem->fresh()->stock_qty);
    }

    public function test_purchase_creation_blocks_supplier_deletion_and_waste_calculates_loss_by_selling_price(): void
    {
        $gudang = User::where('username', 'gudang')->firstOrFail();
        $supplier = Supplier::firstOrFail();
        $menu = MenuItem::where('code', 'LK-001')->firstOrFail(); // price 18000, stock 24

        // Create Purchase (multi-item)
        $this->actingAs($gudang)->post('/pembelian', [
            'supplier_id' => $supplier->id,
            'purchase_date' => now()->format('Y-m-d'),
            'items' => [
                1 => [
                    'item_name' => 'Ayam Potong Segar',
                    'quantity' => 15,
                    'unit' => 'kg',
                    'total_cost' => 525000,
                ],
                3 => [
                    'item_name' => 'Minyak Goreng',
                    'quantity' => 5,
                    'unit' => 'liter',
                    'total_cost' => 95000,
                ],
            ],
        ])->assertRedirect('/pembelian');

        $this->assertDatabaseCount('purchases', 1);
        $this->assertDatabaseHas('purchases', [
            'supplier_id' => $supplier->id,
            'total_cost' => 620000,
        ]);
        $this->assertDatabaseCount('purchase_items', 2);
        $this->assertDatabaseHas('purchase_items', [
            'item_name' => 'Ayam Potong Segar',
            'quantity' => 15,
            'unit' => 'kg',
            'total_cost' => 525000,
        ]);
        $this->assertDatabaseHas('purchase_items', [
            'item_name' => 'Minyak Goreng',
            'quantity' => 5,
            'unit' => 'liter',
            'total_cost' => 95000,
        ]);

        // Supplier with purchase history cannot be deleted
        $this->actingAs($gudang)->delete("/master/supplier/{$supplier->id}")
            ->assertSessionHasErrors('delete');
        $this->assertNull($supplier->fresh()->deleted_at);

        // Restock 6 portions -> stock becomes 30
        $this->actingAs($gudang)->post("/stok-porsi/{$menu->id}/adjust", [
            'action_type' => 'restock',
            'quantity' => 6,
            'notes' => 'Masak kloter sore',
        ])->assertRedirect();
        $this->assertEquals(30, $menu->fresh()->stock_qty);

        // Waste 2 portions -> stock becomes 28, loss = 2 * 18000 = 36000
        $this->actingAs($gudang)->post('/waste', [
            'menu_item_id' => $menu->id,
            'quantity' => 2,
            'waste_reason' => 'basi',
            'notes' => 'Sisa etalase malam',
        ])->assertRedirect('/waste');

        $this->assertEquals(28, $menu->fresh()->stock_qty);
        $this->assertDatabaseHas('stock_movements_waste', [
            'menu_item_id' => $menu->id,
            'type' => 'waste',
            'quantity_change' => -2,
            'estimated_loss_amount' => 36000.00,
        ]);
    }
}
