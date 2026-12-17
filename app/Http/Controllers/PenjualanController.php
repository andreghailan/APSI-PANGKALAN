<?php

namespace App\Http\Controllers;

use App\Http\Requests\PembatalanRequest;
use App\Http\Requests\PenjualanRequest;
use App\Models\Jatah;
use App\Models\Penjualan;
use App\Services\PenjualanService;
use App\Services\RekapService;
use App\Services\StokService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PenjualanController extends Controller
{
    public function __construct(private PenjualanService $penjualan, private StokService $stok)
    {
    }

    /** UC-01: formulir Catat Transaksi. */
    public function create(Request $request)
    {
        $jatah = Jatah::berjalan()->orderBy('nama_pemesan')->get()->map(fn (Jatah $j) => [
            'id' => $j->id,
            'kode' => $j->kode,
            'pemesan' => $j->nama_pemesan,
            'pengambil' => $j->nama_pengambil,
            'telepon_pengambil' => $j->telepon_pengambil,
            'jumlah' => $j->jumlah_jatah,
            'sisa' => $j->sisa_jatah,
            'status' => $j->status_label,
            'beda' => $j->beda_orang,
            'catatan' => $j->catatan,
        ])->values();

        return view('penjualan.create', [
            'jatah' => $jatah,
            'stok' => $this->stok->tersedia(),
            'hargaDefault' => config('pangkalan.harga_default'),
            'jatahDipilih' => $request->integer('jatah') ?: null,
            'autoPilihJatah' => $request->filled('jatah') && ! $request->session()->has('_old_input'),
            'terakhirHariIni' => Penjualan::with('jatah')->whereDate('tanggal', today())->latest('id')->limit(5)->get(),
        ]);
    }

    public function store(PenjualanRequest $request)
    {
        $penjualan = $this->penjualan->simpan($request->validated(), $request->user()->id);
        $penjualan->load('jatah');

        $pesan = $penjualan->kode.' tersimpan: '.$penjualan->nama_pembeli.', '.$penjualan->jumlah_tabung.' tabung ('.rupiah($penjualan->total_harga).'). Stok sekarang '.$this->stok->tersedia().' tabung.';
        if ($penjualan->jatah) {
            $pesan .= ' Sisa jatah '.$penjualan->jatah->nama_pemesan.': '.$penjualan->jatah->sisa_jatah.' tabung ('.mb_strtolower($penjualan->jatah->status_label).').';
        }

        return redirect()->route('transaksi.create')->with('sukses', $pesan);
    }

    /** UC-02: Riwayat Penjualan, pencarian, filter, dan rekap. */
    public function index(Request $request, RekapService $rekap)
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'status' => ['nullable', 'in:semua,aktif,dibatalkan'],
        ]);

        $kata = $data['q'] ?? null;
        $status = $data['status'] ?? 'semua';
        $dari = $data['dari'] ?? null;
        $sampai = $data['sampai'] ?? null;

        $daftar = Penjualan::query()
            ->with('jatah')
            ->cari($kata)
            ->antara($dari, $sampai)
            ->when($status === 'aktif', fn ($q) => $q->where('status', Penjualan::AKTIF))
            ->when($status === 'dibatalkan', fn ($q) => $q->where('status', Penjualan::BATAL))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        // Rekap mengikuti rentang tanggal; bila kosong, 4 minggu terakhir.
        $rekapDari = $dari ? Carbon::parse($dari) : today()->subDays(27);
        $rekapSampai = $sampai ? Carbon::parse($sampai) : today();

        return view('penjualan.index', [
            'daftar' => $daftar,
            'filter' => ['q' => $kata, 'dari' => $dari, 'sampai' => $sampai, 'status' => $status],
            'adaFilter' => $kata || $dari || $sampai || $status !== 'semua',
            'rekapDari' => $rekapDari,
            'rekapSampai' => $rekapSampai,
            'total' => $rekap->total($rekapDari, $rekapSampai, $kata),
            'harian' => $rekap->harian($rekapDari, $rekapSampai, $kata)->take(31),
            'mingguan' => $rekap->mingguan($rekapDari, $rekapSampai, $kata),
        ]);
    }

    public function show(Penjualan $penjualan)
    {
        $penjualan->load(['jatah', 'mutasiStok']);

        return view('penjualan.show', compact('penjualan'));
    }

    /** FR-06: formulir koreksi. */
    public function edit(Penjualan $penjualan)
    {
        if ($penjualan->dibatalkan) {
            return redirect()->route('riwayat.show', $penjualan)->withErrors(['aturan' => 'Transaksi yang sudah dibatalkan tidak bisa dikoreksi.']);
        }

        $jatah = Jatah::query()
            ->where(fn ($q) => $q->berjalan()->orWhere('id', $penjualan->jatah_id))
            ->orderBy('nama_pemesan')->get()
            ->map(fn (Jatah $j) => [
                'id' => $j->id,
                'kode' => $j->kode,
                'pemesan' => $j->nama_pemesan,
                'pengambil' => $j->nama_pengambil,
                'telepon_pengambil' => $j->telepon_pengambil,
                'jumlah' => $j->jumlah_jatah,
                // sisa yang tersedia untuk transaksi ini = sisa + jumlah transaksi ini (jika jatah yang sama)
                'sisa' => $j->sisa_jatah + ($j->id === $penjualan->jatah_id ? $penjualan->jumlah_tabung : 0),
                'status' => $j->status_label,
                'beda' => $j->beda_orang,
                'catatan' => $j->catatan,
            ])->values();

        return view('penjualan.edit', [
            'penjualan' => $penjualan,
            'jatah' => $jatah,
            'stok' => $this->stok->tersedia() + $penjualan->jumlah_tabung,
        ]);
    }

    public function update(PenjualanRequest $request, Penjualan $penjualan)
    {
        $this->penjualan->perbarui($penjualan, $request->validated(), $request->user()->id);

        return redirect()->route('riwayat.show', $penjualan)->with('sukses', 'Transaksi berhasil dikoreksi. Stok dan sisa jatah sudah disesuaikan.');
    }

    public function batalkan(PembatalanRequest $request, Penjualan $penjualan)
    {
        $this->penjualan->batalkan($penjualan, $request->validated('alasan'), $request->user()->id);

        return redirect()->route('riwayat.show', $penjualan)->with('sukses', 'Transaksi dibatalkan. Tabung dikembalikan ke stok dan sisa jatah disesuaikan.');
    }
}
