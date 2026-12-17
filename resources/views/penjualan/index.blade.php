@extends('layouts.app')
@section('judul', 'Riwayat Penjualan')
@section('isi')
    @php
        $ringkasanHariIni = $rekapDari->isSameDay($rekapSampai) && $rekapDari->isToday();
        $ringkasan = $total;
        $urlStatus = fn ($v) => route('riwayat.index', array_filter(['q' => $filter['q'], 'status' => $v === 'semua' ? null : $v, 'dari' => $filter['dari'], 'sampai' => $filter['sampai']]));
    @endphp

    <div class="mb-6 flex items-start justify-between gap-3">
        <div>
            <h1 class="judul-halaman">Riwayat Penjualan</h1>
            <p class="sub-halaman">Lihat dan cari penjualan sebelumnya.</p>
        </div>
    </div>

    {{-- Rekap --}}
    <section class="kartu" x-data="{ tab: 'ringkas' }" aria-labelledby="h-rekap">
        <h2 id="h-rekap" class="mb-4 text-xl font-extrabold">{{ $ringkasanHariIni ? 'Ringkasan hari ini' : 'Ringkasan tanggal pilihan' }}</h2>
        @if (! $ringkasanHariIni)<p class="-mt-2 mb-3 text-sm text-tanah-700">{{ tgl($rekapDari, 'd M Y') }} – {{ tgl($rekapSampai, 'd M Y') }}</p>@endif
        <dl class="grid grid-cols-3 gap-3 text-center">
            <div class="rounded-2xl bg-tanah-50 py-4"><dd class="text-3xl font-extrabold tabular-nums">{{ $ringkasan['tabung'] }}</dd><dt class="text-sm text-tanah-700">tabung</dt></div>
            <div class="rounded-2xl bg-tanah-50 py-4"><dd class="text-3xl font-extrabold tabular-nums">{{ $ringkasan['transaksi'] }}</dd><dt class="text-sm text-tanah-700">transaksi</dt></div>
            <div class="rounded-2xl bg-tanah-50 py-4"><dd class="text-base font-extrabold leading-9">{{ rupiah($ringkasan['omzet']) }}</dd><dt class="text-sm text-tanah-700">uang masuk</dt></div>
        </dl>

        <div class="mt-5 flex gap-1 rounded-2xl bg-tanah-100 p-1" role="tablist">
            @foreach (['ringkas' => 'Ringkas', 'harian' => 'Per hari', 'mingguan' => 'Per minggu'] as $k => $l)
                <button type="button" role="tab" @click="tab = '{{ $k }}'" :aria-selected="tab === '{{ $k }}'" :class="tab === '{{ $k }}' ? 'tab-aktif' : ''" class="tab">{{ $l }}</button>
            @endforeach
        </div>
        <p x-show="tab === 'ringkas'" class="mt-4 text-base text-tanah-700">Pilih “Per hari” atau “Per minggu” untuk melihat rincian.</p>
        <div x-show="tab === 'harian'" x-cloak class="mt-3 max-h-72 divide-y divide-tanah-100 overflow-y-auto">
            @foreach ($harian as $h)
                <div class="flex items-center justify-between gap-3 py-3">
                    <span class="text-base font-bold">{{ tgl($h['tanggal'], 'D, d M') }}</span>
                    <span class="text-right text-[15px] text-tanah-700">{{ $h['tabung'] }} tabung · {{ rupiah($h['omzet']) }}</span>
                </div>
            @endforeach
        </div>
        <div x-show="tab === 'mingguan'" x-cloak class="mt-3 divide-y divide-tanah-100">
            @forelse ($mingguan as $m)
                <div class="flex items-center justify-between gap-3 py-3">
                    <span class="text-base font-bold">{{ tgl($m['mulai'], 'd M') }} – {{ tgl($m['akhir'], 'd M') }}</span>
                    <span class="text-right text-[15px] text-tanah-700">{{ $m['tabung'] }} tabung · {{ rupiah($m['omzet']) }}</span>
                </div>
            @empty
                <p class="py-4 text-base text-tanah-700">Tidak ada penjualan pada rentang ini.</p>
            @endforelse
        </div>
    </section>

    {{-- Cari: selalu terlihat --}}
    <form method="GET" action="{{ route('riwayat.index') }}" class="kartu mt-6" aria-label="Cari transaksi" x-data="{ tanggal: {{ ($filter['dari'] || $filter['sampai'] || $errors->has('sampai')) ? 'true' : 'false' }} }">
        <input type="hidden" name="status" value="{{ $filter['status'] }}">
        <label for="q" class="label">Cari penjualan</label>
        <div class="flex gap-2">
            <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Nama pembeli atau kode" class="input">
            <button class="tombol-utama shrink-0 px-5" aria-label="Cari"><x-ikon nama="cari" class="h-6 w-6" /></button>
        </div>

        <div class="mt-4 flex flex-wrap gap-2" aria-label="Status">
            @foreach (['semua' => 'Semua', 'aktif' => 'Aktif', 'dibatalkan' => 'Dibatalkan'] as $v => $l)
                <a href="{{ $urlStatus($v) }}" class="chip {{ $filter['status'] === $v ? 'chip-aktif' : '' }}">{{ $l }}</a>
            @endforeach
            <button type="button" @click="tanggal = !tanggal" class="chip" :class="tanggal ? 'chip-aktif' : ''">Pilih tanggal</button>
        </div>

        <div x-show="tanggal" x-cloak class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label for="dari" class="label">Dari tanggal</label><input id="dari" type="date" name="dari" value="{{ $filter['dari'] }}" class="input"></div>
            <div><label for="sampai" class="label">Sampai tanggal</label><input id="sampai" type="date" name="sampai" value="{{ $filter['sampai'] }}" class="input">
                @error('sampai') <p class="galat">{{ $message }}</p> @enderror</div>
            <button class="tombol-utama sm:col-span-2">Tampilkan</button>
        </div>
        @if ($adaFilter)
            <a href="{{ route('riwayat.index') }}" class="mt-3 block py-2 text-center text-base font-bold text-gas-700">Hapus pencarian dan filter</a>
        @endif
    </form>

    {{-- Daftar --}}
    <section class="mt-6" aria-labelledby="h-daftar">
        <h2 id="h-daftar" class="judul-bagian">Daftar penjualan <span class="text-base font-semibold text-tanah-700">({{ $daftar->total() }})</span></h2>
        <div class="space-y-3">
            @forelse ($daftar as $t)
                <a href="{{ route('riwayat.show', $t) }}" class="kartu flex items-center justify-between gap-3 p-4 hover:shadow-md sm:p-5">
                    <div class="min-w-0">
                        <p class="truncate text-lg font-extrabold {{ $t->dibatalkan ? 'text-tanah-700 line-through' : '' }}">{{ $t->nama_pembeli }}</p>
                        <p class="mt-0.5 text-[15px] text-tanah-700">{{ tgl($t->tanggal, 'd M Y') }} · {{ tgl($t->created_at, 'H.i') }}</p>
                        <div class="mt-1.5 flex flex-wrap gap-2">
                            @if ($t->dibatalkan)<span class="lencana bg-red-100 text-sm text-red-800">Dibatalkan</span>@endif
                            @if ($t->jatah && ! $t->dibatalkan)<span class="lencana bg-gas-50 text-sm text-gas-800">Jatah {{ $t->jatah->kode }}</span>@endif
                        </div>
                    </div>
                    <span class="shrink-0 text-right text-lg font-extrabold tabular-nums">{{ $t->jumlah_tabung }}<span class="block text-sm font-medium text-tanah-700">tabung</span></span>
                </a>
            @empty
                <div class="kartu py-10 text-center">
                    <p class="text-lg font-bold">Tidak ada penjualan yang cocok.</p>
                    <p class="mt-1 text-base text-tanah-700">Coba kata kunci lain atau hapus filter tanggal.</p>
                </div>
            @endforelse
        </div>
        <div class="mt-4">{{ $daftar->links() }}</div>
    </section>
@endsection
