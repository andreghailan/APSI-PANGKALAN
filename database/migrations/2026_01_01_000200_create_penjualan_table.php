<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D1 - Transaksi Penjualan (T-01, FR-01, FR-03, FR-06).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penjualan', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->string('nama_pembeli', 100);
            $table->unsignedSmallInteger('jumlah_tabung');
            $table->unsignedInteger('harga_satuan');
            $table->unsignedInteger('total_harga');
            $table->string('keterangan')->nullable();
            // Pengambilan jatah dicatat sebagai penjualan yang dikaitkan dengan jatah (asumsi 7 SRS).
            $table->foreignId('jatah_id')->nullable()->constrained('jatah')->nullOnDelete();
            // aktif | dibatalkan
            $table->string('status', 20)->default('aktif');
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->string('alasan_batal')->nullable();
            $table->timestamps();

            $table->index(['tanggal', 'status']);
            $table->index('nama_pembeli');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penjualan');
    }
};
