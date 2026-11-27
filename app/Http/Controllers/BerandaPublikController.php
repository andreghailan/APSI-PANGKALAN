<?php

namespace App\Http\Controllers;

use App\Http\Requests\CekJatahRequest;
use App\Models\JadwalGas;
use App\Services\CekJatahService;
use App\Services\StokService;

/**
 * Halaman awal untuk pengecer/pelanggan. Hanya-baca: cek jatah sendiri lewat nama atau nomor HP,
 * lihat jadwal gas yang sudah diketahui, dan status stok secara umum (tanpa angka).
 */
class BerandaPublikController extends Controller
{
    public function __construct(private StokService $stok, private CekJatahService $cek) {}

    public function index()
    {
        return view('publik.beranda', $this->data());
    }

    public function cek(CekJatahRequest $request)
    {
        $pencarian = $request->validated('telepon');

        return view('publik.beranda', array_merge($this->data(), [
            'pencarian' => $pencarian,
            'hasil' => $this->cek->cari($pencarian),
        ]));
    }

    private function data(): array
    {
        $tersedia = $this->stok->tersedia();

        return [
            'statusStok' => $tersedia <= 0 ? 'habis' : ($tersedia <= config('pangkalan.stok_minimum') ? 'menipis' : 'tersedia'),
            'jadwal' => JadwalGas::query()->mendatang()->limit(3)->get(),
            'pencarian' => null,
            'hasil' => null,
        ];
    }
}
