@extends('layouts.app')
@section('judul', 'Riwayat Penjualan')
@section('isi')
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold">Riwayat Penjualan</h1>
            <p class="mt-1 text-tanah-700">Cari transaksi lama, lihat rekap, atau koreksi data yang salah.</p>
        </div>
        <a href="{{ route('transaksi.create') }}" class="tombol-utama"><x-ikon nama="tambah" /> Catat Transaksi</a>
    </div>

    {{-- Cari & filter (FR-03) --}}
    <form method="GET" action="{{ route('riwayat.index') }}" class="kartu p-4 sm:p-5" x-data="{ lanjut: {{ ($filter['dari'] || $filter['sampai'] || $filter['status'] !== 'semua') ? 'true' : 'false' }} }">
        <div class="flex flex-col gap-3 sm:flex-row">
            <div class="relative flex-1">
                <label for="q" class="sr-only">Cari transaksi</label>
                <x-ikon nama="cari" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-tanah-700" />
                <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Cari nama pembeli, keterangan, atau kode TRX-00012" class="input pl-11">
            </div>
            <div class="flex gap-2">
                <button type="button" @click="lanjut = !lanjut" class="tombol-sekunder flex-1 sm:flex-none" :aria-expanded="lanjut">Filter</button>
                <button class="tombol-utama flex-1 sm:flex-none">Cari</button>
            </div>
        </div>
        <div x-show="lanjut" x-cloak class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div><label for="dari" class="label">Dari tanggal</label><input id="dari" type="date" name="dari" value="{{ $filter['dari'] }}" class="input"></div>
            <div><label for="sampai" class="label">Sampai tanggal</label><input id="sampai" type="date" name="sampai" value="{{ $filter['sampai'] }}" class="input">
                @error('sampai') <p class="galat">{{ $message }}</p> @enderror</div>
            <div><label for="status" class="label">Status</label>
                <select id="status" name="status" class="input">
                    @foreach (['semua' => 'Semua', 'aktif' => 'Aktif', 'dibatalkan' => 'Dibatalkan'] as $v => $l)
                        <option value="{{ $v }}" @selected($filter['status'] === $v)>{{ $l }}</option>
                    @endforeach
                </select></div>
        </div>
        @if ($adaFilter)
            <p class="mt-3 text-sm"><a href="{{ route('riwayat.index') }}" class="font-semibold text-gas-700 hover:underline">Hapus semua pencarian dan filter</a></p>
        @endif
    </form>

    {{-- Rekap (FR-07) --}}
    <section class="mt-6" aria-labelledby="h-rekap" x-data="{ tab: 'harian' }">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 id="h-rekap" class="text-lg font-bold">Rekap penjualan</h2>
            <p class="text-sm text-tanah-700">{{ tgl($rekapDari, 'd M Y') }} – {{ tgl($rekapSampai, 'd M Y') }}@if(! $filter['dari'] && ! $filter['sampai']) (28 hari terakhir)@endif · transaksi dibatalkan tidak dihitung</p>
        </div>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            <div class="kartu p-4"><p class="text-xs font-semibold text-tanah-700">Tabung terjual</p><p class="mt-1 text-2xl font-extrabold tabular-nums sm:text-3xl">{{ $total['tabung'] }}</p></div>
            <div class="kartu p-4"><p class="text-xs font-semibold text-tanah-700">Transaksi</p><p class="mt-1 text-2xl font-extrabold tabular-nums sm:text-3xl">{{ $total['transaksi'] }}</p></div>
            <div class="kartu col-span-2 p-4 sm:col-span-1"><p class="text-xs font-semibold text-tanah-700">Penjualan</p><p class="mt-1 text-2xl font-extrabold tabular-nums">{{ rupiah($total['omzet']) }}</p></div>
        </div>

        <div class="kartu mt-3 overflow-hidden">
            <div class="flex border-b border-tanah-100" role="tablist">
                @foreach (['harian' => 'Per hari', 'mingguan' => 'Per minggu'] as $k => $l)
                    <button type="button" role="tab" @click="tab = '{{ $k }}'" :aria-selected="tab === '{{ $k }}'"
                            :class="tab === '{{ $k }}' ? 'border-gas-600 text-gas-800 bg-gas-50' : 'border-transparent text-tanah-700 hover:bg-tanah-50'"
                            class="flex-1 border-b-2 px-4 py-3 text-sm font-bold transition">{{ $l }}</button>
                @endforeach
            </div>
            <div x-show="tab === 'harian'" class="max-h-96 overflow-auto">
                <table class="tabel w-full">
                    <thead class="sticky top-0"><tr><th>Tanggal</th><th class="text-right"><span class="sm:hidden">Trx</span><span class="hidden sm:inline">Transaksi</span></th><th class="text-right">Tabung</th><th class="text-right">Penjualan</th></tr></thead>
                    <tbody>
                        @foreach ($harian as $h)
                            <tr class="{{ $h['tabung'] === 0 ? 'text-tanah-700' : '' }}">
                                <td class="font-medium">{{ tgl($h['tanggal'], 'D, d M') }}</td>
                                <td class="text-right tabular-nums">{{ $h['transaksi'] }}</td>
                                <td class="text-right font-bold tabular-nums">{{ $h['tabung'] }}</td>
                                <td class="text-right tabular-nums">{{ rupiah($h['omzet']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div x-show="tab === 'mingguan'" x-cloak class="overflow-auto">
                <table class="tabel w-full">
                    <thead><tr><th>Minggu</th><th class="text-right"><span class="sm:hidden">Trx</span><span class="hidden sm:inline">Transaksi</span></th><th class="text-right">Tabung</th><th class="text-right">Penjualan</th></tr></thead>
                    <tbody>
                        @forelse ($mingguan as $m)
                            <tr>
                                <td class="font-medium">{{ tgl($m['mulai'], 'd M') }} – {{ tgl($m['akhir'], 'd M') }}</td>
                                <td class="text-right tabular-nums">{{ $m['transaksi'] }}</td>
                                <td class="text-right font-bold tabular-nums">{{ $m['tabung'] }}</td>
                                <td class="text-right tabular-nums">{{ rupiah($m['omzet']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-8 text-center text-tanah-700">Tidak ada penjualan pada rentang ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- Daftar transaksi --}}
    <section class="mt-8" aria-labelledby="h-daftar">
        <h2 id="h-daftar" class="mb-3 text-lg font-bold">Daftar transaksi <span class="text-sm font-medium text-tanah-700">({{ $daftar->total() }})</span></h2>
        <div class="kartu divide-y divide-tanah-100">
            @forelse ($daftar as $t)
                <a href="{{ route('riwayat.show', $t) }}" class="flex items-center gap-3 p-4 transition hover:bg-tanah-50">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold {{ $t->dibatalkan ? 'text-tanah-700 line-through' : '' }}">{{ $t->nama_pembeli }}</span>
                            @if ($t->dibatalkan)<span class="lencana bg-red-100 text-red-800">Dibatalkan</span>@endif
                            @if ($t->jatah)<span class="lencana bg-sky-100 text-sky-800">Jatah {{ $t->jatah->kode }}</span>@endif
                        </div>
                        <p class="mt-0.5 text-sm text-tanah-700">{{ $t->kode }} · {{ tgl($t->tanggal, 'D, d M Y') }}@if ($t->keterangan) · {{ $t->keterangan }}@endif</p>
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="font-extrabold tabular-nums {{ $t->dibatalkan ? 'text-tanah-700 line-through' : '' }}">{{ $t->jumlah_tabung }} tabung</p>
                        <p class="text-sm text-tanah-700 tabular-nums">{{ rupiah($t->total_harga) }}</p>
                    </div>
                </a>
            @empty
                <div class="p-10 text-center">
                    <p class="font-semibold">Tidak ada transaksi yang cocok.</p>
                    <p class="mt-1 text-sm text-tanah-700">Coba kata kunci lain atau hapus filter tanggal.</p>
                </div>
            @endforelse
        </div>
        {{ $daftar->links() }}
    </section>
@endsection
