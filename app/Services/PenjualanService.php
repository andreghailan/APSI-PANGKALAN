<?php

namespace App\Services;

use App\Exceptions\AturanBisnisException;
use App\Models\Jatah;
use App\Models\Penjualan;
use App\Models\StokMutasi;
use Illuminate\Support\Facades\DB;

/**
 * UC-01 Catat Transaksi Penjualan. Satu transaksi database (NFR-03) memastikan
 * penjualan, stok, dan sisa jatah selalu berubah bersama-sama atau tidak sama sekali.
 */
class PenjualanService
{
    public function __construct(private StokService $stok, private JatahService $jatah)
    {
    }

    /** FR-01, FR-02, FR-04, FR-05 */
    public function simpan(array $data, ?int $userId = null): Penjualan
    {
        return DB::transaction(function () use ($data, $userId) {
            $jumlah = (int) $data['jumlah_tabung'];
            $jatah = $this->kunciJatah($data['jatah_id'] ?? null);

            if ($jatah) {
                $this->pastikanJatahBisaDiambil($jatah, $jumlah);
            }
            $this->pastikanStokCukup($jumlah);

            $penjualan = Penjualan::create([
                'tanggal' => $data['tanggal'],
                'nama_pembeli' => trim($data['nama_pembeli']),
                'jumlah_tabung' => $jumlah,
                'harga_satuan' => (int) $data['harga_satuan'],
                'total_harga' => $jumlah * (int) $data['harga_satuan'],
                'keterangan' => $data['keterangan'] ?? null,
                'jatah_id' => $jatah?->id,
                'status' => Penjualan::AKTIF,
            ]);

            $this->stok->catat(
                StokMutasi::PENJUALAN,
                -$jumlah,
                $penjualan->kode.' a.n. '.$penjualan->nama_pembeli,
                $penjualan,
                $userId,
                $penjualan->tanggal
            );

            if ($jatah) {
                $this->jatah->hitungUlang($jatah);
            }

            return $penjualan;
        });
    }

    /** FR-06: koreksi. Stok dan sisa jatah menyesuaikan otomatis. */
    public function perbarui(Penjualan $penjualan, array $data, ?int $userId = null): Penjualan
    {
        return DB::transaction(function () use ($penjualan, $data, $userId) {
            $penjualan = Penjualan::query()->lockForUpdate()->findOrFail($penjualan->id);

            if ($penjualan->dibatalkan) {
                throw new AturanBisnisException('Transaksi yang sudah dibatalkan tidak bisa dikoreksi.');
            }

            $lama = $penjualan->jumlah_tabung;
            $baru = (int) $data['jumlah_tabung'];
            $jatahLamaId = $penjualan->jatah_id;
            $jatahBaruId = $data['jatah_id'] ?? null;
            $jatahBaruId = $jatahBaruId ? (int) $jatahBaruId : null;

            // Kunci berurutan berdasarkan id agar tidak saling tunggu.
            $kunci = collect([$jatahLamaId, $jatahBaruId])->filter()->unique()->sort()->values();
            $terkunci = $kunci->mapWithKeys(fn ($id) => [$id => Jatah::query()->lockForUpdate()->findOrFail($id)]);

            $jatahBaru = $jatahBaruId ? $terkunci[$jatahBaruId] : null;
            if ($jatahBaru) {
                $sama = $jatahBaruId === $jatahLamaId;
                $this->pastikanJatahBisaDiambil($jatahBaru, $baru, $sama ? $lama : 0, $sama);
            }

            $delta = $baru - $lama;
            if ($delta > 0) {
                $this->pastikanStokCukup($delta);
            }

            $penjualan->update([
                'tanggal' => $data['tanggal'],
                'nama_pembeli' => trim($data['nama_pembeli']),
                'jumlah_tabung' => $baru,
                'harga_satuan' => (int) $data['harga_satuan'],
                'total_harga' => $baru * (int) $data['harga_satuan'],
                'keterangan' => $data['keterangan'] ?? null,
                'jatah_id' => $jatahBaruId,
            ]);

            if ($delta !== 0) {
                $this->stok->catat(
                    StokMutasi::KOREKSI,
                    -$delta,
                    "Koreksi {$penjualan->kode}: $lama menjadi $baru tabung",
                    $penjualan,
                    $userId
                );
            }

            foreach ($terkunci as $jatah) {
                $this->jatah->hitungUlang($jatah);
            }

            return $penjualan->refresh();
        });
    }

    /** FR-06: pembatalan. Tabung kembali ke stok, sisa jatah kembali bertambah. */
    public function batalkan(Penjualan $penjualan, ?string $alasan = null, ?int $userId = null): Penjualan
    {
        return DB::transaction(function () use ($penjualan, $alasan, $userId) {
            $penjualan = Penjualan::query()->lockForUpdate()->findOrFail($penjualan->id);

            if ($penjualan->dibatalkan) {
                throw new AturanBisnisException('Transaksi ini sudah dibatalkan sebelumnya.');
            }

            $penjualan->update([
                'status' => Penjualan::BATAL,
                'dibatalkan_pada' => now(),
                'alasan_batal' => $alasan,
            ]);

            $this->stok->catat(
                StokMutasi::PEMBATALAN,
                $penjualan->jumlah_tabung,
                "Pembatalan {$penjualan->kode}".($alasan ? ": $alasan" : ''),
                $penjualan,
                $userId
            );

            if ($penjualan->jatah_id) {
                $jatah = Jatah::query()->lockForUpdate()->find($penjualan->jatah_id);
                if ($jatah) {
                    $this->jatah->hitungUlang($jatah);
                }
            }

            return $penjualan->refresh();
        });
    }

    private function kunciJatah(null|int|string $id): ?Jatah
    {
        return $id ? Jatah::query()->lockForUpdate()->findOrFail((int) $id) : null;
    }

    private function pastikanStokCukup(int $dibutuhkan): void
    {
        $tersedia = $this->stok->tersedia();
        if ($dibutuhkan > $tersedia) {
            throw new AturanBisnisException(
                "Stok tidak mencukupi: tersedia $tersedia tabung, diminta $dibutuhkan tabung. Kurangi jumlah atau periksa stok di menu Stok & Jadwal.",
                'jumlah_tabung'
            );
        }
    }

    /**
     * Peringatan jatah (FR-05).
     *
     * @param  int  $kembali  jumlah transaksi ini sendiri yang sudah terhitung di jatah (saat koreksi)
     * @param  bool  $lewatiStatusSelesai  koreksi pada jatah yang sama boleh walau status sudah_diambil
     */
    private function pastikanJatahBisaDiambil(Jatah $jatah, int $jumlah, int $kembali = 0, bool $lewatiStatusSelesai = false): void
    {
        if ($jatah->status === Jatah::BATAL) {
            throw new AturanBisnisException("Jatah {$jatah->kode} sudah dibatalkan.", 'jatah_id');
        }
        if (! $lewatiStatusSelesai && $jatah->sisa_jatah <= 0) {
            throw new AturanBisnisException("Jatah {$jatah->kode} a.n. {$jatah->nama_pemesan} sudah habis diambil.", 'jatah_id');
        }

        $sisa = $jatah->sisa_jatah + $kembali;
        if ($jumlah > $sisa) {
            throw new AturanBisnisException(
                "Jumlah tabung ($jumlah) melebihi sisa jatah ($sisa tabung) milik {$jatah->nama_pemesan}.",
                'jumlah_tabung'
            );
        }
    }
}
