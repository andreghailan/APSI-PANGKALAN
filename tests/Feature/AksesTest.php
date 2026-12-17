<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\SiapkanPangkalan;
use Tests\TestCase;

/** FR-11, NFR-02: seluruh data di belakang login; hanya satu aktor (pemilik). */
class AksesTest extends TestCase
{
    use RefreshDatabase, SiapkanPangkalan;

    public function test_tamu_diarahkan_ke_halaman_masuk_untuk_semua_halaman_data(): void
    {
        foreach (['/beranda', '/transaksi/baru', '/riwayat', '/jatah', '/jatah/baru', '/stok', '/akun'] as $url) {
            $this->get($url)->assertRedirect('/masuk');
        }
        $this->post('/transaksi', [])->assertRedirect('/masuk');
        $this->post('/stok/penerimaan', [])->assertRedirect('/masuk');
    }

    public function test_halaman_masuk_dapat_dibuka_dan_berbahasa_indonesia(): void
    {
        $this->get('/masuk')->assertOk()
            ->assertSee('Selamat datang')
            ->assertSee('Pangkalan Abdul Rahim')
            ->assertSee('<script defer src="' . asset('js/alpine.min.js') . '"></script>', false)
            ->assertSee('name="password" type="password"', false)
            ->assertSee(':type="lihat ? \'text\' : \'password\'"', false)
            ->assertSee('href="' . route('publik') . '"', false)
            ->assertSee('Kembali ke Beranda');
    }

    public function test_pemilik_dapat_masuk_dan_keluar(): void
    {
        $user = User::factory()->create(['email' => 'abdulrahim@pangkalan.test', 'password' => Hash::make('rahasia123'), 'role' => 'pemilik']);

        $this->post('/masuk', ['email' => $user->email, 'password' => 'rahasia123'])->assertRedirect('/beranda');
        $this->assertAuthenticatedAs($user);

        $this->post('/keluar')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_masuk_gagal_dengan_sandi_salah_menampilkan_pesan_indonesia(): void
    {
        $user = User::factory()->create(['password' => Hash::make('rahasia123'), 'role' => 'pemilik']);

        $this->from('/masuk')->post('/masuk', ['email' => $user->email, 'password' => 'salah'])
            ->assertRedirect('/masuk')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_akun_tanpa_role_pemilik_tidak_bisa_masuk_maupun_membuka_halaman(): void
    {
        $lain = User::factory()->create(['password' => Hash::make('rahasia123'), 'role' => 'pelanggan']);

        $this->post('/masuk', ['email' => $lain->email, 'password' => 'rahasia123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($lain)->get('/beranda')->assertForbidden();
    }

    public function test_tidak_ada_halaman_registrasi_atau_halaman_pelanggan(): void
    {
        foreach (['/daftar', '/register', '/pelanggan', '/pesan'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_beranda_menampilkan_stok_dan_ringkasan(): void
    {
        $this->masukSebagaiPemilik(37);

        $this->get('/beranda')->assertOk()
            ->assertSee('Stok tabung isi')->assertSee('37')
            ->assertSee('Penjualan hari ini')->assertSee('Catat Penjualan')
            ->assertSee('Cek jatah')->assertSee('Jadwal gas terdekat');
    }

    public function test_ganti_kata_sandi(): void
    {
        $user = $this->masukSebagaiPemilik();
        $user->update(['password' => 'sandi-lama-123']);

        $this->put('/akun', ['password_lama' => 'salah', 'password' => 'sandi-baru-456', 'password_confirmation' => 'sandi-baru-456'])
            ->assertSessionHasErrors('password_lama');

        $this->put('/akun', ['password_lama' => 'sandi-lama-123', 'password' => 'sandi-baru-456', 'password_confirmation' => 'sandi-baru-456'])
            ->assertRedirect('/akun');
        $this->assertTrue(Hash::check('sandi-baru-456', $user->fresh()->password));
    }
}
