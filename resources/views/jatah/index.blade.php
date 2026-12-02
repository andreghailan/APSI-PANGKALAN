@extends('layouts.app')
@section('judul', 'Kelola Jatah')
@section('isi')
    <div class="mb-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold">Jatah Pelanggan</h1>
                <p class="mt-1 text-sm text-tanah-700">{{ $jumlahBerjalan }} belum selesai · sisa {{ $sisaBerjalan }} tabung</p>
            </div>
            <a href="{{ route('jatah.create') }}" class="tombol-utama min-h-12 shrink-0 px-4 text-base">Tambah Jatah</a>
        </div>
    </div>

    <form method="GET" action="{{ route('jatah.index') }}" x-data="{ filterBuka: {{ ($filter['tanggal'] || $filter['status'] !== 'berjalan') ? 'true' : 'false' }} }">
        <div class="flex gap-2">
            <div class="min-w-0 flex-1">
                <label for="q" class="sr-only">Cari nama atau nomor telepon</label>
                <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Cari nama atau nomor HP" class="input">
            </div>
            <button class="tombol-utama min-h-12 px-4">Cari</button>
        </div>
        <button type="button" class="mt-2 flex min-h-12 w-full items-center justify-between border-b border-tanah-200 py-2 text-left text-sm font-semibold"
                @click="filterBuka = !filterBuka" :aria-expanded="filterBuka">
            <span>Filter status dan tanggal</span>
            <span aria-hidden="true" x-text="filterBuka ? '−' : '+'"></span>
        </button>
        <div x-show="filterBuka" x-cloak class="space-y-4 py-4">
            <div>
                <label for="status" class="label">Status jatah</label>
                <select id="status" name="status" class="input">
                    @foreach (['berjalan' => 'Belum selesai', 'semua' => 'Semua status', 'belum_diambil' => 'Belum diambil', 'sebagian_diambil' => 'Sebagian diambil', 'sudah_diambil' => 'Sudah diambil', 'dibatalkan' => 'Dibatalkan'] as $v => $l)
                        <option value="{{ $v }}" @selected($filter['status'] === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tanggal" class="label">Tanggal jatah</label>
                <input id="tanggal" type="date" name="tanggal" value="{{ $filter['tanggal'] }}" class="input">
            </div>
            <button class="tombol-sekunder min-h-12 w-full">Terapkan filter</button>
        </div>
        @if ($filter['q'] || $filter['tanggal'] || $filter['status'] !== 'berjalan')
            <a href="{{ route('jatah.index') }}" class="mt-2 inline-block py-2 text-sm font-semibold text-gas-700 hover:underline">Hapus pencarian dan filter</a>
        @endif
    </form>

    <div class="mt-5 divide-y divide-tanah-100">
        @forelse ($daftar as $j)
            <a href="{{ route('jatah.show', $j) }}" class="flex min-h-16 items-center justify-between gap-3 py-3 {{ $j->status === 'dibatalkan' ? 'opacity-70' : '' }}">
                <span class="min-w-0">
                    <span class="block truncate font-bold">{{ $j->nama_pemesan }}</span>
                    <span class="block text-sm text-tanah-700">Sisa {{ $j->sisa_jatah }} dari {{ $j->jumlah_jatah }} tabung</span>
                </span>
                <x-status-jatah :status="$j->status" />
            </a>
        @empty
            <div class="py-8 text-center">
                <p class="font-semibold">Tidak ada jatah yang cocok.</p>
                <p class="mt-1 text-sm text-tanah-700">Ubah pencarian atau tambahkan jatah baru.</p>
            </div>
        @endforelse
    </div>
    {{ $daftar->links() }}
@endsection
