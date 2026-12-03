@extends('layouts.app')
@section('judul', 'Riwayat Penjualan')
@section('isi')
    @php
        $rekapHariIni = $harian->first(fn ($h) => $h['tanggal']->isToday());
        $ringkasan = $rekapHariIni ?? $total;
    @endphp

    <div class="mb-5 flex items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold">Riwayat Penjualan</h1>
            <p class="mt-1 text-tanah-700">Lihat penjualan sebelumnya dan jumlah tabung yang terjual.</p>
        </div>
        <a href="{{ route('transaksi.create') }}" class="tombol-utama min-h-12 shrink-0 px-4 text-base">Catat Penjualan</a>
    </div>

    <section aria-labelledby="h-rekap">
        <h2 id="h-rekap" class="text-lg font-bold">{{ $rekapHariIni ? 'Ringkasan hari ini' : 'Ringkasan tanggal pilihan' }}</h2>
        <p class="mt-1 text-2xl font-extrabold tabular-nums">{{ $ringkasan['tabung'] }} tabung</p>
        <p class="text-tanah-700">{{ $ringkasan['transaksi'] }} penjualan · {{ rupiah($ringkasan['omzet']) }}</p>
        @if (! $rekapHariIni)
            <p class="mt-1 text-xs text-tanah-700">{{ tgl($rekapDari, 'd M Y') }} – {{ tgl($rekapSampai, 'd M Y') }}</p>
        @endif
    </section>

    <details class="mt-4 border-y border-tanah-200">
        <summary class="flex min-h-12 cursor-pointer items-center justify-between gap-3 py-3 font-semibold">Rincian ringkasan</summary>
        <section class="pb-3" x-data="{ tab: 'harian' }" aria-label="Rincian ringkasan">
        <div class="flex border-b border-tanah-200" role="tablist">
            @foreach (['harian' => 'Per hari', 'mingguan' => 'Per minggu'] as $k => $l)
                <button type="button" role="tab" @click="tab = '{{ $k }}'" :aria-selected="tab === '{{ $k }}'"
                        :class="tab === '{{ $k }}' ? 'border-gas-600 text-gas-800' : 'border-transparent text-tanah-700'"
                        class="min-h-12 flex-1 border-b-2 px-3 py-2 text-sm font-bold">{{ $l }}</button>
            @endforeach
        </div>
        <div x-show="tab === 'harian'" x-cloak class="max-h-64 divide-y divide-tanah-100 overflow-y-auto">
            @foreach ($harian as $h)
                <div class="flex items-center justify-between gap-3 py-2.5 text-sm">
                    <span class="font-medium">{{ tgl($h['tanggal'], 'D, d M') }}</span>
                    <span class="text-right text-tanah-700">{{ $h['transaksi'] }} penjualan · {{ $h['tabung'] }} tabung · {{ rupiah($h['omzet']) }}</span>
                </div>
            @endforeach
        </div>
        <div x-show="tab === 'mingguan'" x-cloak class="divide-y divide-tanah-100">
            @forelse ($mingguan as $m)
                <div class="flex items-center justify-between gap-3 py-2.5 text-sm">
                    <span class="font-medium">{{ tgl($m['mulai'], 'd M') }} – {{ tgl($m['akhir'], 'd M') }}</span>
                    <span class="text-right text-tanah-700">{{ $m['transaksi'] }} penjualan · {{ $m['tabung'] }} tabung · {{ rupiah($m['omzet']) }}</span>
                </div>
            @empty
                <p class="py-4 text-tanah-700">Belum ada penjualan pada tanggal ini.</p>
            @endforelse
        </div>
        </section>
    </details>

    <form method="GET" action="{{ route('riwayat.index') }}" class="mt-5" x-data="{ terbuka: {{ $adaFilter ? 'true' : 'false' }} }">
        <button type="button" class="flex min-h-12 w-full items-center justify-between gap-3 border-y border-tanah-200 py-3 text-left font-semibold"
                @click="terbuka = !terbuka" :aria-expanded="terbuka">
            <span>Cari penjualan</span>
            <span aria-hidden="true" x-text="terbuka ? '−' : '+'"></span>
        </button>
        <div x-show="terbuka" x-cloak class="space-y-4 py-4">
            <div>
                <label for="q" class="label">Cari berdasarkan nama</label>
                <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Nama pembeli atau kode penjualan" class="input">
                <p class="bantuan">Tulis nama pembeli atau kode pada catatan penjualan.</p>
            </div>
            <div>
                <label for="status" class="label">Tampilkan</label>
                <select id="status" name="status" class="input">
                    @foreach (['semua' => 'Semua penjualan', 'aktif' => 'Tersimpan', 'dibatalkan' => 'Dibatalkan'] as $v => $l)
                        <option value="{{ $v }}" @selected($filter['status'] === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <details>
                <summary class="min-h-12 cursor-pointer py-3 font-semibold">Pilih tanggal</summary>
                <div class="space-y-4 pb-2">
                    <div><label for="dari" class="label">Mulai tanggal</label><input id="dari" type="date" name="dari" value="{{ $filter['dari'] }}" class="input"></div>
                    <div><label for="sampai" class="label">Sampai tanggal</label><input id="sampai" type="date" name="sampai" value="{{ $filter['sampai'] }}" class="input">
                        @error('sampai') <p class="galat">{{ $message }}</p> @enderror</div>
                </div>
            </details>
            <button class="tombol-utama min-h-12 w-full">Cari sekarang</button>
            @if ($adaFilter)
                <a href="{{ route('riwayat.index') }}" class="block py-2 text-center font-semibold text-gas-700 hover:underline">Hapus pencarian dan filter</a>
            @endif
        </div>
    </form>

    <section class="mt-6" aria-labelledby="h-daftar">
        <h2 id="h-daftar" class="mb-2 text-lg font-bold">Daftar penjualan <span class="font-medium text-tanah-700">({{ $daftar->total() }})</span></h2>
        <div class="divide-y divide-tanah-100">
            @forelse ($daftar as $t)
                <a href="{{ route('riwayat.show', $t) }}" class="flex min-h-16 items-center justify-between gap-3 py-3">
                    <div class="min-w-0">
                        <p class="truncate font-bold {{ $t->dibatalkan ? 'text-tanah-700 line-through' : '' }}">{{ $t->nama_pembeli }}</p>
                        <p class="mt-0.5 text-tanah-700">{{ tgl($t->tanggal, 'd M Y') }} · {{ tgl($t->created_at, 'H.i') }}@if ($t->jatah) · Jatah {{ $t->jatah->kode }}@endif</p>
                    </div>
                    <span class="flex shrink-0 flex-col items-end gap-1">
                        <span class="font-bold tabular-nums">{{ $t->jumlah_tabung }} tabung</span>
                        @if ($t->dibatalkan)
                            <span class="lencana bg-red-100 text-red-800">Dibatalkan</span>
                        @else
                            <span class="lencana bg-gas-100 text-gas-800">Tersimpan</span>
                        @endif
                    </span>
                </a>
            @empty
                <div class="py-8 text-center">
                    <p class="font-semibold">Tidak ada penjualan yang cocok.</p>
                    <p class="mt-1 text-sm text-tanah-700">Coba kata kunci lain atau hapus filter tanggal.</p>
                </div>
            @endforelse
        </div>
        {{ $daftar->links() }}
    </section>
@endsection
