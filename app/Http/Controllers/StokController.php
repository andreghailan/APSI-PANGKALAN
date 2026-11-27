<?php

namespace App\Http\Controllers;

use App\Exceptions\AturanBisnisException;
use App\Http\Requests\PenerimaanRequest;
use App\Http\Requests\PenyesuaianRequest;
use App\Models\JadwalGas;
use App\Models\StokMutasi;
use App\Services\RingkasanService;
use App\Services\StokService;

/** UC-04 Kelola Stok dan Jadwal (bagian stok). */
class StokController extends Controller
{
    public function __construct(private StokService $stok, private RingkasanService $ringkasan)
    {
    }

    public function index()
    {
        $tersedia = $this->stok->tersedia();
        $jadwalMendatang = JadwalGas::query()->mendatang()->get();

        return view('stok.index', [
            'stok' => $tersedia,
            'statusStok' => match (true) {
                $tersedia <= 0 => 'habis',
                $tersedia <= config('pangkalan.stok_minimum') => 'menipis',
                default => 'aman',
            },
            'mutasi' => StokMutasi::query()->orderByDesc('id')->paginate(12, ['*'], 'mutasi')->withQueryString(),
            'jadwalMendatang' => $jadwalMendatang,
            'teksJadwal' => $this->ringkasan->untukJadwal($jadwalMendatang->take(5)),
            'jadwalLalu' => JadwalGas::query()
                ->where(fn ($q) => $q->whereDate('tanggal_estimasi', '<', today())->orWhereIn('status', [JadwalGas::TIBA, JadwalGas::BATAL]))
                ->orderByDesc('tanggal_estimasi')->limit(8)->get(),
        ]);
    }

    public function terima(PenerimaanRequest $request)
    {
        try {
            $this->stok->terima((int) $request->input('jumlah'), $request->input('tanggal'), $request->input('keterangan'), $request->user()->id);
        } catch (AturanBisnisException $e) {
            return back()->withInput()->withErrors([$e->field => $e->getMessage()], 'terima');
        }

        return redirect()->route('stok.index')->with('sukses', 'Penerimaan '.$request->integer('jumlah').' tabung dicatat. Stok sekarang '.$this->stok->tersedia().' tabung.');
    }

    public function sesuaikan(PenyesuaianRequest $request)
    {
        try {
            $mutasi = $this->stok->sesuaikan((int) $request->input('stok_fisik'), $request->input('alasan'), $request->user()->id);
        } catch (AturanBisnisException $e) {
            return back()->withInput()->withErrors([$e->field => $e->getMessage()], 'sesuai');
        }

        $arah = $mutasi->jumlah > 0 ? 'bertambah' : 'berkurang';

        return redirect()->route('stok.index')->with('sukses', 'Stok disesuaikan menjadi '.$mutasi->stok_sesudah.' tabung ('.$arah.' '.abs($mutasi->jumlah).').');
    }
}
