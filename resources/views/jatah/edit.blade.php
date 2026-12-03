@extends('layouts.app')
@section('judul', 'Ubah '.$jatah->kode)
@section('isi')
    <div class="mb-5">
        <a href="{{ route('jatah.show', $jatah) }}" class="text-sm font-semibold text-gas-700 hover:underline">&larr; Rincian jatah</a>
        <h1 class="mt-1 text-2xl font-extrabold">Ubah jatah {{ $jatah->kode }}</h1>
    </div>
    @include('jatah._form')
@endsection
