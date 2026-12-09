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
            if (!Schema::hasColumn('sesi_charging', 'stasiun_nama')) {
                $table->string('stasiun_nama')->nullable()->after('id_charger');
            }
            if (!Schema::hasColumn('sesi_charging', 'tipe_konektor')) {
                $table->string('tipe_konektor', 50)->nullable()->after('stasiun_nama');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('sesi_charging')) {
            return;
        }

        Schema::table('sesi_charging', function (Blueprint $table) {
            if (Schema::hasColumn('sesi_charging', 'stasiun_nama')) {
                $table->dropColumn('stasiun_nama');
            }
            if (Schema::hasColumn('sesi_charging', 'tipe_konektor')) {
                $table->dropColumn('tipe_konektor');
            }
        });
    }
};