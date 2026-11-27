@extends('layouts.guest')
@section('judul', 'Akses ditolak')
@section('isi')
    <div class="text-center">
        <p class="text-5xl font-extrabold text-gas-600">403</p>
        <h2 class="mt-3 text-xl font-bold">Akses ditolak</h2>
        <p class="mt-2 text-tanah-700">Anda tidak memiliki hak akses ke halaman ini.</p>
        <a href="{{ url('/') }}" class="tombol-utama mt-6">Kembali ke Beranda</a>
    </div>
@endsection
