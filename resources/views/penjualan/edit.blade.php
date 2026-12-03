@extends('layouts.app')
@section('judul', 'Perbaiki '.$penjualan->kode)
@section('isi')
    <div class="mb-5">
        <a href="{{ route('riwayat.show', $penjualan) }}" class="text-sm font-semibold text-gas-700 hover:underline">&larr; Kembali ke rincian penjualan</a>
        <h1 class="mt-1 text-2xl font-extrabold">Perbaiki penjualan {{ $penjualan->kode }}</h1>
        <p class="mt-1 text-tanah-700">Periksa nama pembeli dan jumlah tabung. Jumlah stok dan sisa tabung pada jatah ikut berubah otomatis.</p>
    </div>
    @include('penjualan._form', ['hargaDefault' => $penjualan->harga_satuan])
@endsection
