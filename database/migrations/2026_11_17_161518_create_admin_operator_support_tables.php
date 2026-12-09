<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('stasiuns')) {
            Schema::table('stasiuns', function (Blueprint $table) {
                if (!Schema::hasColumn('stasiuns', 'jam_operasional')) {
                    $table->string('jam_operasional', 50)->default('24 Jam')->after('longitude');
                }
                if (!Schema::hasColumn('stasiuns', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }

        if (Schema::hasTable('charger')) {
            Schema::table('charger', function (Blueprint $table) {
                if (!Schema::hasColumn('charger', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }

        if (!Schema::hasTable('tarif')) {
            Schema::create('tarif', function (Blueprint $table) {
                $table->id('id_tarif');
                $table->string('nama_tarif');
                $table->string('kategori_daya', 50)->default('Semua'); // Reguler, Fast, Ultra Fast, Semua
                $table->decimal('harga_per_kwh', 10, 2);
                $table->decimal('biaya_admin', 10, 2)->default(0);
                $table->decimal('biaya_parkir', 10, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->string('keterangan')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('transaksi')) {
            Schema::create('transaksi', function (Blueprint $table) {
                $table->id('id_transaksi');
                $table->string('kode_transaksi', 50)->unique();
                $table->unsignedBigInteger('id_sesi')->nullable()->index();
                $table->unsignedBigInteger('id_user')->nullable()->index();
                $table->string('metode_pembayaran', 50)->default('Dompet EV');
                $table->decimal('subtotal_energi', 12, 2)->default(0);
                $table->decimal('biaya_admin', 12, 2)->default(0);
                $table->decimal('biaya_parkir', 12, 2)->default(0);
                $table->decimal('total_bayar', 12, 2)->default(0);
                $table->enum('status_pembayaran', ['Pending', 'Berhasil', 'Gagal'])->default('Berhasil');
                $table->unsignedBigInteger('verified_by')->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('log_gangguan')) {
            Schema::create('log_gangguan', function (Blueprint $table) {
                $table->id('id_log');
                $table->unsignedBigInteger('id_charger')->index();
                $table->unsignedBigInteger('id_stasiun')->nullable()->index();
                $table->unsignedBigInteger('dilaporkan_oleh')->nullable();
                $table->text('deskripsi_gangguan');
                $table->text('tindakan_perbaikan')->nullable();
                $table->enum('status_perbaikan', ['Dilaporkan', 'Dalam Proses', 'Selesai'])->default('Dilaporkan');
                $table->timestamp('waktu_selesai')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('audit_log')) {
            Schema::create('audit_log', function (Blueprint $table) {
                $table->id('id_log');
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('aktor_nama');
                $table->string('aktor_email')->nullable();
                $table->string('aktor_role', 30)->default('Sistem');
                $table->string('aksi');
                $table->string('modul', 50)->default('Sistem');
                $table->string('target')->nullable();
                $table->text('detail')->nullable();
                $table->enum('kategori', ['info', 'success', 'warning', 'danger'])->default('info');
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
        Schema::dropIfExists('log_gangguan');
        Schema::dropIfExists('transaksi');
        Schema::dropIfExists('tarif');
    }
};