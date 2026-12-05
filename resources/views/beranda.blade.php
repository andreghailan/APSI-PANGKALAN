@extends('layouts.app')
@section('judul', 'Beranda')
@section('isi')
    @php
        $gaya = [
            'aman' => ['bg' => 'bg-gas-600', 'label' => 'Stok aman'],
            'menipis' => ['bg' => 'bg-amber-500', 'label' => 'Stok menipis'],
            'habis' => ['bg' => 'bg-red-600', 'label' => 'Stok habis'],
        ][$statusStok];
        $labelStok = $gaya['label'];
    @endphp

    <header class="mb-6">
        <p class="text-base font-medium text-tanah-700">{{ tgl(today(), 'l, d F Y') }}</p>
        <h1 class="judul-halaman">Halo, {{ auth()->user()->name }}</h1>
    </header>

    {{-- Kartu stok: angka paling besar, selalu terlihat --}}
    <a href="{{ route('stok.index') }}" class="block rounded-[28px] p-6 text-white shadow-md transition active:scale-[.99] {{ $gaya['bg'] }}">
        <div class="flex items-center justify-between gap-3">
            <p class="text-lg font-bold">Stok tabung isi</p>
            <span class="rounded-full bg-white/25 px-4 py-1.5 text-base font-extrabold">{{ $labelStok }}</span>
        </div>
        <p class="mt-4 flex items-end gap-3"><span class="text-8xl font-extrabold leading-none tabular-nums">{{ $stok }}</span><span class="pb-2 text-xl font-bold">tabung</span></p>
        @if ($stokDiperbarui)<p class="mt-3 text-sm text-white/85">Diperbarui {{ tgl($stokDiperbarui, 'd M, H.i') }}</p>@endif
    </a>

    {{-- Peringatan penting: tidak pernah disembunyikan --}}
    @if ($kekuranganStok > 0)
        <div class="mt-4 flex gap-3 rounded-3xl border-2 border-amber-300 bg-amber-50 p-5 text-amber-900" role="alert">
            <x-ikon nama="awas" class="h-7 w-7 shrink-0 text-amber-600" />
            <p class="text-lg font-semibold">Masih ada jatah untuk {{ $sisaJatah }} tabung, tetapi stok tinggal {{ $stok }} tabung. Kekurangan {{ $kekuranganStok }} tabung.</p>
        </div>
    @elseif ($statusStok !== 'aman')
        <div class="mt-4 flex gap-3 rounded-3xl border-2 p-5 {{ $statusStok === 'habis' ? 'border-red-300 bg-red-50 text-red-900' : 'border-amber-300 bg-amber-50 text-amber-900' }}" role="alert">
            <x-ikon nama="awas" class="h-7 w-7 shrink-0" />
            <p class="text-lg font-semibold">{{ $labelStok }}: tinggal {{ $stok }} tabung.</p>
        </div>
    @endif

    {{-- Menu utama: empat ubin besar --}}
    <nav class="mt-6 grid grid-cols-2 gap-4" aria-label="Menu utama">
        <a href="{{ route('transaksi.create') }}" class="ubin border-gas-600 bg-gas-600 text-white hover:bg-gas-700">
            <span class="grid h-12 w-12 place-items-center rounded-2xl bg-white/20"><x-ikon nama="tambah" class="h-7 w-7" /></span>
            <span><span class="block text-xl font-extrabold">Catat Penjualan</span><span class="block text-sm text-white/85">Jual gas ke pembeli</span></span>
        </a>
        <a href="{{ route('jatah.index') }}" class="ubin border-sky-200 bg-sky-50/70 hover:bg-sky-50">
            <span class="ubin-ikon bg-sky-100 text-sky-700 ring-sky-200"><x-ikon nama="jatah" class="h-7 w-7" /></span>
            <span><span class="block text-xl font-extrabold">Cek jatah</span><span class="block text-sm text-tanah-700">@if ($jatahBerjalan->isNotEmpty()){{ $jatahBerjalan->count() }} jatah belum diambil @else Belum ada jatah @endif</span></span>
        </a>
        <a href="{{ route('stok.index') }}" class="ubin border-amber-200 bg-amber-50/70 hover:bg-amber-50">
            <span class="ubin-ikon bg-amber-100 text-amber-700 ring-amber-200"><x-ikon nama="stok" class="h-7 w-7" /></span>
            <span><span class="block text-xl font-extrabold">Stok &amp; Jadwal</span><span class="block text-sm text-tanah-700">Terima gas, cek jadwal</span></span>
        </a>
        <a href="{{ route('riwayat.index') }}" class="ubin border-violet-200 bg-violet-50/70 hover:bg-violet-50">
            <span class="ubin-ikon bg-violet-100 text-violet-700 ring-violet-200"><x-ikon nama="riwayat" class="h-7 w-7" /></span>
            <span><span class="block text-xl font-extrabold">Riwayat</span><span class="block text-sm text-tanah-700">Lihat & cari penjualan</span></span>
        </a>
    </nav>

    {{-- Ringkasan hari ini --}}
    <a href="{{ route('riwayat.index', ['dari' => today()->toDateString(), 'sampai' => today()->toDateString()]) }}" class="kartu mt-6 block hover:shadow-md" aria-label="Penjualan hari ini">
        <h2 class="mb-4 text-lg font-extrabold">Penjualan hari ini</h2>
        <dl class="grid grid-cols-3 gap-3 text-center">
            <div class="rounded-2xl bg-gas-50 py-4"><dd class="text-3xl font-extrabold tabular-nums text-gas-800">{{ $hariIni['tabung'] }}</dd><dt class="text-sm text-tanah-700">tabung</dt></div>
            <div class="rounded-2xl bg-sky-50 py-4"><dd class="text-3xl font-extrabold tabular-nums text-sky-800">{{ $hariIni['transaksi'] }}</dd><dt class="text-sm text-tanah-700">penjualan</dt></div>
            <div class="rounded-2xl bg-amber-50 py-4"><dd class="text-lg font-extrabold leading-9 text-amber-800">{{ rupiah($hariIni['omzet']) }}</dd><dt class="text-sm text-tanah-700">uang masuk</dt></div>
        </dl>
    </a>

    {{-- Jatah yang menunggu --}}
    <section class="kartu mt-6" aria-labelledby="h-perhatian">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 id="h-perhatian" class="text-lg font-extrabold">Yang belum diambil</h2>
            <a href="{{ route('jatah.index') }}" class="shrink-0 text-base font-bold text-gas-700">Semua</a>
        </div>
        @forelse ($jatahBerjalan->take(3) as $j)
            <a href="{{ route('jatah.show', $j) }}" class="baris -mx-2 border-t border-tanah-100 first:border-0">
                <span class="min-w-0 truncate text-lg font-bold">{{ $j->nama_pemesan }}</span>
                <span class="shrink-0 rounded-full bg-gas-50 px-3 py-1 text-[15px] font-bold text-gas-800">Masih {{ $j->sisa_jatah }} lagi</span>
            </a>
        @empty
            <p class="text-base text-tanah-700">Tidak ada jatah yang belum diambil.</p>
        @endforelse
    </section>

    {{-- Jadwal dan transaksi terakhir: langsung terlihat --}}
    <section class="kartu mt-6" aria-labelledby="h-jadwal">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 id="h-jadwal" class="text-lg font-extrabold">Jadwal gas terdekat</h2>
            <a href="{{ route('stok.index') }}#jadwal" class="text-base font-bold text-gas-700">Kelola</a>
        </div>
        @forelse ($jadwal as $j)
            <div class="border-t border-tanah-100 py-3 first:border-0 first:pt-0">
                <p class="text-lg font-bold">{{ tgl($j->tanggal_estimasi, 'l, d M') }}@if ($j->jam), {{ str_replace(':', '.', $j->jam) }} WIB @endif</p>
                <p class="text-[15px] text-tanah-700">@if ($j->perkiraan_jumlah)Perkiraan {{ $j->perkiraan_jumlah }} tabung @endif @if ($j->sumber_info)· {{ $j->sumber_info }}@endif</p>
                <div class="mt-1"><x-status-jadwal :status="$j->status" /></div>
            </div>
        @empty
            <p class="text-base text-tanah-700">Belum ada info jadwal dari agen.</p>
        @endforelse
        <p class="mt-2 text-sm text-tanah-700">Jadwal dari agen bisa berubah.</p>
    </section>

    <section class="kartu mt-6" aria-labelledby="h-terakhir">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 id="h-terakhir" class="text-lg font-extrabold">Penjualan terakhir</h2>
            <a href="{{ route('riwayat.index') }}" class="text-base font-bold text-gas-700">Riwayat</a>
        </div>
        @forelse ($transaksiTerakhir as $t)
            <a href="{{ route('riwayat.show', $t) }}" class="baris -mx-2 border-t border-tanah-100 first:border-0">
                <span class="min-w-0 truncate text-lg font-bold {{ $t->dibatalkan ? 'text-tanah-700 line-through' : '' }}">{{ $t->nama_pembeli }}</span>
                <span class="shrink-0 text-base font-semibold">{{ $t->jumlah_tabung }} tabung</span>
            </a>
        @empty
            <p class="text-base text-tanah-700">Belum ada transaksi.</p>
        @endforelse
    </section>
@endsection
