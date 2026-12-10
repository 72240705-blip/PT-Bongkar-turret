<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaksi extends Model
{
    protected $table = 'transaksi';
    protected $primaryKey = 'id_transaksi';

    protected $fillable = [
        'kode_transaksi',
        'id_sesi',
        'id_user',
        'metode_pembayaran',
        'subtotal_energi',
        'biaya_admin',
        'biaya_parkir',
        'total_bayar',
        'status_pembayaran',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function sesi()
    {
        return $this->belongsTo(ChargingSession::class, 'id_sesi', 'id_sesi');
    }
}