@extends('layouts.app')
@section('judul', 'Perbaiki '.$penjualan->kode)
@section('isi')
    <div class="mb-6">
        <a href="{{ route('riwayat.show', $penjualan) }}" class="inline-flex min-h-[44px] items-center gap-1 text-base font-bold text-gas-700">&larr; Kembali ke rincian</a>
        <h1 class="judul-halaman">Perbaiki penjualan {{ $penjualan->kode }}</h1>
        <p class="sub-halaman">Periksa nama pembeli dan jumlah tabung. Stok dan sisa jatah menyesuaikan otomatis.</p>
    </div>
    @include('penjualan._form', ['hargaDefault' => $penjualan->harga_satuan])
@endsection
