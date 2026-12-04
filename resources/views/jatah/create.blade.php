@extends('layouts.app')
@section('judul', 'Tambah Jatah Gas')
@section('isi')
    <div class="mb-6">
        <a href="{{ route('jatah.index') }}" class="inline-flex min-h-[44px] items-center gap-1 text-base font-bold text-gas-700">&larr; Daftar jatah</a>
        <h1 class="judul-halaman">Catat Jatah Gas</h1>
        <p class="sub-halaman">Catat siapa yang memesan dan siapa yang akan mengambil gas.</p>
    </div>
    @include('jatah._form', ['jatah' => null])
@endsection
