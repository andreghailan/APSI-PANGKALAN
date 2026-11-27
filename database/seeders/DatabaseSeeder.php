<?php

namespace Database\Seeders;

use App\Models\JadwalGas;
use App\Models\Jatah;
use App\Models\Penjualan;
use App\Models\User;
use App\Services\JatahService;
use App\Services\PenjualanService;
use App\Services\StokService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh berbasis skenario Pangkalan Abdul Rahim (gas LPG 3 Kg):
 * 4 minggu penjualan harian, penerimaan gas dari agen tiap Senin & Kamis, jatah pelanggan
 * (termasuk pemesan yang berbeda dengan pengambil), pembatalan/koreksi, dan jadwal gas dari agen.
 *
 * Seluruh data dibuat lewat service aplikasi (bukan insert mentah) sehingga stok, sisa jatah,
 * dan status selalu konsisten, lalu dibuat relatif terhadap tanggal hari ini.
 */
class DatabaseSeeder extends Seeder
{
    private const HARGA = 18000;
    private const HARGA_ANTAR = 20000;

    private const PEMBELI = [
        'Bu Siti Aminah', 'Pak Hendra Wijaya', 'Bu Rohana', 'Pak Darmawan', 'Bu Marlina', 'Pak Agus Salim',
        'Bu Nurhayati', 'Pak Tono', 'Bu Fatimah', 'Pak Syahrul', 'Bu Yuliana', 'Pak Rudi Hartono',
        'Bu Elly Susanti', 'Pak Bambang', 'Bu Wati', 'Pak Joko Susilo', 'Bu Lilis', 'Pak Anwar',
        'Bu Dewi Lestari', 'Pak Mulyadi', 'Bu Halimah', 'Pak Ferry', 'Bu Sumiati', 'Pak Rizal',
        'Bu Retno', 'Pak Usman', 'Bu Tuti Handayani', 'Mas Dimas', 'Mbak Putri', 'Pak Eko Prasetyo',
    ];

    private const KETERANGAN = [
        null, null, null, null, null, 'Langganan', 'Langganan warung', 'Tabung kosong dibawa sendiri',
    ];

    /** @var array<string, Jatah> */
    private array $jatah = [];

    public function run(): void
    {
        mt_srand(20261121);

        DB::transaction(function () {
            $pemilik = User::updateOrCreate(
                ['email' => 'abdulrahim@pangkalan.test'],
                ['name' => 'Abdul Rahim', 'role' => User::ROLE_PEMILIK, 'password' => 'pangkalan123', 'email_verified_at' => now()]
            );

            $stok = app(StokService::class);
            $jatahSvc = app(JatahService::class);
            $penjualan = app(PenjualanService::class);

            $hariIni = Carbon::today();
            $mulai = $hariIni->copy()->subDays(27);

            // Peristiwa jatah, kunci = berapa hari lalu. [kunci, pemesan, telp pemesan, pengambil, telp pengambil, jumlah, catatan]
            $jatahBaru = [
                14 => [['agus', 'Pak Agus Salim', '0812-5501-2288', 'Pak Agus Salim', '0812-5501-2288', 3, null]],
                9 => [['rohana', 'Bu Rohana', '0813-4410-7721', 'Dimas Pratama (anak Bu Rohana)', '0857-7102-3345', 6, 'Diambil anaknya sepulang kerja, bergantian 2 kali']],
                7 => [['syahrul', 'Pak Syahrul (RM Padang Sederhana Jaya)', '0821-6633-9012', 'Fikri (karyawan RM Padang)', '0852-1200-4477', 12, 'Untuk dapur rumah makan, diambil bertahap']],
                6 => [['nurhayati', 'Bu Nurhayati', '0812-3344-9087', 'Dewi (anak Bu Nurhayati)', null, 4, null]],
                5 => [['hendra', 'Pak Hendra Wijaya', '0878-2201-5566', 'Pak Hendra Wijaya', '0878-2201-5566', 4, null]],
                4 => [['tono', 'Pak Tono (Kedai Kopi Tono)', '0813-9988-1245', 'Pak Tono (Kedai Kopi Tono)', '0813-9988-1245', 8, 'Ambil sore setelah kedai tutup']],
                3 => [['siti', 'Bu Siti Aminah (Warung Bu Siti)', '0811-7788-3210', 'Pak Anwar (suami Bu Siti)', '0856-4420-1983', 10, 'Pesan untuk warung, jangan diberikan ke orang lain']],
                2 => [['darmawan', 'Pak Darmawan', '0812-8890-4467', 'Pak Rudi (sopir Pak Darmawan)', '0822-1456-7788', 3, null]],
                1 => [['marlina', 'Bu Marlina', '0857-3321-6609', 'Bu Marlina', '0857-3321-6609', 2, null]],
                0 => [
                    ['yuliana', 'Bu Yuliana', '0813-2209-7765', 'Pak Heru (suami Bu Yuliana)', '0812-6677-3001', 2, null],
                    ['fatimah', 'Bu Fatimah', '0821-9044-1130', 'Ahmad (suami Bu Fatimah)', null, 2, 'Ambil besok pagi'],
                ],
            ];

            // Pengambilan jatah, kunci = berapa hari lalu. [kunci jatah, jumlah]
            $pengambilan = [
                13 => [['agus', 3]],
                6 => [['rohana', 3]],
                5 => [['syahrul', 6]],
                4 => [['hendra', 2]],
                3 => [['tono', 3]],
                2 => [['rohana', 3], ['siti', 4]],
                1 => [['syahrul', 4]],
            ];

            for ($hari = $mulai->copy(); $hari->lte($hariIni); $hari->addDay()) {
                $lalu = (int) $hari->diffInDays($hariIni);
                Carbon::setTestNow($hari->copy()->setTime(7, 15));

                if ($hari->equalTo($mulai)) {
                    $stok->stokAwal(48, $pemilik->id, $hari);
                }

                // Gas masuk tiap Senin dan Kamis (jadwal dari agen).
                if (in_array($hari->dayOfWeekIso, [1, 4], true) && ! $hari->equalTo($mulai)) {
                    Carbon::setTestNow($hari->copy()->setTime(9, 40));
                    $stok->terima(112, $hari, 'Kiriman Agen Berkah Jaya, 112 tabung', $pemilik->id);
                    JadwalGas::create([
                        'tanggal_estimasi' => $hari->toDateString(),
                        'jam_estimasi' => '09:00',
                        'perkiraan_jumlah' => 112,
                        'status' => JadwalGas::TIBA,
                        'sumber_info' => 'List harian agen',
                        'catatan' => 'Tiba sekitar 09.40',
                    ]);
                }

                // Jatah baru hari ini.
                foreach ($jatahBaru[$lalu] ?? [] as [$kunci, $pemesan, $telPemesan, $pengambil, $telPengambil, $jumlah, $catatan]) {
                    Carbon::setTestNow($hari->copy()->setTime(8, 30));
                    $this->jatah[$kunci] = $jatahSvc->buat([
                        'nama_pemesan' => $pemesan, 'telepon_pemesan' => $telPemesan,
                        'nama_pengambil' => $pengambil, 'telepon_pengambil' => $telPengambil,
                        'jumlah_jatah' => $jumlah, 'tanggal' => $hari->toDateString(), 'catatan' => $catatan,
                    ]);
                }

                // Pengambilan jatah (dicatat sebagai penjualan terkait jatah).
                $jam = 10;
                foreach ($pengambilan[$lalu] ?? [] as [$kunci, $jumlah]) {
                    Carbon::setTestNow($hari->copy()->setTime($jam++, 20));
                    $j = $this->jatah[$kunci];
                    $penjualan->simpan([
                        'tanggal' => $hari->toDateString(),
                        'nama_pembeli' => $j->nama_pengambil,
                        'jumlah_tabung' => $jumlah,
                        'harga_satuan' => self::HARGA,
                        'keterangan' => 'Pengambilan jatah '.$j->kode,
                        'jatah_id' => $j->id,
                    ], $pemilik->id);
                }

                // Penjualan biasa.
                $jumlahTransaksi = $lalu === 0 ? 8 : ($hari->isWeekend() ? mt_rand(19, 24) : mt_rand(16, 20));
                $dibatalkan = null;
                $dikoreksi = null;
                for ($i = 0; $i < $jumlahTransaksi; $i++) {
                    // Hari ini baru pagi hari: jam transaksi dirapatkan agar tidak berada di masa depan.
                    Carbon::setTestNow($lalu === 0
                        ? $hari->copy()->setTime(6, min(59, 5 + $i * 6))
                        : $hari->copy()->setTime(7 + intdiv($i * 10, $jumlahTransaksi), mt_rand(0, 59)));

                    $tersedia = $stok->tersedia();
                    if ($tersedia < 1) {
                        break;
                    }
                    $jumlah = min($tersedia, $this->jumlahTabung());
                    $antar = mt_rand(1, 100) <= 15;
                    $trx = $penjualan->simpan([
                        'tanggal' => $hari->toDateString(),
                        'nama_pembeli' => self::PEMBELI[mt_rand(0, count(self::PEMBELI) - 1)],
                        'jumlah_tabung' => $jumlah,
                        'harga_satuan' => $antar ? self::HARGA_ANTAR : self::HARGA,
                        'keterangan' => $antar ? 'Diantar ke rumah (+Rp 2.000)' : self::KETERANGAN[mt_rand(0, count(self::KETERANGAN) - 1)],
                        'jatah_id' => null,
                    ], $pemilik->id);

                    if ($i === 2) {
                        $dibatalkan = $trx;
                    }
                    if ($i === 3 && $jumlah >= 2) {
                        $dikoreksi = $trx;
                    }
                }

                // Contoh pembatalan (kemarin & hari ini) dan koreksi (hari ini): stok & sisa jatah menyesuaikan otomatis.
                if ($lalu <= 1 && $dibatalkan) {
                    Carbon::setTestNow($hari->copy()->setTime($lalu === 0 ? 7 : 12, 5));
                    $penjualan->batalkan($dibatalkan, $lalu === 0 ? 'Pembeli tidak jadi, salah catat' : 'Pembeli batal, uang dikembalikan', $pemilik->id);
                }
                if ($lalu === 0 && $dikoreksi) {
                    Carbon::setTestNow($hari->copy()->setTime($lalu === 0 ? 7 : 12, 20));
                    $penjualan->perbarui($dikoreksi->refresh(), [
                        'tanggal' => $hari->toDateString(),
                        'nama_pembeli' => $dikoreksi->nama_pembeli,
                        'jumlah_tabung' => $dikoreksi->jumlah_tabung - 1,
                        'harga_satuan' => $dikoreksi->harga_satuan,
                        'keterangan' => 'Dikoreksi: semula salah hitung jumlah',
                        'jatah_id' => null,
                    ], $pemilik->id);
                }

                // Jatah yang dibatalkan karena pelanggan pindah (belum ada pengambilan).
                if ($lalu === 1 && isset($this->jatah['nurhayati'])) {
                    Carbon::setTestNow($hari->copy()->setTime(15, 0));
                    $jatahSvc->batalkan($this->jatah['nurhayati'], 'Keluarga pindah ke luar kota, tidak jadi mengambil');
                }

                // Hitung fisik kemarin sore: ada 1 tabung bocor sehingga stok disesuaikan dengan alasan.
                if ($lalu === 1) {
                    Carbon::setTestNow($hari->copy()->setTime(17, 30));
                    $tercatat = $stok->tersedia();
                    if ($tercatat > 1) {
                        $stok->sesuaikan($tercatat - 1, '1 tabung bocor di katup, dikembalikan ke agen', $pemilik->id);
                    }
                }
            }

            Carbon::setTestNow($hariIni->copy()->setTime(18, 45));
            $this->jadwalMendatang($hariIni);
        });

        Carbon::setTestNow();
    }

    /** Jadwal yang sudah diketahui dari list agen (keluar malam hari sebelumnya). */
    private function jadwalMendatang(Carbon $hariIni): void
    {
        $senin = $hariIni->copy()->next(Carbon::MONDAY);
        $kamis = $hariIni->copy()->next(Carbon::THURSDAY);
        $berikutnya = $senin->copy()->addDays(7);

        JadwalGas::create([
            'tanggal_estimasi' => $senin->toDateString(), 'jam_estimasi' => '09:00', 'perkiraan_jumlah' => 112,
            'status' => JadwalGas::TERJADWAL, 'sumber_info' => 'List agen via WhatsApp', 'catatan' => 'Kiriman rutin hari Senin',
        ]);
        JadwalGas::create([
            'tanggal_estimasi' => $kamis->toDateString(), 'jam_estimasi' => null, 'perkiraan_jumlah' => 112,
            'status' => JadwalGas::TERTUNDA, 'sumber_info' => 'Telepon sopir agen', 'catatan' => 'Mobil agen belum berangkat, jam belum pasti',
        ]);
        JadwalGas::create([
            'tanggal_estimasi' => $berikutnya->toDateString(), 'jam_estimasi' => '10:00', 'perkiraan_jumlah' => 100,
            'status' => JadwalGas::TERJADWAL, 'sumber_info' => 'Perkiraan agen', 'catatan' => 'Belum konfirmasi, tunggu list malam sebelumnya',
        ]);
    }

    private function jumlahTabung(): int
    {
        $n = mt_rand(1, 100);

        return match (true) {
            $n <= 55 => 1,
            $n <= 85 => 2,
            $n <= 95 => 3,
            default => 4,
        };
    }
}
