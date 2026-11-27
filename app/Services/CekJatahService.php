<?php

namespace App\Services;

use App\Models\Jatah;
use Illuminate\Support\Collection;

/**
 * Pencarian jatah oleh pengecer di halaman publik. Nomor HP dicocokkan persis, sedangkan nama
 * pemesan atau pengambil dapat dicari sebagian.
 */
class CekJatahService
{
    public const MIN_DIGIT = 9;

    /** Jatah yang sudah selesai tetap ditampilkan sekian hari agar pengecer bisa memastikan sudah terambil. */
    public const HARI_SELESAI = 14;

    public static function nomorValid(?string $telepon): bool
    {
        return strlen((string) preg_replace('/\D+/', '', (string) $telepon)) >= self::MIN_DIGIT;
    }

    /** @return Collection<int, array<string, mixed>> */
    public function cari(string $pencarian): Collection
    {
        $pencarian = trim($pencarian);
        $cariNomor = preg_match('/^[0-9+\-\s()]+$/', $pencarian) === 1;
        $like = '';

        if ($cariNomor) {
            $nomor = nomor_wa($pencarian);
            if ($nomor === null || ! self::nomorValid($pencarian)) {
                return collect();
            }
        } else {
            $like = '%'.strtr($pencarian, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        }

        $jatah = Jatah::query()
            ->where(function ($q) {
                $q->whereIn('status', [Jatah::BELUM, Jatah::SEBAGIAN])
                    ->orWhere(fn ($s) => $s->where('status', Jatah::SELESAI)->where('updated_at', '>=', now()->subDays(self::HARI_SELESAI)));
            })
            ->when($cariNomor, fn ($q) => $q->where(fn ($telepon) => $telepon->whereNotNull('telepon_pemesan')->orWhereNotNull('telepon_pengambil')))
            ->when($cariNomor, fn ($q) => $q->orderByDesc('tanggal')->orderByDesc('id'))
            ->when(! $cariNomor, function ($q) use ($like) {
                $q->where(function ($nama) use ($like) {
                    $nama->whereRaw("nama_pemesan LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("nama_pengambil LIKE ? ESCAPE '!'", [$like]);
                })->orderByDesc('tanggal')->orderByDesc('id');
            })
            ->get();

        return $jatah
            ->filter(fn (Jatah $j) => $cariNomor
                ? (nomor_wa($j->telepon_pemesan) === $nomor || nomor_wa($j->telepon_pengambil) === $nomor)
                : (mb_stripos($j->nama_pemesan, $pencarian) !== false || mb_stripos($j->nama_pengambil, $pencarian) !== false))
            ->map(fn (Jatah $j) => [
                'jatah' => $j,
                'sebagai' => $cariNomor
                    ? (nomor_wa($j->telepon_pemesan) === $nomor ? 'pemesan' : 'pengambil')
                    : (mb_stripos($j->nama_pemesan, $pencarian) !== false ? 'pemesan' : 'pengambil'),
            ])
            ->values();
    }
}
