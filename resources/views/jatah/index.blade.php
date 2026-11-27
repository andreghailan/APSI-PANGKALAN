@extends('layouts.app')
@section('judul', 'Kelola Jatah')
@section('isi')
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold">Jatah Pelanggan</h1>
            <p class="mt-1 text-tanah-700">{{ $jumlahBerjalan }} jatah belum selesai · total sisa {{ $sisaBerjalan }} tabung</p>
        </div>
        <a href="{{ route('jatah.create') }}" class="tombol-utama"><x-ikon nama="tambah" /> Tambah Jatah</a>
    </div>

    <form method="GET" action="{{ route('jatah.index') }}" class="kartu p-4 sm:p-5">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-[1fr_200px_170px_auto]">
            <div class="relative">
                <label for="q" class="sr-only">Cari pelanggan</label>
                <x-ikon nama="cari" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-tanah-700" />
                <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Cari nama pemesan, pengambil, atau nomor HP" class="input pl-11">
            </div>
            <div>
                <label for="status" class="sr-only">Status</label>
                <select id="status" name="status" class="input">
                    @foreach (['berjalan' => 'Belum selesai', 'semua' => 'Semua status', 'belum_diambil' => 'Belum diambil', 'sebagian_diambil' => 'Sebagian diambil', 'sudah_diambil' => 'Sudah diambil', 'dibatalkan' => 'Dibatalkan'] as $v => $l)
                        <option value="{{ $v }}" @selected($filter['status'] === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div><label for="tanggal" class="sr-only">Tanggal jatah</label><input id="tanggal" type="date" name="tanggal" value="{{ $filter['tanggal'] }}" class="input"></div>
            <button class="tombol-utama">Cari</button>
        </div>
        @if ($filter['q'] || $filter['tanggal'] || $filter['status'] !== 'berjalan')
            <p class="mt-3 text-sm"><a href="{{ route('jatah.index') }}" class="font-semibold text-gas-700 hover:underline">Hapus pencarian dan filter</a></p>
        @endif
    </form>

    <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2">
        @forelse ($daftar as $j)
            <article class="kartu flex min-w-0 flex-col p-5 {{ $j->status === 'dibatalkan' ? 'opacity-70' : '' }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <a href="{{ route('jatah.show', $j) }}" class="block truncate text-lg font-extrabold hover:underline">{{ $j->nama_pemesan }}</a>
                        <p class="text-xs text-tanah-700">{{ $j->kode }} · {{ tgl($j->tanggal, 'd M Y') }}</p>
                    </div>
                    <x-status-jatah :status="$j->status" />
                </div>

                <div class="mt-3 rounded-xl {{ $j->beda_orang ? 'bg-amber-50 ring-1 ring-amber-200' : 'bg-tanah-50' }} p-3 text-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-tanah-700">Yang berhak mengambil</p>
                    <p class="mt-0.5 font-bold">{{ $j->nama_pengambil }}@if ($j->beda_orang) <span class="font-medium text-amber-800">(bukan pemesan)</span>@endif</p>
                    @if ($j->telepon_pengambil ?: $j->telepon_pemesan)
                        <p class="mt-0.5 flex items-center gap-1 text-tanah-700"><x-ikon nama="telepon" class="h-3.5 w-3.5" /> {{ $j->telepon_pengambil ?: $j->telepon_pemesan }}</p>
                    @endif
                </div>

                <x-progres-jatah :jatah="$j" class="mt-4" />

                <div class="mt-4 flex flex-wrap gap-2 pt-1">
                    @if ($j->bisa_diambil)
                        <a href="{{ route('transaksi.create', ['jatah' => $j->id]) }}" class="tombol-utama tombol-kecil">Catat Pengambilan</a>
                    @endif
                    <x-salin :teks="$teks[$j->id]" />
                    <a href="{{ route('jatah.show', $j) }}" class="tombol-sekunder tombol-kecil">Detail</a>
                </div>
            </article>
        @empty
            <div class="kartu p-10 text-center md:col-span-2">
                <p class="font-semibold">Tidak ada jatah yang cocok.</p>
                <p class="mt-1 text-sm text-tanah-700">Ubah kata kunci atau status, atau tambahkan jatah baru.</p>
            </div>
        @endforelse
    </div>
    {{ $daftar->links() }}
@endsection
