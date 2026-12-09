<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogGangguan extends Model
{
    protected $table = 'log_gangguan';
    protected $primaryKey = 'id_log';

    protected $fillable = [
        'id_charger',
        'id_stasiun',
        'dilaporkan_oleh',
        'deskripsi_gangguan',
        'tindakan_perbaikan',
        'status_perbaikan',
        'waktu_selesai',
    ];

    protected $casts = [
        'waktu_selesai' => 'datetime',
    ];

    public function charger()
    {
        return $this->belongsTo(Charger::class, 'id_charger', 'id_charger')->withTrashed();
    }
}