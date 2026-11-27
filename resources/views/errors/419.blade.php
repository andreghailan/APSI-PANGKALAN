@extends('layouts.guest')
@section('judul', 'Sesi habis')
@section('isi')
    <div class="text-center">
        <p class="text-5xl font-extrabold text-gas-600">419</p>
        <h2 class="mt-3 text-xl font-bold">Sesi habis</h2>
        <p class="mt-2 text-tanah-700">Halaman sudah terlalu lama terbuka. Muat ulang halaman, lalu coba lagi.</p>
        <a href="{{ url('/') }}" class="tombol-utama mt-6">Kembali ke Beranda</a>
    </div>
@endsection
