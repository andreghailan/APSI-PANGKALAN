<?php

namespace App\Services;

use App\Models\Penjualan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** FR-07: rekap sederhana tabung terjual per hari dan per minggu (hanya transaksi aktif). */
class RekapService
{
    /** @return Collection<int, array{tanggal: Carbon, transaksi: int, tabung: int, omzet: int}> */
    public function harian(Carbon $dari, Carbon $sampai, ?string $kata = null): Collection
    {
        $data = $this->ambil($dari, $sampai, $kata)->groupBy(fn (Penjualan $p) => $p->tanggal->toDateString());

        $baris = collect();
        for ($hari = $dari->copy()->startOfDay(); $hari->lte($sampai); $hari->addDay()) {
            $kumpulan = $data->get($hari->toDateString(), collect());
            $baris->push([
                'tanggal' => $hari->copy(),
                'transaksi' => $kumpulan->count(),
                'tabung' => (int) $kumpulan->sum('jumlah_tabung'),
                'omzet' => (int) $kumpulan->sum('total_harga'),
            ]);
        }

        return $baris->reverse()->values();
    }

    /** @return Collection<int, array{mulai: Carbon, akhir: Carbon, transaksi: int, tabung: int, omzet: int}> */
    public function mingguan(Carbon $dari, Carbon $sampai, ?string $kata = null): Collection
    {
        return $this->ambil($dari, $sampai, $kata)
            ->groupBy(fn (Penjualan $p) => $p->tanggal->copy()->startOfWeek(Carbon::MONDAY)->toDateString())
            ->map(function (Collection $kumpulan, string $mulai) {
                $awal = Carbon::parse($mulai);

                return [
                    'mulai' => $awal,
                    'akhir' => $awal->copy()->endOfWeek(Carbon::SUNDAY),
                    'transaksi' => $kumpulan->count(),
                    'tabung' => (int) $kumpulan->sum('jumlah_tabung'),
                    'omzet' => (int) $kumpulan->sum('total_harga'),
                ];
            })
            ->sortByDesc(fn ($baris) => $baris['mulai']->timestamp)
            ->values();
    }

    /** @return array{transaksi: int, tabung: int, omzet: int} */
    public function total(Carbon $dari, Carbon $sampai, ?string $kata = null): array
    {
        $data = $this->ambil($dari, $sampai, $kata);

        return [
            'transaksi' => $data->count(),
            'tabung' => (int) $data->sum('jumlah_tabung'),
            'omzet' => (int) $data->sum('total_harga'),
        ];
    }

    private function ambil(Carbon $dari, Carbon $sampai, ?string $kata = null): Collection
    {
        return Penjualan::query()->aktif()->cari($kata)->antara($dari->toDateString(), $sampai->toDateString())
            ->get(['id', 'tanggal', 'jumlah_tabung', 'total_harga']);
    }
}
