@extends('layouts.app')
@section('judul', 'Stok & Jadwal')
@section('isi')
    @php
        $warna = ['aman' => 'bg-gas-600', 'menipis' => 'bg-amber-500', 'habis' => 'bg-red-600'][$statusStok];
        $label = ['aman' => 'Stok aman', 'menipis' => 'Stok menipis', 'habis' => 'Stok habis'][$statusStok];
        $galatTerima = $errors->getBag('terima');
        $galatSesuai = $errors->getBag('sesuai');
        $galatJadwal = $errors->getBag('jadwal');
        $pesanJumlahSesuai = $galatSesuai->first('stok_fisik');
        if (preg_match('/Hasil hitung fisik sama dengan stok tercatat \((\d+) tabung\)/', $pesanJumlahSesuai ?? '', $cocok)) {
            $pesanJumlahSesuai = 'Hasil hitung sama dengan catatan, yaitu '.$cocok[1].' tabung. Tidak perlu dibetulkan.';
        }
        $bagianAwal = $galatSesuai->any() ? 'sesuai' : ($galatTerima->any() ? 'terima' : 'stok');
    @endphp

    <div class="mb-6">
        <h1 class="judul-halaman">Stok & Jadwal Gas</h1>
        <p class="sub-halaman">Lihat stok, catat gas datang, dan jadwal dari agen.</p>
    </div>

    <div x-data="{ bagian: ['#jadwal', '#terima', '#sesuai'].includes(window.location.hash) ? window.location.hash.slice(1) : '{{ $galatJadwal->any() ? 'jadwal' : $bagianAwal }}', tambah: {{ $galatJadwal->any() ? 'true' : 'false' }},
                   bukaBagianHash() { if (['#jadwal', '#terima', '#sesuai'].includes(window.location.hash)) this.bagian = window.location.hash.slice(1); } }"
         @load.window="bukaBagianHash()"
         @hashchange.window="bukaBagianHash()">

        {{-- Stok selalu terlihat di atas, apa pun tab yang dipilih --}}
        <div class="rounded-[28px] p-6 text-white shadow-md {{ $warna }}">
            <div class="flex items-center justify-between gap-3"><p class="text-lg font-bold">Stok tabung isi</p><span class="rounded-full bg-white/25 px-4 py-1.5 text-base font-extrabold">{{ $label }}</span></div>
            <p class="mt-4 flex items-end gap-3"><span class="text-8xl font-extrabold leading-none tabular-nums">{{ $stok }}</span><span class="pb-2 text-xl font-bold">tabung</span></p>
        </div>
        <p class="mt-3 px-1 text-[15px] text-tanah-700">Stok operasional tabung isi di pangkalan, bukan data resmi MAP Pertamina. Tabung kosong belum dicatat. Batas menipis {{ config('pangkalan.stok_minimum') }} tabung.</p>

        <div class="mt-6 grid grid-cols-2 gap-3" role="tablist" aria-label="Bagian stok dan jadwal">
            @foreach (['stok' => ['Stok sekarang', 'stok'], 'terima' => ['Terima gas', 'truk'], 'sesuai' => ['Betulkan stok', 'ubah'], 'jadwal' => ['Jadwal gas', 'kalender']] as $k => [$teks, $ikon])
                <button type="button" id="{{ $k === 'stok' ? 'tab-stok' : $k }}" role="tab" @click="bagian = '{{ $k }}'" :aria-selected="bagian === '{{ $k }}'"
                        :class="bagian === '{{ $k }}' ? 'border-gas-600 bg-gas-600 text-white shadow-md' : 'border-tanah-200 bg-white text-tanah-900'"
                        class="flex min-h-[84px] flex-col items-center justify-center gap-1.5 rounded-3xl border-2 px-3 py-3 text-base font-extrabold transition">
                    <x-ikon :nama="$ikon" class="h-7 w-7" /> {{ $teks }}
                </button>
            @endforeach
        </div>

        {{-- Riwayat stok --}}
        <section x-show="bagian === 'stok'" x-cloak class="kartu mt-6" aria-label="Perubahan jumlah stok">
            <h2 class="judul-bagian">Perubahan jumlah stok</h2>
            <div class="divide-y divide-tanah-100">
                @forelse ($mutasi as $m)
                    <div class="py-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-base font-bold">{{ $m->jenis_label }} · {{ tgl($m->tanggal, 'd M Y') }}</p>
                                <p class="text-[15px] text-tanah-700">@if ($m->penjualan_id)<a href="{{ route('riwayat.show', $m->penjualan_id) }}" class="underline">{{ $m->keterangan }}</a>@else{{ $m->keterangan }}@endif</p>
                            </div>
                            <span class="shrink-0 text-lg font-extrabold tabular-nums {{ $m->jumlah < 0 ? 'text-red-700' : 'text-gas-700' }}">{{ $m->jumlah > 0 ? '+' : '' }}{{ $m->jumlah }}</span>
                        </div>
                        <p class="mt-1 text-sm text-tanah-700">Stok sesudah: {{ $m->stok_sesudah }} tabung</p>
                    </div>
                @empty
                    <p class="py-4 text-base text-tanah-700">Belum ada perubahan stok.</p>
                @endforelse
            </div>
            <div class="mt-3">{{ $mutasi->fragment('mutasi')->links() }}</div>
        </section>

        {{-- Terima gas --}}
        <section x-show="bagian === 'terima'" x-cloak class="kartu mt-6" aria-label="Terima gas">
            <h2 class="judul-bagian">Catat gas yang datang</h2>
            <p class="mb-5 -mt-1 text-base text-tanah-700">Stok bertambah otomatis setelah dicatat.</p>
            <form method="POST" action="{{ route('stok.terima') }}" class="space-y-5" novalidate>
                @csrf
                <div>
                    <label for="jumlah" class="label">Jumlah (tabung)</label>
                    <input id="jumlah" name="jumlah" type="number" inputmode="numeric" min="1" value="{{ old('jumlah') }}" required class="input text-2xl font-extrabold tabular-nums {{ $galatTerima->has('jumlah') ? 'input-salah' : '' }}">
                    @if ($galatTerima->has('jumlah'))<p class="galat">{{ $galatTerima->first('jumlah') }}</p>@endif
                </div>
                <div>
                    <label for="tanggal_terima" class="label">Tanggal</label>
                    <input id="tanggal_terima" name="tanggal" type="date" value="{{ old('tanggal', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required class="input {{ $galatTerima->has('tanggal') ? 'input-salah' : '' }}">
                    @if ($galatTerima->has('tanggal'))<p class="galat">{{ $galatTerima->first('tanggal') }}</p>@endif
                </div>
                <div>
                    <label for="ket_terima" class="label">Catatan <span class="font-normal text-tanah-700">(boleh dikosongkan)</span></label>
                    <input id="ket_terima" name="keterangan" maxlength="255" value="{{ old('keterangan') }}" class="input" placeholder="mis. kiriman agen">
                </div>
                <button class="tombol-utama min-h-[60px] w-full text-xl">Catat Penerimaan</button>
            </form>
        </section>

        {{-- Sesuaikan --}}
        <section x-show="bagian === 'sesuai'" x-cloak class="kartu mt-6" aria-label="Sesuaikan stok">
            <h2 class="judul-bagian">Betulkan jumlah stok</h2>
            <p class="mb-5 -mt-1 text-base text-tanah-700">Hitung tabung isi di gudang, lalu isi hasilnya. Selisih dan alasannya akan dicatat.</p>
            <form method="POST" action="{{ route('stok.sesuaikan') }}" class="space-y-5" novalidate
                  x-data="{ fisik: {{ (int) old('stok_fisik', $stok) }}, tercatat: {{ $stok }}, get selisih() { return (parseInt(this.fisik) || 0) - this.tercatat; } }">
                @csrf
                <div>
                    <label for="stok_fisik" class="label">Hasil hitung fisik (tabung)</label>
                    <input id="stok_fisik" name="stok_fisik" type="number" inputmode="numeric" min="0" x-model="fisik" required class="input text-2xl font-extrabold tabular-nums {{ $galatSesuai->has('stok_fisik') ? 'input-salah' : '' }}">
                    @if ($pesanJumlahSesuai)<p class="galat">{{ $pesanJumlahSesuai }}</p>@endif
                    <p class="bantuan">Tercatat {{ $stok }} tabung · selisih <strong class="text-lg" x-text="(selisih > 0 ? '+' : '') + selisih" :class="selisih === 0 ? '' : (selisih < 0 ? 'text-red-700' : 'text-gas-700')"></strong></p>
                </div>
                <div>
                    <label for="alasan_sesuai" class="label">Alasan penyesuaian</label>
                    <input id="alasan_sesuai" name="alasan" maxlength="200" value="{{ old('alasan') }}" required class="input {{ $galatSesuai->has('alasan') ? 'input-salah' : '' }}" placeholder="mis. tabung bocor">
                    @if ($galatSesuai->has('alasan'))<p class="galat">{{ $galatSesuai->first('alasan') }}</p>@endif
                </div>
                <button class="tombol-utama min-h-[60px] w-full text-xl" :disabled="selisih === 0">Simpan Penyesuaian</button>
            </form>
        </section>

        {{-- Jadwal --}}
        <section x-show="bagian === 'jadwal'" x-cloak class="mt-6 space-y-6" aria-labelledby="h-jadwal">
            <div class="kartu">
                <div class="mb-1 flex items-start justify-between gap-3">
                    <h2 id="h-jadwal" class="judul-bagian mb-0">Jadwal gas dari agen</h2>
                </div>
                <p class="mb-4 text-base text-tanah-700">Catat jadwal yang sudah diketahui. Info bisa berubah.</p>

                <div class="space-y-4">
                    @forelse ($jadwalMendatang as $j)
                        <div class="rounded-2xl border border-tanah-200 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <p class="text-lg font-extrabold">{{ tgl($j->tanggal_estimasi, 'D, d M Y') }}@if ($j->jam), {{ str_replace(':', '.', $j->jam) }} WIB @endif</p>
                                <x-status-jadwal :status="$j->status" class="shrink-0" />
                            </div>
                            <p class="text-base text-tanah-700">@if ($j->perkiraan_jumlah){{ $j->perkiraan_jumlah }} tabung @endif @if ($j->sumber_info)· {{ $j->sumber_info }}@endif</p>
                            @if ($j->catatan)<p class="text-base">{{ $j->catatan }}</p>@endif
                            <div class="mt-3 grid grid-cols-2 gap-3">
                                <a href="{{ route('jadwal.edit', $j) }}" class="tombol-sekunder tombol-kecil"><x-ikon nama="ubah" class="h-5 w-5" /> Ubah</a>
                                <form method="POST" action="{{ route('jadwal.destroy', $j) }}" onsubmit="return confirm('Hapus jadwal ini?')">@csrf @method('DELETE')
                                    <button class="tombol-sekunder tombol-kecil w-full border-red-200 text-red-700 hover:bg-red-50"><x-ikon nama="sampah" class="h-5 w-5" /> Hapus</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="py-2 text-base text-tanah-700">Belum ada jadwal mendatang. Catat setelah agen memberi kabar.</p>
                    @endforelse
                </div>

                <div class="mt-5"><x-salin :teks="$teksJadwal" label="Salin jadwal" kelas="tombol-sekunder w-full" /></div>
            </div>

            <div class="kartu">
                <button type="button" @click="tambah = !tambah" class="tombol-utama w-full min-h-[60px] text-xl" x-show="!tambah"><x-ikon nama="tambah" class="h-6 w-6" /> Catat jadwal baru</button>
                <div x-show="tambah" x-cloak>
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h2 class="judul-bagian mb-0">Catat jadwal baru</h2>
                        <button type="button" @click="tambah = false" class="text-base font-bold text-tanah-700">Tutup</button>
                    </div>
                    @include('stok._jadwal-form', ['jadwal' => null])
                </div>
            </div>

            @if ($jadwalLalu->isNotEmpty())
                <div class="kartu">
                    <h2 class="judul-bagian">Jadwal yang sudah lewat ({{ $jadwalLalu->count() }})</h2>
                    <div class="divide-y divide-tanah-100">
                        @foreach ($jadwalLalu as $j)
                            <div class="flex items-center justify-between gap-3 py-3">
                                <div><p class="text-base font-bold">{{ tgl($j->tanggal_estimasi, 'D, d M Y') }}@if ($j->jam), {{ str_replace(':', '.', $j->jam) }}@endif</p><p class="text-[15px] text-tanah-700">@if ($j->perkiraan_jumlah){{ $j->perkiraan_jumlah }} tabung @endif @if ($j->catatan)· {{ $j->catatan }}@endif</p></div>
                                <div class="flex shrink-0 flex-col items-end gap-1"><x-status-jadwal :status="$j->status" /><a href="{{ route('jadwal.edit', $j) }}" class="py-1 text-base font-bold text-gas-700">Ubah</a></div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
    </div>
@endsection
