<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipeCoa extends Model
{
    protected $table = 'tipe_coa';

    protected $fillable = [
        'status_aktif',
        'nama',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
        ];
    }

    public function coas(): HasMany
    {
        return $this->hasMany(Coa::class, 'tipe_coa_id');
    }
}
