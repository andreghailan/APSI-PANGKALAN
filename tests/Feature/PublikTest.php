<?php

namespace Tests\Feature;

use App\Models\JadwalGas;
use App\Models\Jatah;
use App\Services\JatahService;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanPangkalan;
use Tests\TestCase;

/** Halaman awal publik untuk pengecer: hanya-baca, tanpa akun, tanpa membocorkan data pelanggan lain. */
class PublikTest extends TestCase
{
    use RefreshDatabase, SiapkanPangkalan;

    public function test_halaman_awal_publik_tampil_tanpa_login(): void
    {
        $this->get('/')->assertOk()->assertSee('Cek jatah gas Anda')->assertSee('Jadwal gas dari agen')->assertSee('Masuk Pemilik')
            ->assertSee('src="http://localhost/favicon.ico"', false);
    }

    public function test_halaman_publik_hanya_menampilkan_status_stok_umum_bukan_angka(): void
    {
        app(StokService::class)->stokAwal(57);
        $this->get('/')->assertOk()->assertSee('Gas tersedia')->assertDontSeeText('57 tabung');

        app(StokService::class)->sesuaikan(8, 'hitung fisik');
        $this->get('/')->assertSee('Stok menipis');

        app(StokService::class)->sesuaikan(0, 'habis');
        $this->get('/')->assertSee('Stok sedang habis');
    }

    public function test_jadwal_mendatang_tampil_dan_jadwal_lalu_tidak(): void
    {
        JadwalGas::create(['tanggal_estimasi' => today()->addDay()->toDateString(), 'jam_estimasi' => '09:00', 'status' => 'terjadwal', 'sumber_info' => 'List internal agen']);
        JadwalGas::create(['tanggal_estimasi' => today()->subDays(3)->toDateString(), 'jam_estimasi' => '08:00', 'status' => 'tiba']);

        $r = $this->get('/')->assertOk()->assertSee('sekitar 09.00 WIB');
        $r->assertDontSee('08.00 WIB')->assertDontSee('List internal agen');   // sumber info internal tidak dibuka
    }

    public function test_pemilik_yang_sedang_masuk_melihat_tautan_ke_beranda_pemilik(): void
    {
        $this->masukSebagaiPemilik();
        $this->get('/')->assertOk()->assertSee('Ke Beranda Pemilik');
        $this->post('/keluar');
        $this->get('/masuk')->assertOk();
    }

    public function test_pemilik_yang_sudah_masuk_dari_halaman_masuk_diarahkan_ke_beranda(): void
    {
        $this->masukSebagaiPemilik();
        $this->get('/masuk')->assertRedirect('/beranda');
    }

    public function test_cek_jatah_dengan_nomor_pemesan_dalam_berbagai_format(): void
    {
        $this->masukSebagaiPemilik();
        $this->buatJatah(['telepon_pemesan' => '0813-4410-7721', 'jumlah_jatah' => 6]);
        auth()->logout();
        $this->app['auth']->forgetGuards();

        foreach (['0813-4410-7721', '081344107721', '+62 813 4410 7721', '6281344107721'] as $nomor) {
            $this->post('/cek-jatah', ['telepon' => $nomor])->assertOk()
                ->assertSee('a.n. Bu Rohana')->assertSee('Yang berhak mengambil')->assertSee('Dimas Pratama')->assertSeeText('Sisa 6 tabung');
        }
    }

    public function test_pengambil_juga_bisa_mengecek_lewat_nomornya_sendiri(): void
    {
        $this->masukSebagaiPemilik();
        $this->buatJatah(['telepon_pengambil' => '0857-7102-3345']);
        $this->app['auth']->forgetGuards();
        auth()->logout();

        $this->post('/cek-jatah', ['telepon' => '085771023345'])->assertOk()->assertSee('terdaftar sebagai pengambil')->assertSee('a.n. Bu Rohana');
    }

    public function test_cek_jatah_bisa_mencari_nama_pemesan_atau_pengambil(): void
    {
        $this->masukSebagaiPemilik();
        $this->buatJatah([
            'nama_pemesan' => 'Bu Rohana',
            'nama_pengambil' => 'Dimas Pratama',
            'telepon_pemesan' => '0813-4410-7721',
            'telepon_pengambil' => '0857-7102-3345',
        ]);
        $this->buatJatah([
            'nama_pemesan' => 'Pak Tono',
            'nama_pengambil' => 'Pak Tono',
            'telepon_pemesan' => null,
            'telepon_pengambil' => null,
        ]);
        $this->app['auth']->forgetGuards();
        auth()->logout();

        $this->post('/cek-jatah', ['telepon' => 'Rohana'])->assertOk()
            ->assertSee('a.n. Bu Rohana')->assertDontSee('Pak Tono');
        $this->post('/cek-jatah', ['telepon' => 'Dimas'])->assertOk()
            ->assertSee('a.n. Bu Rohana')->assertSee('Pencarian ini terdaftar sebagai pengambil')->assertDontSee('Pak Tono');
        $this->post('/cek-jatah', ['telepon' => 'Tono'])->assertOk()->assertSee('a.n. Pak Tono');
    }

    public function test_hasil_hanya_jatah_milik_nomor_itu_dan_tidak_membocorkan_data_lain(): void
    {
        $this->masukSebagaiPemilik();
        $this->buatJatah(['nama_pemesan' => 'Bu Rohana', 'telepon_pemesan' => '0813-4410-7721', 'telepon_pengambil' => '0857-7102-3345', 'catatan' => 'Catatan internal rahasia']);
        $this->buatJatah(['nama_pemesan' => 'Pak Tono', 'nama_pengambil' => 'Pak Tono', 'telepon_pemesan' => '0813-9988-1245', 'telepon_pengambil' => '0813-9988-1245']);
        $this->app['auth']->forgetGuards();

        $r = $this->post('/cek-jatah', ['telepon' => '0813-4410-7721'])->assertOk();
        $r->assertSee('Bu Rohana')->assertDontSee('Pak Tono')
            ->assertDontSee('Catatan internal rahasia')            // catatan internal tidak dibuka
            ->assertDontSee('0857-7102-3345')->assertDontSee('085771023345');   // nomor pengambil tidak ditampilkan
    }

    public function test_nomor_yang_hanya_mirip_sebagian_tidak_cocok(): void
    {
        $this->masukSebagaiPemilik();
        $this->buatJatah(['telepon_pemesan' => '0813-4410-7721']);
        $this->app['auth']->forgetGuards();

        $this->post('/cek-jatah', ['telepon' => '0813-4410-772'])->assertOk()->assertSee('Belum ada jatah aktif')->assertDontSee('Bu Rohana');
        $this->post('/cek-jatah', ['telepon' => '081344107'])->assertOk()->assertSee('Belum ada jatah aktif')->assertDontSee('Bu Rohana');
    }

    public function test_jatah_dibatalkan_tidak_tampil_dan_jatah_selesai_lama_tidak_tampil(): void
    {
        $this->masukSebagaiPemilik();
        $batal = $this->buatJatah(['nama_pemesan' => 'Bu Dibatalkan', 'telepon_pemesan' => '0811-1111-2222']);
        app(JatahService::class)->batalkan($batal, 'tidak jadi');

        $lama = $this->buatJatah(['nama_pemesan' => 'Bu Selesai Lama', 'telepon_pemesan' => '0811-1111-2222', 'jumlah_jatah' => 1]);
        $this->post('/transaksi', $this->dataTransaksi(['jatah_id' => $lama->id, 'jumlah_tabung' => 1, 'konfirmasi_pengambil' => '1']));
        $this->assertSame(Jatah::SELESAI, $lama->fresh()->status);
        Jatah::whereKey($lama->id)->update(['updated_at' => now()->subDays(30)]);
        $baru = $this->buatJatah(['nama_pemesan' => 'Bu Masih Berjalan', 'telepon_pemesan' => '0811-1111-2222']);
        $this->app['auth']->forgetGuards();

        $this->post('/cek-jatah', ['telepon' => '0811-1111-2222'])->assertOk()
            ->assertSee('Bu Masih Berjalan')->assertDontSee('Bu Dibatalkan')->assertDontSee('Bu Selesai Lama');
    }

    public function test_jatah_baru_selesai_masih_tampil_dengan_keterangan_sudah_diambil(): void
    {
        $this->masukSebagaiPemilik();
        $j = $this->buatJatah(['telepon_pemesan' => '0811-1111-2222', 'jumlah_jatah' => 1]);
        $this->post('/transaksi', $this->dataTransaksi(['jatah_id' => $j->id, 'jumlah_tabung' => 1, 'konfirmasi_pengambil' => '1']));
        $this->app['auth']->forgetGuards();

        $this->post('/cek-jatah', ['telepon' => '0811-1111-2222'])->assertOk()->assertSee('sudah diambil semuanya');
    }

    public function test_validasi_nomor(): void
    {
        $this->post('/cek-jatah', ['telepon' => ''])->assertSessionHasErrors('telepon');
        $this->post('/cek-jatah', ['telepon' => '0812'])->assertSessionHasErrors('telepon');
        $this->post('/cek-jatah', ['telepon' => 'x'])->assertSessionHasErrors('telepon');
        $this->post('/cek-jatah', ['telepon' => str_repeat('1', 30)])->assertSessionHasErrors('telepon');
    }

    public function test_pencarian_dibatasi_laju_untuk_mencegah_penebakan_nomor(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->post('/cek-jatah', ['telepon' => '08120000000'.$i])->assertOk();
        }
        $this->post('/cek-jatah', ['telepon' => '081200000099'])->assertStatus(429);
    }

    public function test_halaman_kelola_tetap_tertutup_untuk_tamu(): void
    {
        foreach (['/beranda', '/jatah', '/riwayat', '/stok'] as $url) {
            $this->get($url)->assertRedirect('/masuk');
        }
    }
}
