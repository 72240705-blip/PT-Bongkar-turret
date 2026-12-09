<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ChargingSession extends Model
{
    protected $table = 'sesi_charging';
    protected $primaryKey = 'id_sesi';

    protected $fillable = [
        'id_user',
        'id_charger',
        'stasiun_nama',
        'tipe_konektor',
        'kendaraan_nama',
        'kendaraan_plat',
        'target_type',
        'target_val',
        'baterai_awal',
        'baterai_akhir',
        'kwh_terisi',
        'tarif_per_kwh_snapshot',
        'estimasi_biaya',
        'total_biaya',
        'metode_pembayaran',
        'status',
        'waktu_mulai',
        'waktu_selesai',
        'durasi_detik',
    ];

    protected $casts = [
        'waktu_mulai'   => 'datetime',
        'waktu_selesai' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $session) {
            if (!$session->id_charger) {
                return;
            }

            $charger = Charger::find($session->id_charger);
            if ($charger) {
                if ($session->status === 'Berjalan' && $charger->status === 'Tersedia') {
                    $charger->status = 'Terpakai';
                    $charger->saveQuietly();
                    $charger->syncToKonektor();
                } elseif (in_array($session->status, ['Selesai', 'Batal'], true)) {
                    if (in_array($charger->status, ['Terpakai', 'Digunakan'], true)) {
                        $charger->status = 'Tersedia';
                        $charger->saveQuietly();
                    }
                    $charger->syncToKonektor();
                }
            }

            if ($session->status === 'Selesai' && (float) $session->total_biaya > 0 && Schema::hasTable('transaksi')) {
                $kode = 'TRX-' . str_pad((string) $session->id_sesi, 6, '0', STR_PAD_LEFT);
                $exists = DB::table('transaksi')->where('id_sesi', $session->id_sesi)->exists();

                if (!$exists) {
                    DB::table('transaksi')->insert([
                        'kode_transaksi'    => $kode,
                        'id_sesi'           => $session->id_sesi,
                        'id_user'           => $session->id_user,
                        'metode_pembayaran' => $session->metode_pembayaran ?: 'Dompet EV',
                        'subtotal_energi'   => (float) $session->total_biaya,
                        'biaya_admin'       => 0,
                        'biaya_parkir'      => 0,
                        'total_bayar'       => (float) $session->total_biaya,
                        'status_pembayaran' => 'Berhasil',
                        'created_at'        => $session->waktu_selesai ?? now(),
                        'updated_at'        => now(),
                    ]);
                }
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function charger()
    {
        return $this->belongsTo(Charger::class, 'id_charger', 'id_charger')->withTrashed();
    }

    public function transaksi()
    {
        return $this->hasOne(Transaksi::class, 'id_sesi', 'id_sesi');
    }
}