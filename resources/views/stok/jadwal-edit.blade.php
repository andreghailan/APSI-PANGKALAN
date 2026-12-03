@extends('layouts.app')
@section('judul', 'Ubah jadwal kedatangan gas')
@section('isi')
    <a href="{{ route('stok.index') }}#jadwal" class="text-sm font-semibold text-gas-700 hover:underline">&larr; Kembali ke stok dan jadwal</a>
    <h1 class="mt-1 mb-5 text-2xl font-extrabold">Ubah jadwal kedatangan gas</h1>
    <div class="kartu max-w-2xl p-5 sm:p-6">
        @include('stok._jadwal-form')
    </div>
@endsection
