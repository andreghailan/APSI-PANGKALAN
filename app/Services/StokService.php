<?php

namespace App\Services;

use App\Exceptions\AturanBisnisException;
use App\Models\Penjualan;
use App\Models\StokMutasi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * D2 Stok Gas. Seluruh perubahan stok tabung isi lewat sini agar selalu tercatat
 * di buku mutasi beserta alasannya (T-04, FR-02, FR-12, FR-13, NFR-03).
 */
class StokService
{
    public function tersedia(): int
    {
        return (int) (StokMutasi::query()->orderByDesc('id')->value('stok_sesudah') ?? 0);
    }

    public function terakhirDiperbarui(): ?Carbon
    {
        return StokMutasi::query()->orderByDesc('id')->value('created_at');
    }

    /**
     * Catat satu mutasi. $jumlah bertanda (+ menambah, - mengurangi).
     * Wajib dipanggil di dalam transaksi database oleh pemanggil yang mengubah data lain.
     */
    public function catat(
        string $jenis,
        int $jumlah,
        ?string $keterangan = null,
        ?Penjualan $penjualan = null,
        ?int $userId = null,
        Carbon|string|null $tanggal = null,
    ): StokMutasi {
        return DB::transaction(function () use ($jenis, $jumlah, $keterangan, $penjualan, $userId, $tanggal) {
            $terakhir = StokMutasi::query()->orderByDesc('id')->lockForUpdate()->first();
            $sesudah = ($terakhir?->stok_sesudah ?? 0) + $jumlah;

            if ($sesudah < 0) {
                throw new AturanBisnisException(
                    'Stok tidak mencukupi. Stok tercatat '.($terakhir?->stok_sesudah ?? 0).' tabung.',
                    'jumlah_tabung'
                );
            }

            return StokMutasi::create([
                'tanggal' => Carbon::parse($tanggal ?? now())->toDateString(),
                'jenis' => $jenis,
                'jumlah' => $jumlah,
                'stok_sesudah' => $sesudah,
                'keterangan' => $keterangan,
                'penjualan_id' => $penjualan?->id,
                'user_id' => $userId,
            ]);
        });
    }

    /** FR-12: penerimaan gas dari agen. */
    public function terima(int $jumlah, Carbon|string|null $tanggal, ?string $keterangan, ?int $userId = null): StokMutasi
    {
        if ($jumlah < 1) {
            throw new AturanBisnisException('Jumlah tabung yang diterima minimal 1.', 'jumlah');
        }

        return $this->catat(StokMutasi::PENERIMAAN, $jumlah, $keterangan ?: 'Penerimaan gas dari agen', null, $userId, $tanggal);
    }

    /** Stok awal saat sistem pertama kali dipakai. */
    public function stokAwal(int $jumlah, ?int $userId = null, Carbon|string|null $tanggal = null): StokMutasi
    {
        return $this->catat(StokMutasi::AWAL, $jumlah, 'Stok awal saat mulai memakai sistem', null, $userId, $tanggal);
    }

    /** FR-13: penyesuaian berdasarkan hasil hitung fisik, wajib disertai alasan. */
    public function sesuaikan(int $stokFisik, string $alasan, ?int $userId = null): StokMutasi
    {
        return DB::transaction(function () use ($stokFisik, $alasan, $userId) {
            $tercatat = $this->tersedia();
            $selisih = $stokFisik - $tercatat;

            if ($selisih === 0) {
                throw new AturanBisnisException(
                    "Hasil hitung fisik sama dengan stok tercatat ($tercatat tabung), tidak ada yang perlu disesuaikan.",
                    'stok_fisik'
                );
            }

            return $this->catat(
                StokMutasi::PENYESUAIAN,
                $selisih,
                "Hitung fisik $stokFisik, tercatat $tercatat. Alasan: ".trim($alasan),
                null,
                $userId
            );
        });
    }
}
