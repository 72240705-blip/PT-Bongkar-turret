<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tarif extends Model
{
    protected $table = 'tarif';
    protected $primaryKey = 'id_tarif';

    protected $fillable = [
        'nama_tarif',
        'kategori_daya',
        'harga_per_kwh',
        'biaya_admin',
        'biaya_parkir',
        'is_active',
        'keterangan',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}