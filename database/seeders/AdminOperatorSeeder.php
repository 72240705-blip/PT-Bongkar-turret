<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Charger;
use App\Models\Stasiun;
use App\Models\Tarif;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminOperatorSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed skema tarif default jika belum ada
        if (Tarif::count() === 0) {
            Tarif::insert([
                [
                    'nama_tarif'    => 'Tarif Reguler AC (7 – 22 kW)',
                    'kategori_daya' => 'Reguler',
                    'harga_per_kwh' => 2467.00,
                    'biaya_admin'   => 0,
                    'biaya_parkir'  => 0,
                    'is_active'     => true,
                    'keterangan'    => 'Tarif standar pengisian AC Type 2',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ],
                [
                    'nama_tarif'    => 'Tarif Fast Charging DC (50 – 60 kW)',
                    'kategori_daya' => 'Fast',
                    'harga_per_kwh' => 2750.00,
                    'biaya_admin'   => 0,
                    'biaya_parkir'  => 0,
                    'is_active'     => true,
                    'keterangan'    => 'Tarif pengisian cepat DC CCS2 / CHAdeMO',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ],
                [
                    'nama_tarif'    => 'Tarif Ultra Fast DC (≥ 100 kW)',
                    'kategori_daya' => 'Ultra Fast',
                    'harga_per_kwh' => 3100.00,
                    'biaya_admin'   => 0,
                    'biaya_parkir'  => 0,
                    'is_active'     => true,
                    'keterangan'    => 'Tarif pengisian daya ultra cepat',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ],
            ]);
        }

        // 2. Sinkronisasi dua arah tabel konektors <-> charger
        $konektors = DB::table('konektors')->get();
        foreach ($konektors as $k) {
            $exists = Charger::withTrashed()->where('id_charger', $k->id_konektor)->exists();
            if (!$exists) {
                $status = match ($k->status) {
                    'Terpakai' => 'Terpakai',
                    'Rusak'    => 'Dalam Perbaikan',
                    default    => 'Tersedia',
                };

                DB::table('charger')->insert([
                    'id_charger'     => $k->id_konektor,
                    'id_stasiun'     => $k->id_stasiun,
                    'kode_perangkat' => 'CHG-' . str_pad((string) $k->id_stasiun, 2, '0', STR_PAD_LEFT) . '-' . str_pad((string) $k->id_konektor, 2, '0', STR_PAD_LEFT),
                    'tipe_konektor'  => $k->tipe_konektor,
                    'daya_kw'        => $k->daya_kw,
                    'tarif_per_kwh'  => $k->harga_per_kwh,
                    'status'         => $status,
                    'kondisi'        => $status === 'Dalam Perbaikan' ? 'Gangguan' : 'Sehat',
                ]);
            }
        }

        Charger::syncAllToKonektors();

        // 3. Pastikan akun Operator memiliki stasiun_id
        $firstStation = Stasiun::first();
        if ($firstStation) {
            User::where('peran', 'Operator')
                ->whereNull('stasiun_id')
                ->update(['stasiun_id' => $firstStation->id_stasiun]);
        }

        // 4. Buat akun Admin default jika belum ada
        if (!User::where('peran', 'Admin')->exists()) {
            User::create([
                'nama_lengkap'      => 'Administrator EVChargeHub',
                'email'             => 'admin@evchargehub.id',
                'nomor_telp'        => '081200000001',
                'kata_sandi'        => Hash::make('password123'),
                'peran'             => 'Admin',
                'status_akun'       => 'Aktif',
                'email_verified_at' => now(),
            ]);
        }

        AuditLog::record(
            'Inisialisasi Sistem & Sinkronisasi Port',
            'Sistem',
            'All Stations',
            'Sinkronisasi data charger, konektor, tarif, dan otoritas admin/operator selesai.',
            'success'
        );
    }
}