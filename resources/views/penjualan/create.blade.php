@extends('layouts.app')
@section('judul', 'Catat Transaksi')
@section('isi')
    <div class="mb-5">
        <h1 class="text-2xl font-extrabold">Catat Transaksi</h1>
        <p class="mt-1 text-tanah-700">Stok berkurang otomatis. Jika ini pengambilan jatah, pilih jatahnya agar sisa jatah ikut diperbarui.</p>
    </div>
    @include('penjualan._form')
@endsection
