@extends('layouts.app')
@section('judul', 'Beranda')
@section('isi')
    @php
        $warnaStok = ['aman' => 'bg-gas-600 text-white', 'menipis' => 'bg-amber-500 text-white', 'habis' => 'bg-red-600 text-white'][$statusStok];
        $labelStok = ['aman' => 'Stok aman', 'menipis' => 'Stok menipis', 'habis' => 'Stok habis'][$statusStok];
    @endphp

    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-medium text-tanah-700">{{ tgl(today(), 'l, d F Y') }}</p>
            <h1 class="text-2xl font-extrabold">Halo, {{ auth()->user()->name }}</h1>
        </div>
        <a href="{{ route('transaksi.create') }}" class="tombol-utama hidden sm:inline-flex"><x-ikon nama="tambah" /> Catat Transaksi</a>
    </div>

    {{-- Pengecekan cepat saat ramai --}}
    <section class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3" aria-label="Ringkasan hari ini">
        <a href="{{ route('stok.index') }}" class="col-span-2 rounded-2xl p-5 shadow-sm transition hover:shadow-md lg:col-span-1 {{ $warnaStok }}">
            <div class="flex items-center justify-between">
                <p class="text-sm font-semibold opacity-90">Stok tabung isi</p>
                <span class="rounded-full bg-white/25 px-2.5 py-0.5 text-xs font-bold">{{ $labelStok }}</span>
            </div>
            <p class="mt-2 text-6xl font-extrabold leading-none tabular-nums">{{ $stok }}</p>
            <p class="mt-2 text-sm opacity-90">tabung · diperbarui {{ $stokDiperbarui ? $stokDiperbarui->locale('id')->diffForHumans() : 'belum ada data' }}</p>
        </a>

        <a href="{{ route('riwayat.index', ['dari' => today()->toDateString(), 'sampai' => today()->toDateString()]) }}" class="kartu min-w-0 p-4 transition hover:shadow-md sm:p-5">
            <p class="text-sm font-semibold text-tanah-700">Penjualan hari ini</p>
            <p class="mt-2 text-4xl sm:text-5xl font-extrabold leading-none tabular-nums">{{ $hariIni['tabung'] }} <span class="text-sm font-bold text-tanah-700 sm:text-lg">tabung</span></p>
            <p class="mt-2 text-sm text-tanah-700">{{ $hariIni['transaksi'] }} transaksi · {{ rupiah($hariIni['omzet']) }}</p>
        </a>

        <a href="{{ route('jatah.index') }}" class="kartu min-w-0 p-4 transition hover:shadow-md sm:p-5">
            <p class="text-sm font-semibold text-tanah-700">Jatah masih berjalan</p>
            <p class="mt-2 text-4xl sm:text-5xl font-extrabold leading-none tabular-nums">{{ $jatahBerjalan->count() }} <span class="text-sm font-bold text-tanah-700 sm:text-lg">pelanggan</span></p>
            <p class="mt-2 text-sm text-tanah-700">Total sisa jatah <strong class="text-tanah-900">{{ $sisaJatah }}</strong> tabung</p>
        </a>
    </section>

    @if ($kekuranganStok > 0)
        <div class="mt-4 flex items-start gap-3 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-amber-900" role="alert">
            <x-ikon nama="awas" class="mt-0.5 h-6 w-6 shrink-0 text-amber-600" />
            <p class="text-[15px]"><strong>Sisa jatah melebihi stok.</strong> Jatah yang belum diambil totalnya {{ $sisaJatah }} tabung, sedangkan stok {{ $stok }} tabung. Kurang {{ $kekuranganStok }} tabung — cek jadwal gas dari agen.</p>
        </div>
    @endif

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-5">
        {{-- Jatah berjalan --}}
        <section class="lg:col-span-3" aria-labelledby="h-jatah">
            <div class="mb-3 flex items-center justify-between">
                <h2 id="h-jatah" class="text-lg font-bold">Jatah yang belum selesai</h2>
                <a href="{{ route('jatah.index') }}" class="text-sm font-semibold text-gas-700 hover:underline">Lihat semua</a>
            </div>
            <div class="kartu divide-y divide-tanah-100">
                @forelse ($jatahBerjalan->take(6) as $j)
                    <div class="flex items-center gap-3 p-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('jatah.show', $j) }}" class="font-bold hover:underline">{{ $j->nama_pemesan }}</a>
                                <x-status-jatah :status="$j->status" />
                            </div>
                            <p class="mt-0.5 text-sm text-tanah-700">
                                @if ($j->beda_orang)Yang mengambil: <strong class="text-tanah-900">{{ $j->nama_pengambil }}</strong> · @endif
                                sisa <strong class="text-tanah-900">{{ $j->sisa_jatah }}</strong> dari {{ $j->jumlah_jatah }} tabung
                            </p>
                        </div>
                        <a href="{{ route('transaksi.create', ['jatah' => $j->id]) }}" class="tombol-sekunder tombol-kecil shrink-0">Ambil</a>
                    </div>
                @empty
                    <p class="p-6 text-center text-sm text-tanah-700">Tidak ada jatah yang menunggu diambil.</p>
                @endforelse
            </div>
        </section>

        <div class="space-y-6 lg:col-span-2">
            {{-- Jadwal terdekat --}}
            <section aria-labelledby="h-jadwal">
                <div class="mb-3 flex items-center justify-between">
                    <h2 id="h-jadwal" class="text-lg font-bold">Jadwal gas terdekat</h2>
                    <a href="{{ route('stok.index') }}#jadwal" class="text-sm font-semibold text-gas-700 hover:underline">Kelola</a>
                </div>
                <div class="kartu divide-y divide-tanah-100">
                    @forelse ($jadwal as $j)
                        <div class="flex items-start gap-3 p-4">
                            <x-ikon nama="truk" class="mt-0.5 h-6 w-6 shrink-0 text-gas-600" />
                            <div class="min-w-0 flex-1">
                                <p class="font-bold">{{ tgl($j->tanggal_estimasi, 'l, d M') }}@if ($j->jam), {{ str_replace(':', '.', $j->jam) }} WIB @endif</p>
                                <p class="text-sm text-tanah-700">@if ($j->perkiraan_jumlah)perkiraan {{ $j->perkiraan_jumlah }} tabung @endif @if ($j->sumber_info)· {{ $j->sumber_info }}@endif</p>
                            </div>
                            <x-status-jadwal :status="$j->status" />
                        </div>
                    @empty
                        <p class="p-6 text-center text-sm text-tanah-700">Belum ada info jadwal dari agen.</p>
                    @endforelse
                </div>
                <p class="mt-2 text-xs text-tanah-700">Jadwal hanya mencatat info dari agen dan bisa berubah.</p>
            </section>

            {{-- Transaksi terakhir --}}
            <section aria-labelledby="h-terakhir">
                <div class="mb-3 flex items-center justify-between">
                    <h2 id="h-terakhir" class="text-lg font-bold">Transaksi terakhir</h2>
                    <a href="{{ route('riwayat.index') }}" class="text-sm font-semibold text-gas-700 hover:underline">Riwayat</a>
                </div>
                <div class="kartu divide-y divide-tanah-100">
                    @forelse ($transaksiTerakhir as $t)
                        <a href="{{ route('riwayat.show', $t) }}" class="flex items-center justify-between gap-3 p-4 hover:bg-tanah-50">
                            <div class="min-w-0">
                                <p class="truncate font-semibold {{ $t->dibatalkan ? 'text-tanah-700 line-through' : '' }}">{{ $t->nama_pembeli }}</p>
                                <p class="text-xs text-tanah-700">{{ $t->kode }} · {{ tgl($t->tanggal, 'd M') }}@if ($t->jatah) · jatah @endif</p>
                            </div>
                            <p class="shrink-0 text-sm font-bold tabular-nums">{{ $t->jumlah_tabung }} tabung</p>
                        </a>
                    @empty
                        <p class="p-6 text-center text-sm text-tanah-700">Belum ada transaksi.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
