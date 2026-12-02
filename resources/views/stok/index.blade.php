@extends('layouts.app')
@section('judul', 'Stok & Jadwal')
@section('isi')
    @php
        $warna = ['aman' => 'bg-gas-600', 'menipis' => 'bg-amber-500', 'habis' => 'bg-red-600'][$statusStok];
        $label = ['aman' => 'Stok aman', 'menipis' => 'Stok menipis', 'habis' => 'Stok habis'][$statusStok];
        $galatTerima = $errors->getBag('terima');
        $galatSesuai = $errors->getBag('sesuai');
        $galatJadwal = $errors->getBag('jadwal');
        $bagianAwal = $galatSesuai->any() ? 'sesuai' : ($galatTerima->any() ? 'terima' : 'stok');
    @endphp

    <h1 class="mb-5 text-2xl font-extrabold">Stok & Jadwal Gas</h1>

    <div x-data="{ bagian: (window.location.hash === '#jadwal' || {{ $galatJadwal->any() ? 'true' : 'false' }}) ? 'jadwal' : '{{ $bagianAwal }}' }"
         @load.window="if (window.location.hash === '#jadwal') bagian = 'jadwal'"
         @hashchange.window="if (window.location.hash === '#jadwal') bagian = 'jadwal'">
        <div class="grid grid-cols-2 gap-2" role="tablist" aria-label="Bagian stok dan jadwal">
            @foreach (['stok' => 'Stok sekarang', 'terima' => 'Terima gas', 'sesuai' => 'Sesuaikan stok', 'jadwal' => 'Jadwal gas'] as $k => $teks)
                <button type="button" @if ($k === 'jadwal') id="jadwal" @endif role="tab" @click="bagian = '{{ $k }}'" :aria-selected="bagian === '{{ $k }}'"
                        :class="bagian === '{{ $k }}' ? 'bg-gas-700 text-white' : 'bg-tanah-100 text-tanah-800'"
                        class="min-h-12 rounded-xl px-3 py-2 text-sm font-bold">{{ $teks }}</button>
            @endforeach
        </div>

        <section x-show="bagian === 'stok'" x-cloak class="mt-5" aria-label="Stok sekarang">
            <div class="rounded-2xl p-6 text-white shadow-sm {{ $warna }}">
                <div class="flex items-center justify-between gap-3"><p class="text-base font-semibold">Stok tabung isi</p><span class="rounded-full bg-white/25 px-3 py-1 text-sm font-bold">{{ $label }}</span></div>
                <p class="mt-3 text-7xl font-extrabold leading-none tabular-nums">{{ $stok }}</p>
                <p class="mt-2 text-base">tabung</p>
            </div>
            <p class="mt-2 text-sm text-tanah-700">Stok operasional tabung isi di pangkalan, bukan data resmi MAP Pertamina. Tabung kosong belum dicatat. Batas menipis {{ config('pangkalan.stok_minimum') }} tabung.</p>

            <details class="mt-5 border-y border-tanah-200">
                <summary class="flex min-h-12 cursor-pointer items-center justify-between gap-3 py-3 font-semibold">Riwayat perubahan stok</summary>
                <div class="divide-y divide-tanah-100">
                    @forelse ($mutasi as $m)
                        <div class="py-3 text-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-semibold">{{ $m->jenis_label }} · {{ tgl($m->tanggal, 'd M Y') }}</p>
                                    <p class="text-tanah-700">@if ($m->penjualan_id)<a href="{{ route('riwayat.show', $m->penjualan_id) }}" class="hover:underline">{{ $m->keterangan }}</a>@else{{ $m->keterangan }}@endif</p>
                                </div>
                                <span class="shrink-0 font-bold tabular-nums {{ $m->jumlah < 0 ? 'text-red-700' : 'text-gas-700' }}">{{ $m->jumlah > 0 ? '+' : '' }}{{ $m->jumlah }} tabung</span>
                            </div>
                            <p class="mt-1 text-xs text-tanah-700">Stok sesudah: {{ $m->stok_sesudah }} tabung</p>
                        </div>
                    @empty
                        <p class="py-4 text-sm text-tanah-700">Belum ada perubahan stok.</p>
                    @endforelse
                </div>
                {{ $mutasi->fragment('mutasi')->links() }}
            </details>
        </section>

        <section x-show="bagian === 'terima'" x-cloak class="mt-5" aria-label="Terima gas">
            <h2 class="mb-2 text-lg font-bold">Catat gas yang datang</h2>
            <p class="mb-4 text-sm text-tanah-700">Stok bertambah otomatis setelah dicatat.</p>
            <form method="POST" action="{{ route('stok.terima') }}" class="space-y-4" novalidate>
                @csrf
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
                <div>
                    <label for="ket_terima" class="label">Keterangan (opsional)</label>
                    <input id="ket_terima" name="keterangan" maxlength="255" value="{{ old('keterangan') }}" class="input" placeholder="mis. kiriman agen">
                </div>
                <button class="tombol-utama min-h-12 w-full text-base">Catat Penerimaan</button>
            </form>
        </section>

        <section x-show="bagian === 'sesuai'" x-cloak class="mt-5" aria-label="Sesuaikan stok">
            <h2 class="mb-2 text-lg font-bold">Sesuaikan stok</h2>
            <p class="mb-4 text-sm text-tanah-700">Hitung tabung isi di gudang, lalu isi hasilnya. Selisih dan alasannya akan dicatat.</p>
            <form method="POST" action="{{ route('stok.sesuaikan') }}" class="space-y-4" novalidate
                  x-data="{ fisik: {{ (int) old('stok_fisik', $stok) }}, tercatat: {{ $stok }}, get selisih() { return (parseInt(this.fisik) || 0) - this.tercatat; } }">
                @csrf
                <div>
                    <label for="stok_fisik" class="label">Hasil hitung fisik (tabung)</label>
                    <input id="stok_fisik" name="stok_fisik" type="number" inputmode="numeric" min="0" x-model="fisik" required class="input tabular-nums {{ $galatSesuai->has('stok_fisik') ? 'input-salah' : '' }}">
                    @if ($galatSesuai->has('stok_fisik'))<p class="galat">{{ $galatSesuai->first('stok_fisik') }}</p>@endif
                    <p class="bantuan">Tercatat {{ $stok }} tabung · selisih <strong x-text="(selisih > 0 ? '+' : '') + selisih" :class="selisih === 0 ? '' : (selisih < 0 ? 'text-red-700' : 'text-gas-700')"></strong></p>
                </div>
                <div>
                    <label for="alasan_sesuai" class="label">Alasan penyesuaian</label>
                    <input id="alasan_sesuai" name="alasan" maxlength="200" value="{{ old('alasan') }}" required class="input {{ $galatSesuai->has('alasan') ? 'input-salah' : '' }}" placeholder="mis. tabung bocor">
                    @if ($galatSesuai->has('alasan'))<p class="galat">{{ $galatSesuai->first('alasan') }}</p>@endif
                </div>
                <button class="tombol-utama min-h-12 w-full text-base" :disabled="selisih === 0">Simpan Penyesuaian</button>
            </form>
        </section>

        <section x-show="bagian === 'jadwal'" x-cloak class="mt-5" aria-labelledby="h-jadwal">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="h-jadwal" class="text-lg font-bold">Jadwal gas dari agen</h2>
                    <p class="mt-1 text-sm text-tanah-700">Catat jadwal yang sudah diketahui. Info bisa berubah.</p>
                </div>
                <x-salin :teks="$teksJadwal" label="Salin jadwal" kelas="tombol-sekunder min-h-12" />
            </div>

            <div class="mt-3 divide-y divide-tanah-100">
                @forelse ($jadwalMendatang as $j)
                    <div class="relative flex items-start justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <p class="font-bold">{{ tgl($j->tanggal_estimasi, 'D, d M Y') }}@if ($j->jam), {{ str_replace(':', '.', $j->jam) }} WIB @endif</p>
                            <p class="text-sm text-tanah-700">@if ($j->perkiraan_jumlah){{ $j->perkiraan_jumlah }} tabung @endif @if ($j->sumber_info)· {{ $j->sumber_info }}@endif</p>
                            @if ($j->catatan)<p class="text-sm">{{ $j->catatan }}</p>@endif
                            <x-status-jadwal :status="$j->status" />
                        </div>
                        <details class="shrink-0">
                            <summary class="min-h-12 cursor-pointer py-3 text-sm font-semibold text-gas-700">Kelola</summary>
                            <div class="absolute right-0 top-full z-10 mt-1 w-40 space-y-2 rounded-xl border border-tanah-200 bg-white p-3 shadow-lg">
                                <a href="{{ route('jadwal.edit', $j) }}" class="block py-2 font-semibold">Ubah jadwal</a>
                                <form method="POST" action="{{ route('jadwal.destroy', $j) }}" onsubmit="return confirm('Hapus jadwal ini?')">@csrf @method('DELETE')
                                    <button class="py-2 font-semibold text-red-700">Hapus jadwal</button>
                                </form>
                            </div>
                        </details>
                    </div>
                @empty
                    <p class="py-4 text-sm text-tanah-700">Belum ada jadwal mendatang. Catat setelah agen memberi kabar.</p>
                @endforelse
            </div>

            <details class="mt-4 border-y border-tanah-200" {{ $galatJadwal->any() ? 'open' : '' }}>
                <summary class="flex min-h-12 cursor-pointer items-center justify-between gap-3 py-3 font-semibold">Catat jadwal baru</summary>
                <div class="pb-5">@include('stok._jadwal-form', ['jadwal' => null])</div>
            </details>

            @if ($jadwalLalu->isNotEmpty())
                <details class="border-b border-tanah-200">
                    <summary class="flex min-h-12 cursor-pointer items-center justify-between gap-3 py-3 font-semibold">Jadwal yang sudah lewat ({{ $jadwalLalu->count() }})</summary>
                    <div class="divide-y divide-tanah-100 pb-2">
                        @foreach ($jadwalLalu as $j)
                            <div class="flex items-center justify-between gap-3 py-3 text-sm">
                                <div><p class="font-semibold">{{ tgl($j->tanggal_estimasi, 'D, d M Y') }}@if ($j->jam), {{ str_replace(':', '.', $j->jam) }}@endif</p><p class="text-tanah-700">@if ($j->perkiraan_jumlah){{ $j->perkiraan_jumlah }} tabung @endif @if ($j->catatan)· {{ $j->catatan }}@endif</p></div>
                                <div class="flex items-center gap-2"><x-status-jadwal :status="$j->status" /><a href="{{ route('jadwal.edit', $j) }}" class="min-h-12 py-3 font-semibold text-gas-700">Ubah</a></div>
                            </div>
                        @endforeach
                    </div>
                </details>
            @endif
        </section>
    </div>
@endsection
