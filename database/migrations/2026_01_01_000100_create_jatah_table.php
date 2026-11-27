<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D3 - Jatah Pelanggan (T-02, FR-04, FR-05, FR-09).
 * Mencatat pemesan, pengambil yang berhak, jumlah jatah, sisa jatah, dan status pengambilan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jatah', function (Blueprint $table) {
            $table->id();
            $table->string('nama_pemesan', 100);
            $table->string('telepon_pemesan', 20)->nullable();
            $table->string('nama_pengambil', 100);
            $table->string('telepon_pengambil', 20)->nullable();
            $table->unsignedSmallInteger('jumlah_jatah');
            $table->unsignedSmallInteger('sisa_jatah');
            // belum_diambil | sebagian_diambil | sudah_diambil | dibatalkan
            $table->string('status', 20)->default('belum_diambil');
            $table->date('tanggal');
            $table->string('catatan')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('tanggal');
            $table->index('nama_pemesan');
            $table->index('nama_pengambil');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jatah');
    }
};
