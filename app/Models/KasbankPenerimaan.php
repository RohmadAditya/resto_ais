<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KasbankPenerimaan extends Model
{
    protected $table = 'kasbank_penerimaan';

    protected $fillable = [
        'coa_id',
        'nomer',
        'tanggal',
        'keterangan',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'total' => 'decimal:2',
        ];
    }

    public function coa(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_id');
    }

    public function rinci(): HasMany
    {
        return $this->hasMany(KasbankPenerimaanRinci::class, 'kasbank_penerimaan_id');
    }
}
