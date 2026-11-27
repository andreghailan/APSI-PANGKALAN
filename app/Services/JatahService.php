<?php

namespace App\Services;

use App\Exceptions\AturanBisnisException;
use App\Models\Jatah;
use Illuminate\Support\Facades\DB;

/** D3 Jatah Pelanggan (T-02, FR-04, FR-05, FR-06). */
class JatahService
{
    public function buat(array $data): Jatah
    {
        return Jatah::create([
            ...$data,
            'sisa_jatah' => $data['jumlah_jatah'],
            'status' => Jatah::BELUM,
        ]);
    }

    public function perbarui(Jatah $jatah, array $data): Jatah
    {
        return DB::transaction(function () use ($jatah, $data) {
            $jatah = Jatah::query()->lockForUpdate()->findOrFail($jatah->id);

            if ($jatah->status === Jatah::BATAL) {
                throw new AturanBisnisException('Jatah yang dibatalkan tidak bisa diubah. Aktifkan kembali lebih dulu.');
            }

            $diambil = $jatah->jumlah_diambil;
            if ((int) $data['jumlah_jatah'] < $diambil) {
                throw new AturanBisnisException(
                    "Jumlah jatah tidak boleh kurang dari yang sudah diambil ($diambil tabung).",
                    'jumlah_jatah'
                );
            }

            $jatah->fill($data)->save();

            return $this->hitungUlang($jatah);
        });
    }

    /** Jatah hanya bisa dibatalkan bila belum ada pengambilan (stok tidak ikut berubah). */
    public function batalkan(Jatah $jatah, ?string $alasan = null): Jatah
    {
        return DB::transaction(function () use ($jatah, $alasan) {
            $jatah = Jatah::query()->lockForUpdate()->findOrFail($jatah->id);

            if ($jatah->status === Jatah::BATAL) {
                throw new AturanBisnisException('Jatah ini sudah dibatalkan.');
            }
            if ($jatah->jumlah_diambil > 0) {
                throw new AturanBisnisException(
                    'Jatah sudah diambil '.$jatah->jumlah_diambil.' tabung. Untuk menutupnya, ubah jumlah jatah menjadi sebanyak yang sudah diambil.'
                );
            }

            $jatah->status = Jatah::BATAL;
            if ($alasan) {
                $jatah->catatan = trim(($jatah->catatan ? $jatah->catatan.' | ' : '').'Dibatalkan: '.$alasan);
            }
            $jatah->save();

            return $jatah;
        });
    }

    public function aktifkan(Jatah $jatah): Jatah
    {
        return DB::transaction(function () use ($jatah) {
            $jatah = Jatah::query()->lockForUpdate()->findOrFail($jatah->id);

            if ($jatah->status !== Jatah::BATAL) {
                throw new AturanBisnisException('Jatah ini tidak dalam keadaan dibatalkan.');
            }

            $jatah->status = Jatah::BELUM;

            return $this->hitungUlang($jatah);
        });
    }

    /**
     * FR-05: sisa jatah & status selalu dihitung dari transaksi aktif yang terkait,
     * sehingga koreksi/pembatalan transaksi otomatis ikut menyesuaikan.
     */
    public function hitungUlang(Jatah $jatah): Jatah
    {
        $diambil = (int) $jatah->penjualan()->where('status', 'aktif')->sum('jumlah_tabung');
        $jatah->sisa_jatah = max(0, $jatah->jumlah_jatah - $diambil);

        if ($jatah->status !== Jatah::BATAL) {
            $jatah->status = match (true) {
                $diambil <= 0 => Jatah::BELUM,
                $jatah->sisa_jatah === 0 => Jatah::SELESAI,
                default => Jatah::SEBAGIAN,
            };
        }

        $jatah->save();

        return $jatah;
    }
}
