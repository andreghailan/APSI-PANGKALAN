@extends('layouts.app')
@section('judul', 'Catat Penjualan')
@section('isi')
    <div class="mb-6">
        <h1 class="judul-halaman">Catat Penjualan</h1>
        <p class="sub-halaman">Isi dari atas ke bawah, lalu tekan tombol hijau di bawah.</p>
    </div>
    @include('penjualan._form')
@endsection
