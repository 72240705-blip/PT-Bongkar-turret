<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Charger extends Model
{
    use SoftDeletes;

    protected $table = 'charger';
    protected $primaryKey = 'id_charger';
    public $timestamps = false;

    protected $fillable = [
        'id_stasiun',
        'kode_perangkat',
        'tipe_konektor',
        'daya_kw',
        'tarif_per_kwh',
        'status',
        'kondisi',
        'catatan_teknis',
    ];

    public function stasiun()
    {
        return $this->belongsTo(Stasiun::class, 'id_stasiun', 'id_stasiun');
    }

    public function sesiCharging()
    {
        return $this->hasMany(ChargingSession::class, 'id_charger', 'id_charger');
    }

    public function logGangguan()
    {
        return $this->hasMany(LogGangguan::class, 'id_charger', 'id_charger');
    }

    public function resolveEffectiveTarif(): float
    {
        if (!empty($this->tarif_per_kwh) && (float) $this->tarif_per_kwh > 0) {
            return (float) $this->tarif_per_kwh;
        }

        if (Schema::hasTable('tarif')) {
            $daya = (int) $this->daya_kw;
            $kategori = $daya >= 100 ? 'Ultra Fast' : ($daya >= 40 ? 'Fast' : 'Reguler');

            $tarif = DB::table('tarif')
                ->where('is_active', true)
                ->where(function ($q) use ($kategori) {
                    $q->where('kategori_daya', $kategori)
                      ->orWhere('kategori_daya', 'Semua');
                })
                ->orderByRaw("CASE WHEN kategori_daya = ? THEN 0 ELSE 1 END", [$kategori])
                ->first();

            if ($tarif) {
                return (float) $tarif->harga_per_kwh;
            }
        }

        return 2467.00;
    }

    public function syncToKonektor(): void
    {
        if (!Schema::hasTable('konektors') || !$this->id_charger || !$this->id_stasiun) {
            return;
        }

        $konektorStatus = match ($this->status) {
            'Tersedia'              => 'Tersedia',
            'Terpakai', 'Digunakan' => 'Terpakai',
            default                 => 'Rusak',
        };

        $now = now();
        $exists = DB::table('konektors')->where('id_konektor', $this->id_charger)->exists();

        $payload = [
            'id_stasiun'    => $this->id_stasiun,
            'tipe_konektor' => $this->tipe_konektor,
            'daya_kw'       => (int) $this->daya_kw,
            'harga_per_kwh' => $this->resolveEffectiveTarif(),
            'status'        => $konektorStatus,
            'updated_at'    => $now,
        ];

        if ($exists) {
            DB::table('konektors')->where('id_konektor', $this->id_charger)->update($payload);
        } else {
            $payload['id_konektor'] = $this->id_charger;
            $payload['created_at']  = $now;
            DB::table('konektors')->insert($payload);
        }
    }

    public function removeFromKonektor(): void
    {
        if (Schema::hasTable('konektors') && $this->id_charger) {
            DB::table('konektors')->where('id_konektor', $this->id_charger)->delete();
        }
    }

    public static function syncAllToKonektors(?int $stasiunId = null): void
    {
        $query = static::query();
        if ($stasiunId) {
            $query->where('id_stasiun', $stasiunId);
        }
        $query->get()->each(fn (self $charger) => $charger->syncToKonektor());
    }
}