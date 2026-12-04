@extends('layouts.app')
@section('judul', 'Ubah '.$jatah->kode)
@section('isi')
    <div class="mb-6">
        <a href="{{ route('jatah.show', $jatah) }}" class="inline-flex min-h-[44px] items-center gap-1 text-base font-bold text-gas-700">&larr; Rincian jatah</a>
        <h1 class="judul-halaman">Ubah Jatah {{ $jatah->kode }}</h1>
    </div>
    @include('jatah._form')
@endsection
