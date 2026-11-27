@extends('layouts.app')
@section('judul', 'Tambah Jatah')
@section('isi')
    <div class="mb-5">
        <a href="{{ route('jatah.index') }}" class="text-sm font-semibold text-gas-700 hover:underline">&larr; Daftar jatah</a>
        <h1 class="mt-1 text-2xl font-extrabold">Tambah Jatah Pelanggan</h1>
    </div>
    @include('jatah._form', ['jatah' => null])
@endsection
