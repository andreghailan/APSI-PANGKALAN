<?php

namespace Tests\Feature;

use App\Models\JadwalGas;
use App\Models\Jatah;
use App\Services\RingkasanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanPangkalan;
use Tests\TestCase;

/** UC-03, FR-04, FR-05, FR-09, FR-10. */
class JatahTest extends TestCase
{
    use RefreshDatabase, SiapkanPangkalan;

    public function test_jatah_baru_tersimpan_dengan_sisa_sama_dengan_jumlah_dan_status_belum_diambil(): void
    {
        $this->masukSebagaiPemilik();

        $this->post('/jatah', [
            'nama_pemesan' => 'Bu Siti Aminah', 'telepon_pemesan' => '0811-7788-3210',
            'nama_pengambil' => 'Pak Anwar', 'telepon_pengambil' => '0856-4420-1983',
            'jumlah_jatah' => 10, 'tanggal' => today()->toDateString(), 'catatan' => 'Untuk warung',
        ])->assertRedirect()->assertSessionHas('sukses');

        $j = Jatah::firstOrFail();
        $this->assertSame(10, $j->sisa_jatah);
        $this->assertSame(Jatah::BELUM, $j->status);
        $this->assertTrue($j->beda_orang);
        $this->assertSame('JT-0001', $j->kode);
    }

    public function test_validasi_jatah(): void
    {
        $this->masukSebagaiPemilik();

        $this->post('/jatah', ['nama_pemesan' => '', 'nama_pengambil' => '', 'jumlah_jatah' => 0, 'tanggal' => 'bukan-tanggal'])
            ->assertSessionHasErrors(['nama_pemesan', 'nama_pengambil', 'jumlah_jatah', 'tanggal']);
        $this->get('/jatah/baru')->assertOk()
            ->assertDontSee('pemesan: null', false)
            ->assertDontSee('pengambil: null', false);
        $this->post('/jatah', ['nama_pemesan' => 'A', 'nama_pengambil' => 'B', 'telepon_pemesan' => 'abc', 'jumlah_jatah' => 1, 'tanggal' => today()->toDateString()])
            ->assertSessionHasErrors('telepon_pemesan');
    }

    public function test_daftar_jatah_dan_pencarian_per_pelanggan(): void
    {
        $this->masukSebagaiPemilik();
        $this->buatJatah(['nama_pemesan' => 'Bu Rohana', 'nama_pengambil' => 'Dimas Pratama']);
        $this->buatJatah(['nama_pemesan' => 'Pak Tono', 'nama_pengambil' => 'Pak Tono', 'telepon_pemesan' => '0813-9988-1245', 'telepon_pengambil' => '0813-9988-1245']);

        $this->get('/jatah')->assertOk()->assertSee('Bu Rohana')->assertSee('Pak Tono')
            ->assertSee('JT-0001')->assertSee('JT-0002')
            ->assertSee('Masih 6 tabung lagi')->assertDontSee('Salin Ringkasan')->assertDontSee('Dimas Pratama', false);
        $this->get('/jatah?q=dimas')->assertOk()->assertSee('Bu Rohana')->assertDontSee('Pak Tono', false);   // cari lewat nama pengambil
        $this->get('/jatah?q=9988')->assertOk()->assertSee('Pak Tono')->assertDontSee('Bu Rohana', false);   // cari lewat nomor telepon
    }

    public function test_nama_pemesan_duplikat_ditolak_tanpa_membedakan_case_dan_spasi_tepi(): void
    {
        $this->masukSebagaiPemilik();
        $this->buatJatah(['nama_pemesan' => 'Siti Aminah']);

        $this->post('/jatah', [
            'nama_pemesan' => '  sItI   aMiNaH  ',
            'nama_pengambil' => 'Orang Lain',
            'jumlah_jatah' => 2,
            'tanggal' => today()->toDateString(),
        ])->assertSessionHasErrors([
            'nama_pemesan' => 'Sudah ada jatah yang masih berjalan atas nama ini (kode JT-0001). Jika ini orang yang berbeda, tambahkan keterangan pada nama, misalnya: Pak Tono (Gang Mawar).',
        ]);

        $this->assertDatabaseCount('jatah', 1);
    }

    public function test_nama_pemesan_duplikat_ditolak_saat_mengubah_jatah(): void
    {
        $this->masukSebagaiPemilik();
        $this->buatJatah(['nama_pemesan' => 'Siti Aminah']);
        $jatahKedua = $this->buatJatah(['nama_pemesan' => 'Dewi Lestari']);

        $this->put("/jatah/{$jatahKedua->id}", [
            'nama_pemesan' => ' siti aminah ',
            'nama_pengambil' => 'Orang Lain',
            'jumlah_jatah' => 6,
            'tanggal' => today()->toDateString(),
        ])->assertSessionHasErrors([
            'nama_pemesan' => 'Sudah ada jatah yang masih berjalan atas nama ini (kode JT-0001). Jika ini orang yang berbeda, tambahkan keterangan pada nama, misalnya: Pak Tono (Gang Mawar).',
        ]);

        $this->assertSame('Dewi Lestari', $jatahKedua->fresh()->nama_pemesan);
    }

    public function test_nama_sama_dengan_jatah_dibatalkan_boleh_digunakan_kembali(): void
    {
        $this->masukSebagaiPemilik();
        $jatahLama = $this->buatJatah(['nama_pemesan' => 'Siti Aminah']);
        $this->post("/jatah/{$jatahLama->id}/batal", ['alasan' => 'Tidak jadi']);

        $this->post('/jatah', [
            'nama_pemesan' => 'Siti Aminah',
            'nama_pengambil' => 'Siti Aminah',
            'jumlah_jatah' => 2,
            'tanggal' => today()->toDateString(),
        ])->assertRedirect();
    }

    public function test_nama_sama_dengan_jatah_selesai_boleh_digunakan_kembali(): void
    {
        $this->masukSebagaiPemilik();
        $this->buatJatah(['nama_pemesan' => 'Siti Aminah'])
            ->update(['status' => Jatah::SELESAI, 'sisa_jatah' => 0]);

        $this->post('/jatah', [
            'nama_pemesan' => 'Siti Aminah',
            'nama_pengambil' => 'Siti Aminah',
            'jumlah_jatah' => 2,
            'tanggal' => today()->toDateString(),
        ])->assertRedirect();
    }

    public function test_nama_sama_dengan_nomor_telepon_berbeda_tetap_ditolak(): void
    {
        $this->masukSebagaiPemilik();
        $this->buatJatah(['nama_pemesan' => 'Siti Aminah', 'telepon_pemesan' => '0813-4410-7721']);

        $this->post('/jatah', [
            'nama_pemesan' => 'Siti Aminah',
            'telepon_pemesan' => '0812-0000-1111',
            'nama_pengambil' => 'Siti Aminah',
            'jumlah_jatah' => 2,
            'tanggal' => today()->toDateString(),
        ])->assertSessionHasErrors([
            'nama_pemesan' => 'Sudah ada jatah yang masih berjalan atas nama ini (kode JT-0001). Jika ini orang yang berbeda, tambahkan keterangan pada nama, misalnya: Pak Tono (Gang Mawar).',
        ]);

        $this->assertDatabaseCount('jatah', 1);
    }

    public function test_mengubah_jatah_sendiri_tanpa_mengganti_nama_boleh_dilakukan(): void
    {
        $this->masukSebagaiPemilik();
        $jatah = $this->buatJatah(['nama_pemesan' => 'Siti Aminah']);

        $this->put("/jatah/{$jatah->id}", [
            'nama_pemesan' => 'Siti Aminah',
            'nama_pengambil' => 'Dimas Pratama',
            'jumlah_jatah' => 8,
            'tanggal' => today()->toDateString(),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(8, $jatah->fresh()->jumlah_jatah);
    }

    public function test_ringkasan_siap_salin_memuat_jatah_sisa_pengambil_dan_jadwal(): void
    {
        $this->masukSebagaiPemilik();
        $j = $this->buatJatah(['jumlah_jatah' => 6]);
        JadwalGas::create(['tanggal_estimasi' => today()->addDay()->toDateString(), 'jam_estimasi' => '09:00', 'perkiraan_jumlah' => 112, 'status' => 'terjadwal']);

        $teks = app(RingkasanService::class)->untukJatah($j);
        $this->assertStringContainsString('Pemesan: Bu Rohana', $teks);
        $this->assertStringContainsString('Yang berhak mengambil: Dimas Pratama', $teks);
        $this->assertStringContainsString('Sisa jatah: 6 tabung', $teks);
        $this->assertStringContainsString('sekitar pukul 09.00 WIB', $teks);
        $this->assertStringContainsString('bisa berubah', $teks);

        $this->get("/jatah/{$j->id}")->assertOk()->assertSee('Ringkasan untuk pelanggan')->assertSee('Buka WhatsApp')
            ->assertSee('Yang berhak mengambil')->assertSee('Masih 6 tabung lagi')->assertSee('Keterangan: Belum diambil');
    }

    public function test_ubah_jumlah_jatah_menghitung_ulang_sisa_dan_tidak_boleh_di_bawah_yang_diambil(): void
    {
        $this->masukSebagaiPemilik();
        $j = $this->buatJatah(['jumlah_jatah' => 6]);
        $this->post('/transaksi', $this->dataTransaksi(['jatah_id' => $j->id, 'jumlah_tabung' => 4, 'konfirmasi_pengambil' => '1']));

        $kirim = fn (int $jumlah) => $this->put("/jatah/{$j->id}", [
            'nama_pemesan' => 'Bu Rohana', 'nama_pengambil' => 'Dimas Pratama', 'jumlah_jatah' => $jumlah, 'tanggal' => today()->toDateString(),
        ]);

        $kirim(3)->assertSessionHasErrors('jumlah_jatah');
        $this->assertSame(2, $j->fresh()->sisa_jatah);

        $kirim(8)->assertSessionHasNoErrors();
        $this->assertSame(4, $j->fresh()->sisa_jatah);

        $kirim(4)->assertSessionHasNoErrors();
        $this->assertSame(Jatah::SELESAI, $j->fresh()->status);
    }

    public function test_batalkan_dan_aktifkan_kembali_jatah(): void
    {
        $this->masukSebagaiPemilik();
        $j = $this->buatJatah();

        $this->post("/jatah/{$j->id}/batal", ['alasan' => 'Pelanggan pindah'])->assertRedirect("/jatah/{$j->id}");
        $this->assertSame(Jatah::BATAL, $j->fresh()->status);
        $this->get('/jatah')->assertDontSee('Bu Rohana', false);                       // tidak tampil di daftar berjalan
        $this->get('/jatah?status=dibatalkan')->assertSee('Bu Rohana');

        $this->post('/transaksi', $this->dataTransaksi(['jatah_id' => $j->id, 'konfirmasi_pengambil' => '1']))->assertSessionHasErrors('jatah_id');

        $this->post("/jatah/{$j->id}/aktifkan");
        $this->assertSame(Jatah::BELUM, $j->fresh()->status);
    }

    public function test_jatah_yang_sudah_diambil_sebagian_tidak_bisa_dibatalkan(): void
    {
        $this->masukSebagaiPemilik();
        $j = $this->buatJatah();
        $this->post('/transaksi', $this->dataTransaksi(['jatah_id' => $j->id, 'jumlah_tabung' => 1, 'konfirmasi_pengambil' => '1']));

        $this->get("/jatah/{$j->id}")->assertSee('Baru diambil sebagian');
        $this->post("/jatah/{$j->id}/batal")->assertSessionHasErrors('aturan');
        $this->assertSame(Jatah::SEBAGIAN, $j->fresh()->status);
    }

    public function test_format_nomor_whatsapp(): void
    {
        $this->assertSame('6281344107721', nomor_wa('0813-4410-7721'));
        $this->assertSame('6281344107721', nomor_wa('+62 813 4410 7721'));
        $this->assertNull(nomor_wa(''));
        $this->assertNull(nomor_wa(null));
    }
}
