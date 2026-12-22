<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coa extends Model
{
    protected $table = 'coa';

    protected $fillable = [
        'status_aktif',
        'parent_coa',
        'tipe_coa_id',
        'tipe_coa',
        'arus_kas_aktivitas',
        'arus_kas_kelompok',
        'kode',
        'nama',
        'deskripsi',
        'is_postable',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
            'is_postable' => 'boolean',
        ];
    }

    public function tipeCoa(): BelongsTo
    {
        return $this->belongsTo(TipeCoa::class, 'tipe_coa_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'parent_coa');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Coa::class, 'parent_coa');
    }

    public function bukuBesar(): HasMany
    {
        return $this->hasMany(BukuBesar::class, 'coa_id');
    }
}
