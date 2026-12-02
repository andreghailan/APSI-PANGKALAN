@extends('layouts.app')
@section('judul', 'Beranda')
@section('isi')
    @php
        $warnaStok = ['aman' => 'bg-gas-600 text-white', 'menipis' => 'bg-amber-500 text-white', 'habis' => 'bg-red-600 text-white'][$statusStok];
        $labelStok = ['aman' => 'Stok aman', 'menipis' => 'Stok menipis', 'habis' => 'Stok habis'][$statusStok];
        $perluPerhatian = $kekuranganStok > 0 || $statusStok !== 'aman' || $jatahBerjalan->isNotEmpty();
    @endphp

    <header class="mb-5">
        <p class="text-sm font-medium text-tanah-700">{{ tgl(today(), 'l, d F Y') }}</p>
        <h1 class="text-2xl font-extrabold">Halo, {{ auth()->user()->name }}</h1>
    </header>

    <a href="{{ route('stok.index') }}" class="block rounded-2xl p-6 shadow-sm transition hover:shadow-md {{ $warnaStok }}">
        <div class="flex items-center justify-between gap-3">
            <p class="text-base font-semibold">Stok tabung isi</p>
            <span class="rounded-full bg-white/25 px-3 py-1 text-sm font-bold">{{ $labelStok }}</span>
        </div>
        <p class="mt-3 text-7xl font-extrabold leading-none tabular-nums">{{ $stok }}</p>
        <p class="mt-2 text-base">tabung</p>
    </a>

    <nav class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2" aria-label="Aksi utama">
        <a href="{{ route('transaksi.create') }}" class="tombol-utama flex min-h-12 items-center justify-center text-base">Catat Penjualan</a>
        <a href="{{ route('jatah.index') }}" class="tombol-sekunder flex min-h-12 items-center justify-center text-base">Kelola Jatah</a>
    </nav>

    <a href="{{ route('riwayat.index', ['dari' => today()->toDateString(), 'sampai' => today()->toDateString()]) }}"
       class="mt-5 flex min-h-16 items-center justify-between gap-3 border-b border-tanah-200 py-3 hover:text-gas-800">
        <span class="font-semibold">Penjualan hari ini</span>
        <span class="text-right text-sm font-medium text-tanah-700">
            {{ $hariIni['tabung'] }} tabung · {{ $hariIni['transaksi'] }} transaksi · {{ rupiah($hariIni['omzet']) }}
        </span>
    </a>

    @if ($perluPerhatian)
        <section class="mt-6" aria-labelledby="h-perhatian">
            <div class="mb-2 flex items-center justify-between gap-3">
                <h2 id="h-perhatian" class="text-lg font-bold">Perlu perhatian</h2>
                <a href="{{ route('jatah.index') }}" class="shrink-0 text-sm font-semibold text-gas-700 hover:underline">Lihat semua</a>
            </div>

            @if ($kekuranganStok > 0)
                <p class="mb-2 text-sm font-medium text-amber-900" role="alert">Jatah tersisa {{ $sisaJatah }} tabung, tetapi stok hanya {{ $stok }} tabung. Kurang {{ $kekuranganStok }} tabung.</p>
            @elseif ($statusStok !== 'aman')
                <p class="mb-2 text-sm font-medium {{ $statusStok === 'habis' ? 'text-red-800' : 'text-amber-900' }}" role="alert">{{ $labelStok }}: tersisa {{ $stok }} tabung.</p>
            @endif

            <div class="divide-y divide-tanah-100">
                @forelse ($jatahBerjalan->take(($kekuranganStok > 0 || $statusStok !== 'aman') ? 2 : 3) as $j)
                    <a href="{{ route('jatah.show', $j) }}" class="flex min-h-12 items-center justify-between gap-3 py-2">
                        <span class="min-w-0 truncate font-semibold">{{ $j->nama_pemesan }}</span>
                        <span class="shrink-0 text-sm text-tanah-700">Sisa {{ $j->sisa_jatah }} tabung</span>
                    </a>
                @empty
                    @if ($kekuranganStok === 0 && $statusStok === 'aman')
                        <p class="py-2 text-sm text-tanah-700">Tidak ada jatah yang menunggu diambil.</p>
                    @endif
                @endforelse
            </div>
        </section>
    @endif

    <section class="mt-6" x-data="{ infoBuka: false }" aria-label="Info lainnya">
        <button type="button" class="flex min-h-12 w-full items-center justify-between gap-3 border-t border-tanah-200 py-3 text-left font-semibold"
                @click="infoBuka = !infoBuka" :aria-expanded="infoBuka">
            <span>Lihat info lainnya</span>
            <span aria-hidden="true" x-text="infoBuka ? '−' : '+'"></span>
        </button>

        <div x-show="infoBuka" x-cloak class="space-y-6 pb-2">
            <section aria-labelledby="h-jadwal">
                <div class="mb-2 flex items-center justify-between gap-3">
                    <h2 id="h-jadwal" class="text-lg font-bold">Jadwal gas terdekat</h2>
                    <a href="{{ route('stok.index') }}#jadwal" class="text-sm font-semibold text-gas-700 hover:underline">Kelola</a>
                </div>
                <div class="divide-y divide-tanah-100">
                    @forelse ($jadwal as $j)
                        <div class="py-3">
                            <p class="font-semibold">{{ tgl($j->tanggal_estimasi, 'l, d M') }}@if ($j->jam), {{ str_replace(':', '.', $j->jam) }} WIB @endif</p>
                            <p class="text-sm text-tanah-700">@if ($j->perkiraan_jumlah)Perkiraan {{ $j->perkiraan_jumlah }} tabung @endif @if ($j->sumber_info)· {{ $j->sumber_info }}@endif</p>
                            <x-status-jadwal :status="$j->status" />
                        </div>
                    @empty
                        <p class="py-3 text-sm text-tanah-700">Belum ada info jadwal dari agen.</p>
                    @endforelse
                </div>
                <p class="mt-1 text-xs text-tanah-700">Jadwal dari agen bisa berubah.</p>
            </section>

            <section aria-labelledby="h-terakhir">
                <div class="mb-2 flex items-center justify-between gap-3">
                    <h2 id="h-terakhir" class="text-lg font-bold">Transaksi terakhir</h2>
                    <a href="{{ route('riwayat.index') }}" class="text-sm font-semibold text-gas-700 hover:underline">Buka riwayat</a>
                </div>
                <div class="divide-y divide-tanah-100">
                    @forelse ($transaksiTerakhir as $t)
                        <a href="{{ route('riwayat.show', $t) }}" class="flex min-h-12 items-center justify-between gap-3 py-2">
                            <span class="min-w-0 truncate font-semibold {{ $t->dibatalkan ? 'text-tanah-700 line-through' : '' }}">{{ $t->nama_pembeli }}</span>
                            <span class="shrink-0 text-sm font-medium">{{ $t->jumlah_tabung }} tabung</span>
                        </a>
                    @empty
                        <p class="py-3 text-sm text-tanah-700">Belum ada transaksi.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </section>
@endsection
