<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\BerandaPublikController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\JatahController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\StokController;
use Illuminate\Support\Facades\Route;

/*
| Satu-satunya pengguna sistem adalah A-01 Pemilik/Pengelola: seluruh data kelola berada di belakang
| middleware auth + role:pemilik (NFR-02). Pengecer/pelanggan tidak punya akun; mereka hanya memakai
| halaman awal publik yang hanya-baca (cek jatah lewat nama/nomor HP, jadwal gas, status stok umum).
*/

Route::get('/', [BerandaPublikController::class, 'index'])->name('publik');
Route::post('/cek-jatah', [BerandaPublikController::class, 'cek'])->middleware('throttle:12,1')->name('publik.cek');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [LoginController::class, 'create'])->name('login');
    Route::post('/masuk', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'role:pemilik'])->group(function () {
    Route::post('/keluar', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/beranda', BerandaController::class)->name('beranda');

    // UC-01 Catat Transaksi Penjualan
    Route::get('/transaksi/baru', [PenjualanController::class, 'create'])->name('transaksi.create');
    Route::post('/transaksi', [PenjualanController::class, 'store'])->name('transaksi.store');

    // UC-02 Riwayat & Rekap Penjualan (+ FR-06 koreksi/batal)
    Route::get('/riwayat', [PenjualanController::class, 'index'])->name('riwayat.index');
    Route::get('/riwayat/{penjualan}', [PenjualanController::class, 'show'])->name('riwayat.show');
    Route::get('/riwayat/{penjualan}/koreksi', [PenjualanController::class, 'edit'])->name('riwayat.edit');
    Route::put('/riwayat/{penjualan}', [PenjualanController::class, 'update'])->name('riwayat.update');
    Route::post('/riwayat/{penjualan}/batal', [PenjualanController::class, 'batalkan'])->name('riwayat.batal');

    // UC-03 Kelola Jatah
    Route::get('/jatah', [JatahController::class, 'index'])->name('jatah.index');
    Route::get('/jatah/baru', [JatahController::class, 'create'])->name('jatah.create');
    Route::post('/jatah', [JatahController::class, 'store'])->name('jatah.store');
    Route::get('/jatah/{jatah}', [JatahController::class, 'show'])->name('jatah.show');
    Route::get('/jatah/{jatah}/ubah', [JatahController::class, 'edit'])->name('jatah.edit');
    Route::put('/jatah/{jatah}', [JatahController::class, 'update'])->name('jatah.update');
    Route::post('/jatah/{jatah}/batal', [JatahController::class, 'batalkan'])->name('jatah.batal');
    Route::post('/jatah/{jatah}/aktifkan', [JatahController::class, 'aktifkan'])->name('jatah.aktifkan');

    // UC-04 Kelola Stok & Jadwal
    Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
    Route::post('/stok/penerimaan', [StokController::class, 'terima'])->name('stok.terima');
    Route::post('/stok/penyesuaian', [StokController::class, 'sesuaikan'])->name('stok.sesuaikan');
    Route::post('/jadwal', [JadwalController::class, 'store'])->name('jadwal.store');
    Route::get('/jadwal/{jadwal}/ubah', [JadwalController::class, 'edit'])->name('jadwal.edit');
    Route::put('/jadwal/{jadwal}', [JadwalController::class, 'update'])->name('jadwal.update');
    Route::delete('/jadwal/{jadwal}', [JadwalController::class, 'destroy'])->name('jadwal.destroy');

    Route::get('/akun', [AkunController::class, 'edit'])->name('akun.edit');
    Route::put('/akun', [AkunController::class, 'update'])->name('akun.update');
});
