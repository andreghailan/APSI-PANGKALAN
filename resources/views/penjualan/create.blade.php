@extends('layouts.app')
@section('judul', 'Jual')
@section('isi')
    <div class="mb-5">
        <h1 class="text-2xl font-extrabold">Catat Penjualan</h1>
        <p class="mt-1 text-tanah-700">Isi nama pembeli, jumlah tabung, lalu periksa sebelum menyimpan.</p>
    </div>
    @include('penjualan._form')
@endsection
