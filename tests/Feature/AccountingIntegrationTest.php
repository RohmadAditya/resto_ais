<?php

namespace Tests\Feature;

use App\Models\BukuBesar;
use App\Models\Coa;
use App\Models\JurnalUmum;
use App\Models\MenuItem;
use App\Models\PaymentMethod;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PosService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountingIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_pos_sale_and_void_post_balanced_journals(): void
    {
        $cashier = User::where('username', 'kasir')->firstOrFail();
        $menu = MenuItem::where('type', 'single_portion')->where('stock_qty', '>', 2)->firstOrFail();
        $cashMethod = PaymentMethod::where('type', 'cash')->firstOrFail();

        $posService = app(PosService::class);
        $trx = $posService->checkout(
            $cashier,
            [['menu_item_id' => $menu->id, 'quantity' => 1]],
            $cashMethod->id,
            100000
        );

        $jurnal = JurnalUmum::where('nomer', 'JU-POS-'.$trx->transaction_code)->first();
        $this->assertNotNull($jurnal);
        $this->assertEquals((float) $jurnal->debit, (float) $jurnal->kredit);
        $this->assertEquals((float) $trx->grand_total, (float) $jurnal->debit);
        $this->assertGreaterThan(0, BukuBesar::where('nomer', $jurnal->nomer)->count());

        $owner = User::where('username', 'owner')->firstOrFail();
        $posService->voidTransaction($trx, $owner, 'Salah input pesanan');

        $voidJurnal = JurnalUmum::where('nomer', 'JU-VOID-'.$trx->transaction_code)->first();
        $this->assertNotNull($voidJurnal);
        $this->assertEquals((float) $voidJurnal->debit, (float) $voidJurnal->kredit);
    }

    public function test_purchase_posts_balanced_journal(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();
        $supplier = Supplier::firstOrFail();

        $this->actingAs($owner)->post('/pembelian', [
            'supplier_id' => $supplier->id,
            'purchase_date' => now()->toDateString(),
            'items' => [
                ['item_name' => 'Beras 25kg', 'quantity' => 2, 'unit' => 'karung', 'total_cost' => 650000],
            ],
        ])->assertRedirect('/pembelian');

        $jurnal = JurnalUmum::where('nomer', 'like', 'JU-PB-%')->first();
        $this->assertNotNull($jurnal);
        $this->assertEquals(650000.0, (float) $jurnal->debit);
        $this->assertEquals(650000.0, (float) $jurnal->kredit);
    }

    public function test_manual_jurnal_umum_and_kasbank_post_to_bukubesar(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();
        $kas = Coa::where('kode', '1-1001')->firstOrFail();
        $modal = Coa::where('kode', '3-1001')->firstOrFail();
        $beban = Coa::where('kode', '6-1001')->firstOrFail();

        // 1. Jurnal Umum Manual
        $this->actingAs($owner)->post('/akuntansi/jurnal-umum', [
            'tanggal' => now()->toDateString(),
            'keterangan' => 'Setoran modal awal',
            'lines' => [
                ['coa_id' => $kas->id, 'debit' => 5000000, 'kredit' => 0],
                ['coa_id' => $modal->id, 'debit' => 0, 'kredit' => 5000000],
            ],
        ])->assertRedirect('/akuntansi/jurnal-umum');

        $this->assertDatabaseHas('jurnal_umum', ['keterangan' => 'Setoran modal awal', 'debit' => 5000000, 'kredit' => 5000000]);

        // 2. Kasbank Penerimaan
        $this->actingAs($owner)->post('/akuntansi/kasbank-penerimaan', [
            'tanggal' => now()->toDateString(),
            'coa_id' => $kas->id,
            'keterangan' => 'Tambahan modal kas',
            'items' => [
                ['coa_id' => $modal->id, 'nominal' => 1000000, 'catatan' => 'Setoran'],
            ],
        ])->assertRedirect('/akuntansi/kasbank-penerimaan');

        $this->assertDatabaseHas('kasbank_penerimaan', ['keterangan' => 'Tambahan modal kas', 'total' => 1000000]);

        // 3. Kasbank Pembayaran
        $this->actingAs($owner)->post('/akuntansi/kasbank-pembayaran', [
            'tanggal' => now()->toDateString(),
            'coa_id' => $kas->id,
            'keterangan' => 'Bayar beban operasional',
            'items' => [
                ['coa_id' => $beban->id, 'nominal' => 250000, 'catatan' => 'Operasional'],
            ],
        ])->assertRedirect('/akuntansi/kasbank-pembayaran');

        $this->assertDatabaseHas('kasbank_pembayaran', ['keterangan' => 'Bayar beban operasional', 'total' => 250000]);

        // 4. Laporan Laba Rugi & Neraca OK + Neraca Seimbang
        $this->actingAs($owner)->get('/pusat-laporan/laba-rugi')->assertOk()->assertSee('250.000');
        $this->actingAs($owner)->get('/pusat-laporan/neraca')->assertOk()->assertSee('Neraca Seimbang');
    }

    public function test_accounting_pages_accessible_and_bukubesar_removed(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();

        $this->actingAs($owner)->get('/akuntansi/coa')->assertOk()->assertSee('Kas Laci Kasir');
        $this->actingAs($owner)->get('/akuntansi/jurnal-umum')->assertOk();
        $this->actingAs($owner)->get('/akuntansi/kasbank-penerimaan')->assertOk();
        $this->actingAs($owner)->get('/akuntansi/kasbank-pembayaran')->assertOk();
        $this->actingAs($owner)->get('/pusat-laporan')->assertOk()->assertSee('Neraca (Balance Sheet)');
        $this->actingAs($owner)->get('/pusat-laporan/laba-rugi')->assertOk();
        $this->actingAs($owner)->get('/pusat-laporan/neraca')->assertOk();
        $this->actingAs($owner)->get('/akuntansi/buku-besar')->assertNotFound();
    }
}
