<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JurnalUmumRinci extends Model
{
    protected $table = 'jurnal_umum_rinci';

    protected $fillable = [
        'jurnal_umum_id',
        'coa_id',
        'pelaksana_id',
        'debit',
        'kredit',
        'pelanggan',
        'supplier',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'debit' => 'decimal:2',
            'kredit' => 'decimal:2',
        ];
    }

    public function jurnalUmum(): BelongsTo
    {
        return $this->belongsTo(JurnalUmum::class, 'jurnal_umum_id');
    }

    public function coa(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_id');
    }
}
