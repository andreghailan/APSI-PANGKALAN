<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D4 - Jadwal Gas (T-03, FR-08, FR-10).
 * Hanya mencatat jadwal yang SUDAH DIKETAHUI dari agen; sistem tidak menentukan jadwal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_gas', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal_estimasi');
            $table->time('jam_estimasi')->nullable();
            $table->unsignedSmallInteger('perkiraan_jumlah')->nullable();
            // terjadwal | tertunda | tiba | dibatalkan
            $table->string('status', 20)->default('terjadwal');
            $table->string('sumber_info', 100)->nullable();
            $table->string('catatan')->nullable();
            $table->timestamps();

            $table->index(['tanggal_estimasi', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_gas');
    }
};
