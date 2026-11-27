<?php

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

if (! function_exists('rupiah')) {
    /** Format angka menjadi "Rp 18.000". */
    function rupiah(int|float|null $angka): string
    {
        return 'Rp '.number_format((float) ($angka ?? 0), 0, ',', '.');
    }
}

if (! function_exists('tgl')) {
    /** Format tanggal bahasa Indonesia, mis. "Jumat, 20 Nov 2026". */
    function tgl(CarbonInterface|string|null $tanggal, string $format = 'l, d M Y'): string
    {
        if ($tanggal === null || $tanggal === '') {
            return '-';
        }

        return Carbon::parse($tanggal)->locale('id')->translatedFormat($format);
    }
}

if (! function_exists('nomor_wa')) {
    /** Ubah 0812-xxxx / +62812xxxx menjadi 62812xxxx untuk tautan wa.me. */
    function nomor_wa(?string $telepon): ?string
    {
        $digit = preg_replace('/\D+/', '', (string) $telepon);

        if ($digit === '') {
            return null;
        }
        if (str_starts_with($digit, '0')) {
            return '62'.substr($digit, 1);
        }
        if (str_starts_with($digit, '8')) {
            return '62'.$digit;
        }

        return $digit;
    }
}
