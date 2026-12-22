<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RestaurantSetting extends Model
{
    protected $table = 'preferensi_perusahaan';

    protected $fillable = [
        'coa_id',
        'nama_perusahaan',
        'shortname',
        'npwp_perusahaan',
        'no_telp_perusahaan',
        'email_perusahaan',
        'nama_penandatangan',
        'alamat_perusahaan',
        'logo_perusahaan',
        'ttd_direktur',
        'ttd_kabag',
        'restaurant_name',
        'logo_path',
        'address',
        'phone',
        'receipt_footer',
        'wifi_username',
        'wifi_password',
        'receipt_paper_width',
        'pb1_rate',
        'pb1_enabled',
        'latitude',
        'longitude',
        'geofence_radius_meters',
        'reservation_categories',
    ];

    protected function casts(): array
    {
        return [
            'pb1_rate' => 'decimal:2',
            'pb1_enabled' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'geofence_radius_meters' => 'integer',
            'reservation_categories' => 'array',
        ];
    }

    public static function current(): self
    {
        return self::firstOrCreate(
            ['id' => 1],
            [
                'restaurant_name' => 'Bu Ais — Prasmanan & Mini Café',
                'receipt_paper_width' => '80mm',
                'pb1_rate' => 10.00,
                'pb1_enabled' => true,
                'geofence_radius_meters' => 100,
                'reservation_categories' => ['Wedding', 'Arisan', 'Corporate Meeting', 'Syukuran', 'Ulang Tahun'],
            ]
        );
    }
}
