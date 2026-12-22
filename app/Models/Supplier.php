<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

class Supplier extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'supplier';

    protected $fillable = [
        'name',
        'pic_name',
        'phone',
        'address',
        'commodity_category',
        'is_active',
        'status_aktif',
        'kode_supplier',
        'nama_supplier',
        'email_supplier',
        'alamat_supplier',
        'kategori_supplier',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Proteksi PRD Bab 4.7.C: blokir hapus jika sudah ada riwayat transaksi pembelian.
     */
    public function hasPurchaseHistory(): bool
    {
        if (! Schema::hasTable('purchases')) {
            return false;
        }

        return \Illuminate\Support\Facades\DB::table('purchases')
            ->where('supplier_id', $this->id)
            ->exists();
    }
}
