<?php

namespace Tests\Feature;

use App\Models\Jatah;
use App\Models\Penjualan;
use App\Models\StokMutasi;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Data contoh realistis harus konsisten dan seluruh halaman harus dapat dirender dari data tersebut. */
class SeederDanHalamanTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_menghasilkan_data_konsisten(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertSame('pemilik', User::first()->role);
        $this->assertGreaterThan(300, Penjualan::count());
        $this->assertGreaterThanOrEqual(10, Jatah::count());

        // Buku mutasi: stok_sesudah = akumulasi jumlah dan tidak pernah negatif.
        $saldo = 0;
        foreach (StokMutasi::orderBy('id')->get() as $m) {
            $saldo += $m->jumlah;
            $this->assertSame($saldo, $m->stok_sesudah);
            $this->assertGreaterThanOrEqual(0, $saldo);
        }

        // Sisa jatah = jumlah - transaksi aktif terkait.
        foreach (Jatah::all() as $j) {
            $diambil = (int) $j->penjualan()->where('status', 'aktif')->sum('jumlah_tabung');
            $this->assertSame($j->jumlah_jatah - $diambil, $j->sisa_jatah, "Sisa jatah {$j->kode}");
        }

        // Ada contoh pemesan berbeda dengan pengambil, pembatalan, dan status jatah yang beragam.
        $this->assertTrue(Jatah::all()->contains(fn ($j) => $j->beda_orang));
        $this->assertGreaterThan(0, Penjualan::where('status', 'dibatalkan')->count());
        $this->assertGreaterThanOrEqual(3, Jatah::distinct()->pluck('status')->count());
    }

    public function test_semua_halaman_utama_dirender_dengan_data_contoh(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::first());
        $j = Jatah::where('status', 'sebagian_diambil')->firstOrFail();
        $p = Penjualan::whereNotNull('jatah_id')->firstOrFail();
        $jadwal = \App\Models\JadwalGas::firstOrFail();

        foreach ([
            '/beranda', '/transaksi/baru', '/transaksi/baru?jatah='.$j->id, '/riwayat', '/riwayat?q=siti', '/riwayat?status=dibatalkan&dari='.today()->subDays(7)->toDateString(),
            "/riwayat/{$p->id}", "/riwayat/{$p->id}/koreksi", '/jatah', '/jatah?status=semua', '/jatah?q=rohana', '/jatah/baru', "/jatah/{$j->id}", "/jatah/{$j->id}/ubah",
            '/stok', '/stok?mutasi=2', "/jadwal/{$jadwal->id}/ubah", '/akun',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_halaman_masuk_dan_404_berbahasa_indonesia(): void
    {
        $this->get('/masuk')->assertOk();
        $this->get('/tidak-ada-halaman')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }
}
