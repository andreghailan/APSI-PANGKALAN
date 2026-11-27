@extends('layouts.app')
@section('judul', 'Stok & Jadwal')
@section('isi')
    @php
        $warna = ['aman' => 'bg-gas-600', 'menipis' => 'bg-amber-500', 'habis' => 'bg-red-600'][$statusStok];
        $label = ['aman' => 'Stok aman', 'menipis' => 'Stok menipis', 'habis' => 'Stok habis'][$statusStok];
        $galatTerima = $errors->getBag('terima');
        $galatSesuai = $errors->getBag('sesuai');
        $tabAwal = $galatSesuai->any() ? 'sesuai' : 'terima';
    @endphp

    <h1 class="mb-5 text-2xl font-extrabold">Stok & Jadwal Gas</h1>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
        {{-- Stok & formulir (FR-12, FR-13) --}}
        <section class="space-y-4 lg:col-span-2" aria-label="Stok">
            <div class="rounded-2xl p-6 text-white shadow-sm {{ $warna }}">
                <div class="flex items-center justify-between"><p class="text-sm font-semibold opacity-90">Stok tabung isi saat ini</p><span class="rounded-full bg-white/25 px-2.5 py-0.5 text-xs font-bold">{{ $label }}</span></div>
                <p class="mt-2 text-7xl font-extrabold leading-none tabular-nums">{{ $stok }}</p>
                <p class="mt-2 text-sm opacity-90">tabung · batas menipis {{ config('pangkalan.stok_minimum') }}</p>
            </div>
            <p class="px-1 text-xs text-tanah-700">Ini stok operasional tabung isi di pangkalan, bukan data resmi MAP Pertamina. Tabung kosong belum dicatat.</p>

            <div class="kartu p-5" x-data="{ tab: '{{ $tabAwal }}' }">
                <div class="mb-4 grid grid-cols-2 gap-1 rounded-xl bg-tanah-100 p-1" role="tablist">
                    <button type="button" role="tab" @click="tab = 'terima'" :aria-selected="tab === 'terima'" :class="tab === 'terima' ? 'bg-white shadow-sm' : 'text-tanah-700'" class="rounded-lg px-3 py-2 text-sm font-bold">Terima Gas</button>
                    <button type="button" role="tab" @click="tab = 'sesuai'" :aria-selected="tab === 'sesuai'" :class="tab === 'sesuai' ? 'bg-white shadow-sm' : 'text-tanah-700'" class="rounded-lg px-3 py-2 text-sm font-bold">Sesuaikan Stok</button>
                </div>

                <form x-show="tab === 'terima'" method="POST" action="{{ route('stok.terima') }}" class="space-y-4" novalidate>
                    @csrf
                    <p class="text-sm text-tanah-700">Catat tabung isi yang datang dari agen. Stok bertambah otomatis.</p>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="jumlah" class="label">Jumlah (tabung)</label>
                            <input id="jumlah" name="jumlah" type="number" inputmode="numeric" min="1" value="{{ old('jumlah') }}" required class="input tabular-nums {{ $galatTerima->has('jumlah') ? 'input-salah' : '' }}">
                            @if ($galatTerima->has('jumlah'))<p class="galat">{{ $galatTerima->first('jumlah') }}</p>@endif
                        </div>
                        <div>
                            <label for="tanggal_terima" class="label">Tanggal</label>
                            <input id="tanggal_terima" name="tanggal" type="date" value="{{ old('tanggal', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required class="input {{ $galatTerima->has('tanggal') ? 'input-salah' : '' }}">
                            @if ($galatTerima->has('tanggal'))<p class="galat">{{ $galatTerima->first('tanggal') }}</p>@endif
                        </div>
                    </div>
                    <div>
                        <label for="ket_terima" class="label">Keterangan <span class="font-normal text-tanah-700">(opsional)</span></label>
                        <input id="ket_terima" name="keterangan" maxlength="255" value="{{ old('keterangan') }}" class="input" placeholder="mis. kiriman Agen Berkah Jaya">
                    </div>
                    <button class="tombol-utama w-full">Catat Penerimaan</button>
                </form>

                <form x-show="tab === 'sesuai'" x-cloak method="POST" action="{{ route('stok.sesuaikan') }}" class="space-y-4" novalidate
                      x-data="{ fisik: {{ (int) old('stok_fisik', $stok) }}, tercatat: {{ $stok }}, get selisih() { return (parseInt(this.fisik) || 0) - this.tercatat; } }">
                    @csrf
                    <p class="text-sm text-tanah-700">Hitung tabung isi di gudang, lalu isi hasilnya. Selisih dengan catatan sistem disimpan beserta alasannya.</p>
                    <div>
                        <label for="stok_fisik" class="label">Hasil hitung fisik (tabung)</label>
                        <input id="stok_fisik" name="stok_fisik" type="number" inputmode="numeric" min="0" x-model="fisik" required class="input tabular-nums {{ $galatSesuai->has('stok_fisik') ? 'input-salah' : '' }}">
                        @if ($galatSesuai->has('stok_fisik'))<p class="galat">{{ $galatSesuai->first('stok_fisik') }}</p>@endif
                        <p class="bantuan">Tercatat <strong>{{ $stok }}</strong> · selisih <strong x-text="(selisih > 0 ? '+' : '') + selisih" :class="selisih === 0 ? '' : (selisih < 0 ? 'text-red-700' : 'text-gas-700')"></strong></p>
                    </div>
                    <div>
                        <label for="alasan_sesuai" class="label">Alasan penyesuaian</label>
                        <input id="alasan_sesuai" name="alasan" maxlength="200" value="{{ old('alasan') }}" required class="input {{ $galatSesuai->has('alasan') ? 'input-salah' : '' }}" placeholder="mis. selisih dilaporkan ke agen, tabung bocor">
                        @if ($galatSesuai->has('alasan'))<p class="galat">{{ $galatSesuai->first('alasan') }}</p>@endif
                    </div>
                    <button class="tombol-sekunder w-full" :disabled="selisih === 0">Simpan Penyesuaian</button>
                </form>
            </div>
        </section>

        {{-- Jadwal gas (FR-08, FR-10) --}}
        <section id="jadwal" class="space-y-4 lg:col-span-3" aria-labelledby="h-jadwal">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="h-jadwal" class="text-lg font-bold">Jadwal gas dari agen</h2>
                <x-salin :teks="$teksJadwal" label="Salin Info Jadwal" />
            </div>
            <p class="-mt-2 text-sm text-tanah-700">Catat jadwal yang sudah diketahui dari agen. Sistem tidak menentukan jadwal; info bisa berubah.</p>

            <div class="kartu divide-y divide-tanah-100">
                @forelse ($jadwalMendatang as $j)
                    <div class="flex items-start gap-3 p-4">
                        <x-ikon nama="truk" class="mt-1 h-6 w-6 shrink-0 text-gas-600" />
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2"><p class="font-bold">{{ tgl($j->tanggal_estimasi, 'l, d M Y') }}@if ($j->jam), {{ str_replace(':', '.', $j->jam) }} WIB @endif</p><x-status-jadwal :status="$j->status" /></div>
                            <p class="text-sm text-tanah-700">@if ($j->perkiraan_jumlah)Perkiraan {{ $j->perkiraan_jumlah }} tabung @endif @if ($j->sumber_info)· {{ $j->sumber_info }}@endif</p>
                            @if ($j->catatan)<p class="text-sm">{{ $j->catatan }}</p>@endif
                        </div>
                        <div class="flex shrink-0 gap-1">
                            <a href="{{ route('jadwal.edit', $j) }}" class="rounded-lg p-2 text-tanah-700 hover:bg-tanah-100" aria-label="Ubah jadwal"><x-ikon nama="ubah" class="h-5 w-5" /></a>
                            <form method="POST" action="{{ route('jadwal.destroy', $j) }}" onsubmit="return confirm('Hapus jadwal ini?')">@csrf @method('DELETE')
                                <button class="rounded-lg p-2 text-red-700 hover:bg-red-50" aria-label="Hapus jadwal"><x-ikon nama="sampah" class="h-5 w-5" /></button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="p-8 text-center text-sm text-tanah-700">Belum ada jadwal mendatang. Catat begitu agen memberi kabar.</p>
                @endforelse
            </div>

            <details class="kartu" {{ $errors->getBag('jadwal')->any() || ! $jadwalMendatang->count() ? 'open' : '' }}>
                <summary class="flex cursor-pointer list-none items-center gap-2 p-4 font-bold"><x-ikon nama="tambah" class="h-5 w-5 text-gas-600" /> Catat jadwal baru</summary>
                <div class="border-t border-tanah-100 p-5">@include('stok._jadwal-form', ['jadwal' => null])</div>
            </details>

            @if ($jadwalLalu->isNotEmpty())
                <details class="kartu">
                    <summary class="cursor-pointer p-4 text-sm font-bold text-tanah-700">Jadwal yang sudah lewat ({{ $jadwalLalu->count() }})</summary>
                    <div class="divide-y divide-tanah-100 border-t border-tanah-100">
                        @foreach ($jadwalLalu as $j)
                            <div class="flex items-center justify-between gap-3 p-4 text-sm">
                                <div><p class="font-semibold">{{ tgl($j->tanggal_estimasi, 'D, d M Y') }}@if ($j->jam), {{ str_replace(':', '.', $j->jam) }}@endif</p><p class="text-tanah-700">@if ($j->perkiraan_jumlah){{ $j->perkiraan_jumlah }} tabung @endif @if ($j->catatan)· {{ $j->catatan }}@endif</p></div>
                                <div class="flex items-center gap-2"><x-status-jadwal :status="$j->status" /><a href="{{ route('jadwal.edit', $j) }}" class="rounded-lg p-1.5 text-tanah-700 hover:bg-tanah-100" aria-label="Ubah"><x-ikon nama="ubah" class="h-4 w-4" /></a></div>
                            </div>
                        @endforeach
                    </div>
                </details>
            @endif
        </section>
    </div>

    {{-- Buku mutasi stok --}}
    <section class="mt-8" aria-labelledby="h-mutasi">
        <h2 id="h-mutasi" class="mb-3 text-lg font-bold">Riwayat perubahan stok</h2>
        <div class="kartu overflow-hidden">
            <div class="overflow-x-auto">
                <table class="tabel w-full min-w-[560px]">
                    <thead><tr><th>Tanggal</th><th>Jenis</th><th>Keterangan</th><th class="text-right">Jumlah</th><th class="text-right">Stok</th></tr></thead>
                    <tbody>
                        @forelse ($mutasi as $m)
                            <tr>
                                <td class="whitespace-nowrap">{{ tgl($m->tanggal, 'd M Y') }}</td>
                                <td class="whitespace-nowrap font-medium">{{ $m->jenis_label }}</td>
                                <td class="text-tanah-700">@if ($m->penjualan_id)<a href="{{ route('riwayat.show', $m->penjualan_id) }}" class="hover:underline">{{ $m->keterangan }}</a>@else{{ $m->keterangan }}@endif</td>
                                <td class="text-right font-bold tabular-nums {{ $m->jumlah < 0 ? 'text-red-700' : 'text-gas-700' }}">{{ $m->jumlah > 0 ? '+' : '' }}{{ $m->jumlah }}</td>
                                <td class="text-right tabular-nums">{{ $m->stok_sesudah }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-8 text-center text-tanah-700">Belum ada perubahan stok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        {{ $mutasi->fragment('mutasi')->links() }}
    </section>
@endsection
