<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BukuBesar extends Model
{
    protected $table = 'bukubesar';

    protected $fillable = [
        'coa_id',
        'sumber_id',
        'tanggal',
        'periode_tahun',
        'periode_bulan',
        'nomer',
        'sumber_transaksi',
        'nominal',
        'tipe_mutasi',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'nominal' => 'decimal:2',
        ];
    }

    public function coa(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_id');
    }
}
