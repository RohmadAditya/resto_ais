<?php

namespace Tests\Feature;

use App\Models\MenuCategory;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Models\WorkShift;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseOneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_users_redirect_to_role_default_landing_page_after_login(): void
    {
        $cases = [
            'owner' => '/dashboard',
            'spv' => '/dashboard',
            'kasir' => '/pos',
            'gudang' => '/stok-porsi',
            'pelayan' => '/reservasi',
        ];

        foreach ($cases as $username => $expectedPath) {
            $response = $this->post('/login', [
                'username' => $username,
                'password' => 'password',
            ]);

            $response->assertRedirect($expectedPath);
            $this->post('/logout');
        }

        // Login menggunakan email
        $this->post('/login', [
            'username' => 'owner@buais.id',
            'password' => 'password',
        ])->assertRedirect('/dashboard');
        $this->post('/logout');
    }

    public function test_rbac_blocks_unauthorized_roles_and_allows_waiter_payment_status_view(): void
    {
        $kasir = User::where('username', 'kasir')->firstOrFail();
        $this->actingAs($kasir)->get('/dashboard')->assertForbidden();
        $this->actingAs($kasir)->get('/master/pegawai')->assertForbidden();
        $this->actingAs($kasir)->get('/pengaturan/resto')->assertForbidden();
        $this->actingAs($kasir)->get('/pos')->assertOk();

        $pelayan = User::where('username', 'pelayan')->firstOrFail();
        $this->actingAs($pelayan)->get('/reservasi/pembayaran')->assertOk();
        $this->actingAs($pelayan)->get('/reservasi/laporan')->assertForbidden();
    }

    public function test_owner_can_access_nexora_dashboard_and_crud_master_category_with_soft_delete(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();

        $this->actingAs($owner)->get('/dashboard')
            ->assertOk()
            ->assertSee('Ringkasan Performa');

        $this->actingAs($owner)->post('/master/kategori-menu', [
            'name' => 'Dessert & Camilan',
            'sort_order' => 6,
            'is_active' => 1,
            '_idempotency_key' => 'test-cat-001',
        ])->assertRedirect('/master/kategori-menu');

        $category = MenuCategory::where('name', 'Dessert & Camilan')->firstOrFail();

        $this->actingAs($owner)->delete("/master/kategori-menu/{$category->id}")
            ->assertRedirect('/master/kategori-menu');

        $this->assertSoftDeleted('menu_categories', ['id' => $category->id]);
    }

    public function test_anti_lockout_protects_last_owner_payment_method_and_shift(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();

        // Cannot delete last active Owner
        $this->actingAs($owner)->delete("/master/pegawai/{$owner->id}")
            ->assertSessionHasErrors('delete');
        $this->assertNull($owner->fresh()->deleted_at);

        // Deactivate all other payment methods except one, then try deactivating the last one
        $methods = PaymentMethod::all();
        foreach ($methods->skip(1) as $m) {
            $m->update(['is_active' => false]);
        }
        $lastMethod = $methods->first();

        $this->actingAs($owner)->put("/master/metode-pembayaran/{$lastMethod->id}", [
            'name' => $lastMethod->name,
            'type' => $lastMethod->type,
            'sort_order' => $lastMethod->sort_order,
            'is_active' => 0,
        ])->assertSessionHasErrors('is_active');

        // Deactivate all shifts except one, then try deleting the last active shift
        $shifts = WorkShift::all();
        foreach ($shifts->skip(1) as $s) {
            $s->update(['is_active' => false]);
        }
        $lastShift = $shifts->first();

        $this->actingAs($owner)->delete("/pengaturan/shifts/{$lastShift->id}")
            ->assertSessionHasErrors('shift');
    }

    public function test_idempotency_key_prevents_duplicate_creation(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();

        $payload = [
            'nama_supplier' => 'Supplier Anti Duplikat',
            'pic_name' => 'Pak Adi',
            'status_aktif' => 1,
            '_idempotency_key' => 'idem-supplier-999',
        ];

        $this->actingAs($owner)->post('/master/supplier', $payload)->assertRedirect('/master/supplier');
        $this->actingAs($owner)->post('/master/supplier', $payload)->assertRedirect();

        $this->assertDatabaseCount('supplier', 3); // 2 seeded + 1 new
    }
}
