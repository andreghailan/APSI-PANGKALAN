@extends('layouts.app')
@section('judul', 'Ubah jadwal kedatangan gas')
@section('isi')
    <a href="{{ route('stok.index') }}#jadwal" class="inline-flex min-h-[44px] items-center gap-1 text-base font-bold text-gas-700">&larr; Stok & Jadwal</a>
    <h1 class="judul-halaman mb-6">Ubah jadwal kedatangan gas</h1>
    <div class="kartu">
        @include('stok._jadwal-form')
    </div>
@endsection
