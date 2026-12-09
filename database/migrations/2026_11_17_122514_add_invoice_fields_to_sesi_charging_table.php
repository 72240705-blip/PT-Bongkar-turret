<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sesi_charging')) {
            return;
        }

        Schema::table('sesi_charging', function (Blueprint $table) {
            if (!Schema::hasColumn('sesi_charging', 'kendaraan_nama')) {
                $table->string('kendaraan_nama')->nullable()->after('id_charger');
            }
            if (!Schema::hasColumn('sesi_charging', 'kendaraan_plat')) {
                $table->string('kendaraan_plat', 30)->nullable()->after('kendaraan_nama');
            }
            if (!Schema::hasColumn('sesi_charging', 'target_type')) {
                $table->string('target_type', 20)->default('full')->after('kendaraan_plat');
            }
            if (!Schema::hasColumn('sesi_charging', 'target_val')) {
                $table->decimal('target_val', 12, 2)->default(0)->after('target_type');
            }
            if (!Schema::hasColumn('sesi_charging', 'baterai_awal')) {
                $table->unsignedTinyInteger('baterai_awal')->default(28)->after('target_val');
            }
            if (!Schema::hasColumn('sesi_charging', 'baterai_akhir')) {
                $table->unsignedTinyInteger('baterai_akhir')->nullable()->after('baterai_awal');
            }
            if (!Schema::hasColumn('sesi_charging', 'durasi_detik')) {
                $table->unsignedInteger('durasi_detik')->default(0)->after('waktu_selesai');
            }
            if (!Schema::hasColumn('sesi_charging', 'estimasi_biaya')) {
                $table->decimal('estimasi_biaya', 12, 2)->default(0)->after('tarif_per_kwh_snapshot');
            }
            if (!Schema::hasColumn('sesi_charging', 'metode_pembayaran')) {
                $table->string('metode_pembayaran', 50)->default('Dompet EV')->after('total_biaya');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('sesi_charging')) {
            return;
        }

        Schema::table('sesi_charging', function (Blueprint $table) {
            $cols = [
                'kendaraan_nama',
                'kendaraan_plat',
                'target_type',
                'target_val',
                'baterai_awal',
                'baterai_akhir',
                'durasi_detik',
                'estimasi_biaya',
                'metode_pembayaran',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('sesi_charging', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};