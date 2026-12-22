<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KasbankPenerimaanRinci extends Model
{
    protected $table = 'kasbank_penerimaan_rinci';

    protected $fillable = [
        'kasbank_penerimaan_id',
        'coa_id',
        'nominal',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
        ];
    }

    public function kasbankPenerimaan(): BelongsTo
    {
        return $this->belongsTo(KasbankPenerimaan::class, 'kasbank_penerimaan_id');
    }

    public function coa(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_id');
    }
}
