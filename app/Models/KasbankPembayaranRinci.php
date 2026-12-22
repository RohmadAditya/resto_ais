<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KasbankPembayaranRinci extends Model
{
    protected $table = 'kasbank_pembayaran_rinci';

    protected $fillable = [
        'kasbank_pembayaran_id',
        'coa_id',
        'pelaksana_id',
        'nominal',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
        ];
    }

    public function kasbankPembayaran(): BelongsTo
    {
        return $this->belongsTo(KasbankPembayaran::class, 'kasbank_pembayaran_id');
    }

    public function coa(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_id');
    }
}
