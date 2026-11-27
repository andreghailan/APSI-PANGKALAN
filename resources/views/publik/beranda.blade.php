@extends('layouts.publik')
@section('judul', 'Cek Jatah Gas')
@section('isi')
    @php
        $stokLabel = ['tersedia' => ['Gas tersedia', 'bg-gas-100 text-gas-800'], 'menipis' => ['Stok menipis', 'bg-amber-100 text-amber-800'], 'habis' => ['Stok sedang habis', 'bg-red-100 text-red-800']][$statusStok];
        $wa = nomor_wa(config('pangkalan.whatsapp'));
    @endphp

    {{-- Cek jatah --}}
    <section class="-mx-4 bg-gas-700 bg-[radial-gradient(ellipse_at_top,_#16804e_0%,_#135137_75%)] px-4 pb-8 pt-8 text-white sm:mx-0 sm:mt-6 sm:rounded-3xl sm:px-8" aria-labelledby="h-cek">
        <span class="lencana {{ $stokLabel[1] }}">{{ $stokLabel[0] }}</span>
        <h1 id="h-cek" class="mt-3 text-3xl font-extrabold leading-tight">Cek jatah gas Anda</h1>
        <p class="mt-2 text-gas-100">Cari dengan nama atau nomor HP yang didaftarkan di pangkalan untuk melihat sisa jatah dan siapa yang berhak mengambil.</p>

        <form method="POST" action="{{ route('publik.cek') }}" class="mt-5" novalidate>
            @csrf
            <label for="telepon" class="sr-only">Nama atau nomor HP</label>
            <div class="flex flex-col gap-3 sm:flex-row">
                <input id="telepon" name="telepon" type="search" maxlength="100" value="{{ old('telepon', $pencarian) }}" required
                       class="input flex-1 text-lg {{ $errors->has('telepon') ? 'input-salah' : '' }}" placeholder="mis. Siti Aminah atau 0812-3456-7890">
                <button class="tombol bg-white text-gas-800 hover:bg-gas-50 focus-visible:ring-gas-200 sm:px-8"><x-ikon nama="cari" /> Cek Jatah</button>
            </div>
            @error('telepon')<p class="mt-2 rounded-lg bg-white/95 px-3 py-2 text-sm font-semibold text-red-700" role="alert">{{ $message }}</p>@enderror
            <!-- @if (app()->environment('local'))
                <p class="mt-3 text-xs text-gas-200">Contoh data lokal: coba <button type="button" class="font-semibold underline" onclick="document.getElementById('telepon').value='0813-4410-7721'">0813-4410-7721</button> atau <button type="button" class="font-semibold underline" onclick="document.getElementById('telepon').value='0811-7788-3210'">0811-7788-3210</button>.</p>
            @endif -->
        </form>
    </section>

    {{-- Hasil pencarian --}}
    @if ($hasil !== null)
        <section class="mt-6" aria-labelledby="h-hasil" aria-live="polite">
            <h2 id="h-hasil" class="mb-3 text-lg font-bold">Hasil untuk {{ $pencarian }}</h2>

            @forelse ($hasil as $h)
                @php $j = $h['jatah']; @endphp
                <article class="kartu mb-4 p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-tanah-700">{{ $j->kode }} · jatah tanggal {{ tgl($j->tanggal, 'd M Y') }}</p>
                            <p class="mt-0.5 text-lg font-extrabold">a.n. {{ $j->nama_pemesan }}</p>
                        </div>
                        <x-status-jatah :status="$j->status" />
                    </div>

                    <x-progres-jatah :jatah="$j" class="mt-4" />

                    <div class="mt-4 rounded-xl p-4 {{ $j->beda_orang ? 'bg-amber-50 ring-1 ring-amber-200' : 'bg-gas-50' }}">
                        <p class="text-xs font-semibold uppercase tracking-wide {{ $j->beda_orang ? 'text-amber-800' : 'text-gas-800' }}">Yang berhak mengambil</p>
                        <p class="mt-0.5 text-lg font-bold">{{ $j->nama_pengambil }}</p>
                        @if ($j->beda_orang)
                            <p class="mt-1 text-sm text-tanah-700">Pengambil berbeda dengan pemesan. Mohon pastikan yang datang sesuai nama ini.</p>
                        @endif
                    </div>

                    <p class="mt-3 text-sm text-tanah-700">
                        @if ($j->status === 'sudah_diambil')
                            Jatah ini sudah diambil semuanya.
                        @else
                            Sisa <strong class="text-tanah-900">{{ $j->sisa_jatah }} tabung</strong> bisa diambil di pangkalan.
                        @endif
                        @if ($h['sebagai'] === 'pengambil') Pencarian ini terdaftar sebagai pengambil.@endif
                    </p>
                </article>
            @empty
                <div class="kartu p-6 text-center">
                    <x-ikon nama="jatah" class="mx-auto h-9 w-9 text-tanah-300" />
                    <p class="mt-3 font-bold">Belum ada jatah aktif untuk nama atau nomor ini</p>
                    <p class="mt-1 text-sm text-tanah-700">Pastikan nama atau nomornya sama dengan yang dicatat pemilik pangkalan. Jatah yang sudah selesai lebih dari {{ \App\Services\CekJatahService::HARI_SELESAI }} hari tidak ditampilkan lagi.</p>
                </div>
            @endforelse

            @if ($wa)
                <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Halo '.config('pangkalan.nama').', saya mau tanya soal jatah gas saya.') }}" target="_blank" rel="noopener" class="tombol-sekunder mt-1 w-full"><x-ikon nama="pesan" /> Ada yang tidak sesuai? Hubungi pangkalan</a>
            @endif
        </section>
    @endif

    {{-- Jadwal gas --}}
    <section class="mt-8" aria-labelledby="h-jadwal">
        <h2 id="h-jadwal" class="mb-3 text-lg font-bold">Jadwal gas dari agen</h2>
        <div class="kartu divide-y divide-tanah-100">
            @forelse ($jadwal as $j)
                <div class="flex items-start gap-3 p-4">
                    <x-ikon nama="truk" class="mt-0.5 h-6 w-6 shrink-0 text-gas-600" />
                    <div class="min-w-0 flex-1">
                        <p class="font-bold">{{ tgl($j->tanggal_estimasi, 'l, d M Y') }}@if ($j->jam), sekitar {{ str_replace(':', '.', $j->jam) }} WIB @endif</p>
                        @if ($j->status === 'tertunda' || $j->catatan)<p class="text-sm text-tanah-700">{{ $j->catatan ?: 'Jadwal tertunda, tunggu kabar berikutnya.' }}</p>@endif
                    </div>
                    <x-status-jadwal :status="$j->status" />
                </div>
            @empty
                <p class="p-6 text-center text-sm text-tanah-700">Belum ada info jadwal dari agen. Kami kabari begitu ada kabar.</p>
            @endforelse
        </div>
        <p class="mt-2 text-xs text-tanah-700">Jadwal berasal dari info agen dan bisa berubah. Tidak ada jaminan gas tiba pada jam tersebut.</p>
    </section>
@endsection
