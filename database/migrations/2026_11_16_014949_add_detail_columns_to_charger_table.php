<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('charger', function (Blueprint $table) {
            if (!Schema::hasColumn('charger', 'tarif_per_kwh')) {
                $table->decimal('tarif_per_kwh', 10, 2)->nullable()->after('daya_kw');
            }
            if (!Schema::hasColumn('charger', 'kondisi')) {
                $table->string('kondisi', 50)->default('Sehat')->after('status');
            }
            if (!Schema::hasColumn('charger', 'catatan_teknis')) {
                $table->string('catatan_teknis')->nullable()->after('kondisi');
            }
        });
    }

    public function down(): void
    {
        Schema::table('charger', function (Blueprint $table) {
            $table->dropColumn(['tarif_per_kwh', 'kondisi', 'catatan_teknis']);
        });
    }
};