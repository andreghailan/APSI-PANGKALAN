<?php

namespace App\Services;

use App\Models\JadwalGas;
use App\Models\Jatah;
use Illuminate\Support\Collection;

/** FR-10: teks ringkasan siap salin untuk dikirim pemilik lewat WhatsApp/telepon. */
class RingkasanService
{
    public function jadwalMendatang(int $batas = 3): Collection
    {
        return JadwalGas::query()->mendatang()->limit($batas)->get();
    }

    /** Teks umum jadwal gas yang sudah diketahui, untuk dijawab ke pelanggan yang bertanya (T-03). */
    public function untukJadwal(?Collection $jadwal = null): string
    {
        $jadwal ??= $this->jadwalMendatang(5);

        $baris = ['*'.config('pangkalan.nama').'*', 'Info jadwal gas LPG 3 Kg yang sudah kami ketahui:', ''];

        if ($jadwal->isEmpty()) {
            $baris[] = 'Belum ada info jadwal dari agen. Kami kabari begitu ada kabar.';
        } else {
            foreach ($jadwal as $j) {
                $baris[] = '- '.$this->barisJadwal($j);
            }
            $baris[] = '';
            $baris[] = '_Jadwal berasal dari info agen dan bisa berubah._';
        }

        return implode("\n", $baris);
    }

    public function untukJatah(Jatah $jatah, ?Collection $jadwal = null): string
    {
        $jadwal ??= $this->jadwalMendatang();

        $baris = [
            '*'.config('pangkalan.nama').'*',
            'Info jatah gas LPG 3 Kg ('.$jatah->kode.')',
            '',
            'Pemesan: '.$jatah->nama_pemesan,
            'Yang berhak mengambil: '.$jatah->nama_pengambil,
            'Jatah: '.$jatah->jumlah_jatah.' tabung',
            'Sudah diambil: '.$jatah->jumlah_diambil.' tabung',
            'Sisa jatah: '.$jatah->sisa_jatah.' tabung',
            'Status: '.$jatah->status_label,
            '',
            'Jadwal gas yang sudah diketahui:',
        ];

        if ($jadwal->isEmpty()) {
            $baris[] = '- Belum ada info jadwal dari agen. Kami kabari begitu ada kabar.';
        } else {
            foreach ($jadwal as $j) {
                $baris[] = '- '.$this->barisJadwal($j);
            }
            $baris[] = '_Jadwal berasal dari info agen dan bisa berubah._';
        }

        if ($jatah->beda_orang && $jatah->bisa_diambil) {
            $baris[] = '';
            $baris[] = 'Mohon pengambilan dilakukan atas nama '.$jatah->nama_pengambil.' ya. Terima kasih.';
        } else {
            $baris[] = '';
            $baris[] = 'Terima kasih.';
        }

        return implode("\n", $baris);
    }

    private function barisJadwal(JadwalGas $j): string
    {
        $teks = tgl($j->tanggal_estimasi);
        $teks .= $j->jam ? ' sekitar pukul '.str_replace(':', '.', $j->jam).' WIB' : ' (jam belum pasti)';

        if ($j->perkiraan_jumlah) {
            $teks .= ', perkiraan '.$j->perkiraan_jumlah.' tabung';
        }
        if ($j->status === JadwalGas::TERTUNDA) {
            $teks .= ' [TERTUNDA]';
        }
        if ($j->catatan) {
            $teks .= '. '.$j->catatan;
        }

        return $teks;
    }
}
