<?php

namespace App\Http\Controllers;

use App\Http\Requests\JadwalRequest;
use App\Models\JadwalGas;

/** UC-04 Kelola Stok dan Jadwal (bagian jadwal gas dari agen). */
class JadwalController extends Controller
{
    public function store(JadwalRequest $request)
    {
        JadwalGas::create($this->data($request));

        return redirect()->to(route('stok.index').'#jadwal')->with('sukses', 'Jadwal gas dicatat.');
    }

    public function edit(JadwalGas $jadwal)
    {
        return view('stok.jadwal-edit', compact('jadwal'));
    }

    public function update(JadwalRequest $request, JadwalGas $jadwal)
    {
        $jadwal->update($this->data($request));

        return redirect()->to(route('stok.index').'#jadwal')->with('sukses', 'Jadwal gas diperbarui.');
    }

    public function destroy(JadwalGas $jadwal)
    {
        $jadwal->delete();

        return redirect()->to(route('stok.index').'#jadwal')->with('sukses', 'Jadwal gas dihapus.');
    }

    private function data(JadwalRequest $request): array
    {
        $data = $request->validated();
        $data['jam_estimasi'] = $data['jam_estimasi'] ?: null;

        return $data;
    }
}
