<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D2 - Stok Gas (T-04, FR-02, FR-12, FR-13).
 * Buku mutasi stok tabung isi. Stok terkini = stok_sesudah pada baris terakhir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stok_mutasi', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            // stok_awal | penerimaan | penjualan | koreksi_penjualan | pembatalan_penjualan | penyesuaian
            $table->string('jenis', 30);
            $table->integer('jumlah'); // bertanda: + menambah, - mengurangi
            $table->integer('stok_sesudah');
            $table->string('keterangan')->nullable();
            $table->foreignId('penjualan_id')->nullable()->constrained('penjualan')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('jenis');
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_mutasi');
    }
};
