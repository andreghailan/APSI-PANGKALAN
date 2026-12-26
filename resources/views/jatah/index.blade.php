@extends('layouts.app')
@section('judul', 'Kelola Jatah')
@section('isi')
    @php
        $urlStatus = fn ($v) => route('jatah.index', array_filter(['q' => $filter['q'], 'tanggal' => $filter['tanggal'], 'status' => $v === 'berjalan' ? null : $v]));
        $adaFilter = $filter['q'] || $filter['tanggal'] || $filter['status'] !== 'berjalan';
    @endphp

    <div class="mb-6">
        <h1 class="judul-halaman">Jatah Gas</h1>
        <p class="sub-halaman">{{ $jumlahBerjalan }} jatah masih berjalan · masih {{ $sisaBerjalan }} tabung lagi</p>
    </div>

    <a href="{{ route('jatah.create') }}" class="tombol-utama mb-6 flex w-full min-h-[60px] text-xl"><x-ikon nama="tambah" class="h-6 w-6" /> Tambah Jatah</a>

    <form method="GET" action="{{ route('jatah.index') }}" class="kartu" x-data="{ tanggal: {{ $filter['tanggal'] ? 'true' : 'false' }} }" aria-label="Cari jatah">
        <input type="hidden" name="status" value="{{ $filter['status'] }}">
        <label for="q" class="label">Cari jatah</label>
        <div class="flex gap-2">
            <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Nama atau nomor HP" class="input">
            <button class="tombol-utama shrink-0 px-5" aria-label="Cari"><x-ikon nama="cari" class="h-6 w-6" /></button>
        </div>

        <div class="-mx-1 mt-4 flex flex-wrap gap-2 px-1" aria-label="Status jatah">
            @foreach (['berjalan' => 'Belum selesai', 'sudah_diambil' => 'Sudah diambil', 'dibatalkan' => 'Dibatalkan', 'semua' => 'Semua'] as $v => $l)
                <a href="{{ $urlStatus($v) }}" class="chip {{ $filter['status'] === $v ? 'chip-aktif' : '' }}">{{ $l }}</a>
            @endforeach
            @if (in_array($filter['status'], ['belum_diambil', 'sebagian_diambil']))
                <span class="chip chip-aktif">{{ \App\Models\Jatah::LABEL[$filter['status']] }}</span>
            @endif
            <button type="button" @click="tanggal = !tanggal" class="chip" :class="tanggal ? 'chip-aktif' : ''">Pilih tanggal</button>
        </div>
        <div x-show="tanggal" x-cloak class="mt-4">
            <label for="tanggal" class="label">Tanggal jatah</label>
            <input id="tanggal" type="date" name="tanggal" value="{{ $filter['tanggal'] }}" class="input">
            <button class="tombol-sekunder mt-3 w-full">Tampilkan</button>
        </div>
        @if ($adaFilter)
            <a href="{{ route('jatah.index') }}" class="mt-3 block py-2 text-center text-base font-bold text-gas-700">Hapus pencarian dan filter</a>
        @endif
    </form>

    <div class="mt-6 space-y-3">
        @forelse ($daftar as $j)
            <a href="{{ route('jatah.show', $j) }}" class="kartu block p-4 hover:shadow-md sm:p-5 {{ $j->status === 'dibatalkan' ? 'opacity-70' : '' }}">
                <p class="text-xl font-extrabold leading-snug">{{ $j->nama_pemesan }}</p>
                <p class="mt-1 text-sm font-semibold text-tanah-700">{{ $j->kode }} · {{ tgl($j->tanggal, 'd M Y') }}</p>
                <x-status-jatah :status="$j->status" class="mt-2" />
                <x-progres-jatah :jatah="$j" class="mt-4" />
            </a>
        @empty
            <div class="kartu py-10 text-center">
                <p class="text-lg font-bold">Tidak ada jatah yang cocok.</p>
                <p class="mt-1 text-base text-tanah-700">Ubah pencarian atau tambahkan jatah baru.</p>
            </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $daftar->links() }}</div>
@endsection
