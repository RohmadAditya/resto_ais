<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Supplier extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'supplier';

    protected $fillable = [
        'status_aktif',
        'kode_supplier',
        'nama_supplier',
        'email_supplier',
        'alamat_supplier',
        'kategori_supplier',
        'pic_name',
        'phone',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Supplier $supplier) {
            if (empty($supplier->kode_supplier)) {
                $next = (int) (static::withTrashed()->max('id') ?? 0) + 1;
                $supplier->kode_supplier = 'SUP-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            }
        });
    }

    /**
     * Proteksi PRD Bab 4.7.C: blokir hapus jika sudah ada riwayat transaksi pembelian.
     */
    public function hasPurchaseHistory(): bool
    {
        if (! Schema::hasTable('purchases')) {
            return false;
        }

        return DB::table('purchases')
            ->where('supplier_id', $this->id)
            ->exists();
    }
}
