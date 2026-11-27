<?php

namespace Tests\Concerns;

use App\Models\Jatah;
use App\Models\User;
use App\Services\JatahService;
use App\Services\StokService;

trait SiapkanPangkalan
{
    protected User $pemilik;

    protected function masukSebagaiPemilik(int $stokAwal = 50): User
    {
        $this->pemilik = User::factory()->create(['name' => 'Abdul Rahim', 'role' => 'pemilik']);
        $this->actingAs($this->pemilik);

        if ($stokAwal > 0) {
            app(StokService::class)->stokAwal($stokAwal, $this->pemilik->id);
        }

        return $this->pemilik;
    }

    protected function buatJatah(array $override = []): Jatah
    {
        return app(JatahService::class)->buat(array_merge([
            'nama_pemesan' => 'Bu Rohana',
            'telepon_pemesan' => '0813-4410-7721',
            'nama_pengambil' => 'Dimas Pratama',
            'telepon_pengambil' => '0857-7102-3345',
            'jumlah_jatah' => 6,
            'tanggal' => today()->toDateString(),
            'catatan' => null,
        ], $override));
    }

    protected function dataTransaksi(array $override = []): array
    {
        return array_merge([
            'tanggal' => today()->toDateString(),
            'nama_pembeli' => 'Pak Hendra Wijaya',
            'jumlah_tabung' => 2,
            'harga_satuan' => 18000,
            'keterangan' => null,
        ], $override);
    }
}
