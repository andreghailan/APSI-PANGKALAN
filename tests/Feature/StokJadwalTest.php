<?php

namespace Tests\Feature;

use App\Models\JadwalGas;
use App\Models\StokMutasi;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanPangkalan;
use Tests\TestCase;

/** UC-04, FR-08, FR-10, FR-12, FR-13. */
class StokJadwalTest extends TestCase
{
    use RefreshDatabase, SiapkanPangkalan;

    public function test_halaman_stok_dan_jadwal_tampil(): void
    {
        $this->masukSebagaiPemilik(30);

        $this->get('/stok')->assertOk()->assertSee('Stok & Jadwal Gas', false)->assertSee('Terima gas')
            ->assertSee('Betulkan jumlah stok')->assertSee('Salin jadwal');
    }

    public function test_penerimaan_gas_menambah_stok_dan_tercatat(): void
    {
        $this->masukSebagaiPemilik(10);

        $this->post('/stok/penerimaan', ['jumlah' => 112, 'tanggal' => today()->toDateString(), 'keterangan' => 'Kiriman Agen Berkah Jaya'])
            ->assertRedirect('/stok')->assertSessionHas('sukses');

        $this->assertSame(122, app(StokService::class)->tersedia());
        $this->assertDatabaseHas('stok_mutasi', ['jenis' => StokMutasi::PENERIMAAN, 'jumlah' => 112, 'stok_sesudah' => 122]);
        $this->get('/stok')->assertSee('Kiriman Agen Berkah Jaya');
    }

    public function test_penerimaan_gas_divalidasi(): void
    {
        $this->masukSebagaiPemilik(10);

        $this->post('/stok/penerimaan', ['jumlah' => 0, 'tanggal' => today()->toDateString()])->assertSessionHasErrorsIn('terima', 'jumlah');
        $this->post('/stok/penerimaan', ['jumlah' => 5, 'tanggal' => today()->addDays(2)->toDateString()])->assertSessionHasErrorsIn('terima', 'tanggal');
        $this->assertSame(10, app(StokService::class)->tersedia());
    }

    public function test_penyesuaian_stok_wajib_beralasan_dan_tercatat_selisihnya(): void
    {
        $this->masukSebagaiPemilik(40);

        $this->post('/stok/penyesuaian', ['stok_fisik' => 38, 'alasan' => ''])->assertSessionHasErrorsIn('sesuai', 'alasan');
        $this->assertSame(40, app(StokService::class)->tersedia());

        $this->post('/stok/penyesuaian', ['stok_fisik' => 38, 'alasan' => '2 tabung bocor di katup'])->assertRedirect('/stok');
        $this->assertSame(38, app(StokService::class)->tersedia());
        $m = StokMutasi::where('jenis', StokMutasi::PENYESUAIAN)->firstOrFail();
        $this->assertSame(-2, $m->jumlah);
        $this->assertStringContainsString('2 tabung bocor', $m->keterangan);
    }

    public function test_penyesuaian_sama_dengan_stok_tercatat_ditolak(): void
    {
        $this->masukSebagaiPemilik(40);

        $this->post('/stok/penyesuaian', ['stok_fisik' => 40, 'alasan' => 'cek rutin'])->assertSessionHasErrorsIn('sesuai', 'stok_fisik');
        $this->get('/stok')->assertSee('Hasil hitung sama dengan catatan, yaitu 40 tabung. Tidak perlu dibetulkan.');
        $this->assertSame(0, StokMutasi::where('jenis', StokMutasi::PENYESUAIAN)->count());
    }

    public function test_stok_tidak_pernah_negatif(): void
    {
        $this->masukSebagaiPemilik(3);

        $this->expectException(\App\Exceptions\AturanBisnisException::class);
        app(StokService::class)->catat(StokMutasi::PENJUALAN, -4);
    }

    public function test_tambah_ubah_dan_hapus_jadwal_gas(): void
    {
        $this->masukSebagaiPemilik();
        $besok = today()->addDay()->toDateString();

        $this->post('/jadwal', ['tanggal_estimasi' => $besok, 'jam_estimasi' => '09:30', 'perkiraan_jumlah' => 112, 'status' => 'terjadwal', 'sumber_info' => 'List agen via WhatsApp', 'catatan' => ''])
            ->assertRedirect(route('stok.index').'#jadwal');

        $j = JadwalGas::firstOrFail();
        $this->assertSame('09:30', $j->jam);
        $this->get('/stok')->assertSee('09.30 WIB')->assertSee('List agen via WhatsApp');

        $this->get("/jadwal/{$j->id}/ubah")->assertOk()->assertSee('Ubah jadwal kedatangan gas');
        $this->put("/jadwal/{$j->id}", ['tanggal_estimasi' => $besok, 'jam_estimasi' => '', 'perkiraan_jumlah' => 100, 'status' => 'tertunda', 'catatan' => 'Mobil agen belum berangkat']);
        $this->assertSame('tertunda', $j->fresh()->status);
        $this->assertNull($j->fresh()->jam_estimasi);

        $this->delete("/jadwal/{$j->id}");
        $this->assertSame(0, JadwalGas::count());
    }

    public function test_jadwal_divalidasi(): void
    {
        $this->masukSebagaiPemilik();

        $this->post('/jadwal', ['tanggal_estimasi' => '', 'status' => 'ngawur'])->assertSessionHasErrorsIn('jadwal', ['tanggal_estimasi', 'status']);
    }

    public function test_hanya_jadwal_mendatang_masuk_ringkasan_dan_beranda(): void
    {
        $this->masukSebagaiPemilik();
        JadwalGas::create(['tanggal_estimasi' => today()->subDays(3)->toDateString(), 'status' => 'tiba', 'perkiraan_jumlah' => 111]);
        JadwalGas::create(['tanggal_estimasi' => today()->addDays(2)->toDateString(), 'jam_estimasi' => '10:00', 'status' => 'terjadwal', 'perkiraan_jumlah' => 120]);
        JadwalGas::create(['tanggal_estimasi' => today()->addDays(3)->toDateString(), 'status' => 'dibatalkan', 'perkiraan_jumlah' => 99]);

        $teks = app(\App\Services\RingkasanService::class)->untukJadwal();
        $this->assertStringContainsString('120 tabung', $teks);
        $this->assertStringNotContainsString('111 tabung', $teks);
        $this->assertStringNotContainsString('99 tabung', $teks);

        $this->get('/beranda')->assertSee('120 tabung')->assertDontSee('perkiraan 99', false);
    }
}
