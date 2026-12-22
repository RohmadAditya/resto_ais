<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JurnalUmum extends Model
{
    protected $table = 'jurnal_umum';

    protected $fillable = [
        'nomer',
        'tanggal',
        'keterangan',
        'debit',
        'kredit',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'debit' => 'decimal:2',
            'kredit' => 'decimal:2',
        ];
    }

    public function rinci(): HasMany
    {
        return $this->hasMany(JurnalUmumRinci::class, 'jurnal_umum_id');
    }
}
