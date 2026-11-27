@extends('layouts.guest')
@section('judul', 'Sedang pemeliharaan')
@section('isi')
    <div class="text-center">
        <p class="text-5xl font-extrabold text-gas-600">503</p>
        <h2 class="mt-3 text-xl font-bold">Sedang pemeliharaan</h2>
        <p class="mt-2 text-tanah-700">Sistem sedang diperbarui. Silakan coba lagi sebentar lagi.</p>
        <a href="{{ url('/') }}" class="tombol-utama mt-6">Kembali ke Beranda</a>
    </div>
@endsection
