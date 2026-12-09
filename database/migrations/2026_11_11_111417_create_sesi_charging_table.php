<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesi_charging', function (Blueprint $table) {
            $table->id('id_sesi');
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_charger');
            $table->decimal('kwh_terisi', 8, 2)->default(0);
            $table->decimal('tarif_per_kwh_snapshot', 10, 2)->default(0);
            $table->decimal('total_biaya', 12, 2)->default(0);
            $table->enum('status', ['Berjalan', 'Selesai', 'Batal'])->default('Berjalan');
            $table->timestamp('waktu_mulai')->useCurrent();
            $table->timestamp('waktu_selesai')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_charging');
    }
};