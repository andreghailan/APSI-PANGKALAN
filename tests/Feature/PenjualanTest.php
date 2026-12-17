<?php

namespace Tests\Feature;

use App\Models\Jatah;
use App\Models\Penjualan;
use App\Models\StokMutasi;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanPangkalan;
use Tests\TestCase;

/** UC-01, UC-02, FR-01 s.d. FR-07. */
class PenjualanTest extends TestCase
{
    use RefreshDatabase, SiapkanPangkalan;

    private function stok(): int
    {
        return app(StokService::class)->tersedia();
    }

    public function test_formulir_catat_transaksi_tampil(): void
    {
        $this->masukSebagaiPemilik();
        $this->buatJatah();

        $this->get('/transaksi/baru')->assertOk()->assertSee('Catat Penjualan')->assertSee('Bu Rohana')
            ->assertSee('Beli biasa')->assertSee('Ambil jatah')->assertSee('Periksa dan Simpan')
            ->assertSee('Isi tambahan (kalau perlu)');
    }

    public function test_formulir_pengambilan_dari_jatah_menginisialisasi_pilihan_otomatis(): void
    {
        $this->masukSebagaiPemilik();
        $jatah = $this->buatJatah();

        $this->get("/transaksi/baru?jatah={$jatah->id}")
            ->assertOk()
            ->assertSee(', 50, false, true)', false)
            ->assertSee('if (autoPilihJatah && this.j) this.pilihJatah();', false);
    }

    public function test_transaksi_tersimpan_dan_stok_berkurang_otomatis(): void
    {
        $this->masukSebagaiPemilik(50);

        $this->post('/transaksi', $this->dataTransaksi(['jumlah_tabung' => 3]))->assertRedirect('/transaksi/baru')->assertSessionHas('sukses');

        $p = Penjualan::firstOrFail();
        $this->assertSame(3, $p->jumlah_tabung);
        $this->assertSame(54000, $p->total_harga);
        $this->assertSame(47, $this->stok());
        $this->assertDatabaseHas('stok_mutasi', ['penjualan_id' => $p->id, 'jenis' => StokMutasi::PENJUALAN, 'jumlah' => -3, 'stok_sesudah' => 47]);
        $this->get('/transaksi/baru')->assertSee('Tersimpan. Stok sekarang 47 tabung.');
    }

    public function test_transaksi_ditolak_bila_stok_kurang_dan_tidak_ada_data_tersimpan(): void
    {
        $this->masukSebagaiPemilik(2);

        $this->from('/transaksi/baru')->post('/transaksi', $this->dataTransaksi(['jumlah_tabung' => 5]))
            ->assertRedirect('/transaksi/baru')->assertSessionHasErrors('jumlah_tabung');

        $this->get('/transaksi/baru')->assertSee('Stok tinggal 2 tabung, jadi tidak bisa menjual 5.');
        $this->assertSame(0, Penjualan::count());
        $this->assertSame(2, $this->stok());
    }

    public function test_validasi_formulir_berbahasa_indonesia(): void
    {
        $this->masukSebagaiPemilik();

        $this->post('/transaksi', $this->dataTransaksi(['nama_pembeli' => '', 'jumlah_tabung' => 0]))
            ->assertSessionHasErrors(['nama_pembeli', 'jumlah_tabung']);
        $this->post('/transaksi', $this->dataTransaksi(['tanggal' => today()->addDay()->toDateString()]))
            ->assertSessionHasErrors('tanggal');
        $this->assertSame(0, Penjualan::count());
    }

    public function test_harga_dengan_titik_ribuan_diterima(): void
    {
        $this->masukSebagaiPemilik();

        $this->post('/transaksi', $this->dataTransaksi(['harga_satuan' => '20.000', 'jumlah_tabung' => 1]))->assertSessionHasNoErrors();
        $this->assertSame(20000, Penjualan::first()->harga_satuan);
    }

    public function test_pengambilan_jatah_wajib_konfirmasi_pengambil(): void
    {
        $this->masukSebagaiPemilik();
        $jatah = $this->buatJatah();

        $this->post('/transaksi', $this->dataTransaksi(['jatah_id' => $jatah->id, 'nama_pembeli' => 'Dimas Pratama', 'jumlah_tabung' => 2]))
            ->assertSessionHasErrors('konfirmasi_pengambil');
        $this->assertSame(0, Penjualan::count());
    }

    public function test_pengambilan_jatah_memperbarui_sisa_dan_status_otomatis(): void
    {
        $this->masukSebagaiPemilik();
        $jatah = $this->buatJatah(['jumlah_jatah' => 6]);

        $ambil = fn (int $n) => $this->post('/transaksi', $this->dataTransaksi([
            'jatah_id' => $jatah->id, 'nama_pembeli' => 'Dimas Pratama', 'jumlah_tabung' => $n, 'konfirmasi_pengambil' => '1',
        ]))->assertSessionHasNoErrors();

        $ambil(2);
        $jatah->refresh();
        $this->assertSame(4, $jatah->sisa_jatah);
        $this->assertSame(Jatah::SEBAGIAN, $jatah->status);

        $ambil(4);
        $jatah->refresh();
        $this->assertSame(0, $jatah->sisa_jatah);
        $this->assertSame(Jatah::SELESAI, $jatah->status);
        $this->assertSame(44, $this->stok());
    }

    public function test_peringatan_bila_melebihi_sisa_jatah(): void
    {
        $this->masukSebagaiPemilik();
        $jatah = $this->buatJatah(['jumlah_jatah' => 3]);

        $this->post('/transaksi', $this->dataTransaksi([
            'jatah_id' => $jatah->id, 'jumlah_tabung' => 4, 'konfirmasi_pengambil' => '1',
        ]))->assertSessionHasErrors('jumlah_tabung');

        $this->assertSame(0, Penjualan::count());
        $this->assertSame(50, $this->stok());
        $this->assertSame(3, $jatah->fresh()->sisa_jatah);
    }

    public function test_koreksi_jumlah_menyesuaikan_stok_dan_sisa_jatah(): void
    {
        $this->masukSebagaiPemilik();
        $jatah = $this->buatJatah(['jumlah_jatah' => 6]);
        $this->post('/transaksi', $this->dataTransaksi(['jatah_id' => $jatah->id, 'jumlah_tabung' => 4, 'konfirmasi_pengambil' => '1']));
        $p = Penjualan::firstOrFail();
        $this->assertSame(46, $this->stok());

        $this->get("/riwayat/{$p->id}/koreksi")->assertOk()->assertSee('Perbaiki penjualan '.$p->kode);
        $this->put("/riwayat/{$p->id}", $this->dataTransaksi(['jatah_id' => $jatah->id, 'jumlah_tabung' => 3]))->assertRedirect("/riwayat/{$p->id}");

        $this->assertSame(3, $p->fresh()->jumlah_tabung);
        $this->assertSame(47, $this->stok());
        $this->assertSame(3, $jatah->fresh()->sisa_jatah);
        $this->assertDatabaseHas('stok_mutasi', ['jenis' => StokMutasi::KOREKSI, 'jumlah' => 1]);
    }

    public function test_pembatalan_mengembalikan_stok_dan_sisa_jatah_serta_tidak_masuk_rekap(): void
    {
        $this->masukSebagaiPemilik();
        $jatah = $this->buatJatah(['jumlah_jatah' => 6]);
        $this->post('/transaksi', $this->dataTransaksi(['jatah_id' => $jatah->id, 'jumlah_tabung' => 6, 'konfirmasi_pengambil' => '1']));
        $p = Penjualan::firstOrFail();
        $this->assertSame(Jatah::SELESAI, $jatah->fresh()->status);

        $this->post("/riwayat/{$p->id}/batal", ['alasan' => 'Salah catat'])->assertRedirect("/riwayat/{$p->id}");

        $this->assertTrue($p->fresh()->dibatalkan);
        $this->assertSame(50, $this->stok());
        $this->assertSame(6, $jatah->fresh()->sisa_jatah);
        $this->assertSame(Jatah::BELUM, $jatah->fresh()->status);

        $this->post("/riwayat/{$p->id}/batal")->assertSessionHasErrors('aturan');
        $this->get("/riwayat/{$p->id}/koreksi")->assertRedirect("/riwayat/{$p->id}");
        $this->get('/riwayat')->assertOk()->assertSee('Dibatalkan');
    }

    public function test_pencarian_riwayat_per_nama_dan_kode_serta_filter_tanggal(): void
    {
        $this->masukSebagaiPemilik();
        // Dibuat langsung lewat model agar tidak ada pesan flash "tersimpan" yang ikut tampil di halaman riwayat.
        Penjualan::create(['tanggal' => today(), 'nama_pembeli' => 'Bu Siti Aminah', 'jumlah_tabung' => 2, 'harga_satuan' => 18000, 'total_harga' => 36000]);
        $tono = Penjualan::create(['tanggal' => today()->subDays(10), 'nama_pembeli' => 'Pak Tono', 'jumlah_tabung' => 2, 'harga_satuan' => 18000, 'total_harga' => 36000]);

        $this->get('/riwayat?q=siti')->assertOk()->assertSee('Bu Siti Aminah')->assertDontSee('Pak Tono', false);
        $this->get('/riwayat?q='.$tono->kode)->assertOk()->assertSee('Pak Tono');
        $this->get('/riwayat?dari='.today()->subDays(2)->toDateString())->assertOk()->assertSee('Bu Siti Aminah')->assertDontSee('Pak Tono', false);
        $this->get('/riwayat?q=tidak-ada-orang-ini')->assertOk()->assertSee('Tidak ada penjualan yang cocok');
    }

    public function test_rekap_harian_dan_mingguan_hanya_menghitung_transaksi_aktif(): void
    {
        $this->masukSebagaiPemilik(100);
        $this->post('/transaksi', $this->dataTransaksi(['jumlah_tabung' => 5]));
        $this->post('/transaksi', $this->dataTransaksi(['jumlah_tabung' => 3, 'nama_pembeli' => 'Bu Wati']));
        $batal = Penjualan::create(['tanggal' => today(), 'nama_pembeli' => 'X', 'jumlah_tabung' => 9, 'harga_satuan' => 18000, 'total_harga' => 162000, 'status' => 'dibatalkan']);

        $rekap = app(\App\Services\RekapService::class);
        $total = $rekap->total(today(), today());
        $this->assertSame(8, $total['tabung']);
        $this->assertSame(2, $total['transaksi']);
        $this->assertSame(144000, $total['omzet']);

        $this->assertSame(8, $rekap->harian(today()->subDays(2), today())->first()['tabung']);
        $this->assertSame(8, $rekap->mingguan(today()->subDays(13), today())->sum('tabung'));
        $this->get('/riwayat')->assertOk()->assertSee('Ringkasan tanggal pilihan')->assertSee('Per minggu');
    }

    public function test_ringkasan_rentang_tujuh_hari_yang_memuat_hari_ini_menghitung_semua_tanggal(): void
    {
        $this->masukSebagaiPemilik();
        Penjualan::create([
            'tanggal' => today()->subDays(6),
            'nama_pembeli' => 'Bu Kemarin',
            'jumlah_tabung' => 2,
            'harga_satuan' => 18000,
            'total_harga' => 36000,
        ]);
        Penjualan::create([
            'tanggal' => today(),
            'nama_pembeli' => 'Bu Hari Ini',
            'jumlah_tabung' => 3,
            'harga_satuan' => 18000,
            'total_harga' => 54000,
        ]);

        $this->get('/riwayat?dari='.today()->subDays(6)->toDateString().'&sampai='.today()->toDateString())
            ->assertOk()
            ->assertSee('Ringkasan tanggal pilihan')
            ->assertSee('tabular-nums">5</dd>', false);
    }

    public function test_rincian_transaksi_menampilkan_pengaruh_ke_stok(): void
    {
        $this->masukSebagaiPemilik();
        $this->post('/transaksi', $this->dataTransaksi(['jumlah_tabung' => 2]));
        $p = Penjualan::firstOrFail();

        $this->get("/riwayat/{$p->id}")->assertOk()->assertSee($p->kode)->assertSee('Perubahan jumlah stok')->assertSee('Perbaiki');
    }
}
