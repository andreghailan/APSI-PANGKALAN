@extends('layouts.guest')
@section('judul', 'Halaman tidak ditemukan')
@section('isi')
    <div class="text-center">
        <p class="text-5xl font-extrabold text-gas-600">404</p>
        <h2 class="mt-3 text-xl font-bold">Halaman tidak ditemukan</h2>
        <p class="mt-2 text-tanah-700">Alamat yang Anda buka tidak ada atau datanya sudah dihapus.</p>
        <a href="{{ url('/') }}" class="tombol-utama mt-6">Kembali ke Beranda</a>
    </div>
@endsection
