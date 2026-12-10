<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('charger', function (Blueprint $table) {
        $table->id('id_charger');
        $table->unsignedBigInteger('id_stasiun');
        $table->string('kode_perangkat')->nullable();
        $table->string('tipe_konektor');
        $table->integer('daya_kw');
        $table->enum('status', ['Tersedia', 'Terpakai', 'Dalam Perbaikan'])->default('Tersedia');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('charger');
    }
};
