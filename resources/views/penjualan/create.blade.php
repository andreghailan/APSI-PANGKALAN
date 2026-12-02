@extends('layouts.app')
@section('judul', 'Catat Transaksi')
@section('isi')
    <div class="mb-5">
        <h1 class="text-2xl font-extrabold">Catat Transaksi</h1>
        <p class="mt-1 text-tanah-700">Isi nama pembeli dan jumlah tabung. Pilihan lainnya bisa dibuka bila diperlukan.</p>
    </div>
    @include('penjualan._form')
@endsection
