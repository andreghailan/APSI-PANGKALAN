<?php

namespace App\Http\Controllers;

use App\Http\Requests\JatahRequest;
use App\Http\Requests\PembatalanRequest;
use App\Models\Jatah;
use App\Services\JatahService;
use App\Services\RingkasanService;
use Illuminate\Http\Request;

/** UC-03 Kelola Jatah Pelanggan. */
class JatahController extends Controller
{
    public function __construct(private JatahService $jatah, private RingkasanService $ringkasan)
    {
    }

    public function index(Request $request)
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:berjalan,semua,belum_diambil,sebagian_diambil,sudah_diambil,dibatalkan'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $status = $data['status'] ?? 'berjalan';

        $daftar = Jatah::query()
            ->cari($data['q'] ?? null)
            ->when(! empty($data['tanggal']), fn ($q) => $q->whereDate('tanggal', $data['tanggal']))
            ->when($status === 'berjalan', fn ($q) => $q->berjalan())
            ->when(! in_array($status, ['berjalan', 'semua'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $jadwal = $this->ringkasan->jadwalMendatang();

        return view('jatah.index', [
            'daftar' => $daftar,
            'filter' => ['q' => $data['q'] ?? null, 'status' => $status, 'tanggal' => $data['tanggal'] ?? null],
            'teks' => $daftar->getCollection()->mapWithKeys(fn (Jatah $j) => [$j->id => $this->ringkasan->untukJatah($j, $jadwal)]),
            'jumlahBerjalan' => Jatah::berjalan()->count(),
            'sisaBerjalan' => (int) Jatah::berjalan()->sum('sisa_jatah'),
        ]);
    }

    public function create()
    {
        return view('jatah.create');
    }

    public function store(JatahRequest $request)
    {
        $jatah = $this->jatah->buat($request->validated());

        return redirect()->route('jatah.show', $jatah)->with('sukses', 'Jatah '.$jatah->kode.' atas nama '.$jatah->nama_pemesan.' tersimpan.');
    }

    public function show(Jatah $jatah)
    {
        $jatah->load(['penjualan' => fn ($q) => $q->orderByDesc('tanggal')->orderByDesc('id')]);

        return view('jatah.show', [
            'jatah' => $jatah,
            'teks' => $this->ringkasan->untukJatah($jatah),
        ]);
    }

    public function edit(Jatah $jatah)
    {
        return view('jatah.edit', compact('jatah'));
    }

    public function update(JatahRequest $request, Jatah $jatah)
    {
        $this->jatah->perbarui($jatah, $request->validated());

        return redirect()->route('jatah.show', $jatah)->with('sukses', 'Jatah berhasil diperbarui. Sisa jatah dan status dihitung ulang.');
    }

    public function batalkan(PembatalanRequest $request, Jatah $jatah)
    {
        $this->jatah->batalkan($jatah, $request->validated('alasan'));

        return redirect()->route('jatah.show', $jatah)->with('sukses', 'Jatah dibatalkan.');
    }

    public function aktifkan(Jatah $jatah)
    {
        $this->jatah->aktifkan($jatah);

        return redirect()->route('jatah.show', $jatah)->with('sukses', 'Jatah diaktifkan kembali.');
    }
}
