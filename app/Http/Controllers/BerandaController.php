<?php

namespace App\Http\Controllers;

use App\Models\Jatah;
use App\Models\Penjualan;
use App\Services\RekapService;
use App\Services\RingkasanService;
use App\Services\StokService;

/** Pengecekan cepat saat ramai: stok, penjualan hari ini, jatah aktif, jadwal terdekat. */
class BerandaController extends Controller
{
    public function __invoke(StokService $stok, RekapService $rekap, RingkasanService $ringkasan)
    {
        $tersedia = $stok->tersedia();
        $jatahBerjalan = Jatah::berjalan()->orderBy('tanggal')->orderBy('id')->get();
        $sisaJatah = (int) $jatahBerjalan->sum('sisa_jatah');

        $statusStok = match (true) {
            $tersedia <= 0 => 'habis',
            $tersedia <= config('pangkalan.stok_minimum') => 'menipis',
            default => 'aman',
        };

        return view('beranda', [
            'stok' => $tersedia,
            'statusStok' => $statusStok,
            'stokDiperbarui' => $stok->terakhirDiperbarui(),
            'hariIni' => $rekap->total(today(), today()),
            'jatahBerjalan' => $jatahBerjalan,
            'sisaJatah' => $sisaJatah,
            'kekuranganStok' => max(0, $sisaJatah - $tersedia),
            'jadwal' => $ringkasan->jadwalMendatang(3),
            'transaksiTerakhir' => Penjualan::with('jatah')->latest('id')->limit(5)->get(),
        ]);
    }
}
