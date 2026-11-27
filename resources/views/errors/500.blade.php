@extends('layouts.guest')
@section('judul', 'Terjadi kesalahan')
@section('isi')
    <div class="text-center">
        <p class="text-5xl font-extrabold text-gas-600">500</p>
        <h2 class="mt-3 text-xl font-bold">Terjadi kesalahan</h2>
        <p class="mt-2 text-tanah-700">Maaf, ada gangguan pada sistem. Data Anda aman. Coba ulangi beberapa saat lagi.</p>
        <a href="{{ url('/') }}" class="tombol-utama mt-6">Kembali ke Beranda</a>
    </div>
@endsection
