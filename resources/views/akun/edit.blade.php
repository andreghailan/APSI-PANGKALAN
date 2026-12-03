@extends('layouts.app')
@section('judul', 'Akun Saya')
@section('isi')
    <h1 class="mb-5 text-2xl font-extrabold">Akun Saya</h1>
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="kartu p-5">
            <h2 class="font-bold">Data akun</h2>
            <dl class="mt-3 divide-y divide-tanah-100 text-[15px]">
                <div class="flex justify-between gap-4 py-3"><dt class="text-tanah-700">Nama</dt><dd class="font-semibold">{{ auth()->user()->name }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-tanah-700">Email</dt><dd class="font-semibold">{{ auth()->user()->email }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-tanah-700">Jenis akun</dt><dd class="font-semibold">Pemilik / Pengelola</dd></div>
            </dl>
        </section>
        <section class="kartu p-5">
            <h2 class="font-bold">Ganti kata sandi</h2>
            <form method="POST" action="{{ route('akun.update') }}" class="mt-4 space-y-4" novalidate>
                @csrf @method('PUT')
                @foreach ([['password_lama', 'Kata sandi lama', 'current-password'], ['password', 'Kata sandi baru (minimal 8 karakter)', 'new-password'], ['password_confirmation', 'Ulangi kata sandi baru', 'new-password']] as [$n, $l, $ac])
                    <div>
                        <label for="{{ $n }}" class="label">{{ $l }}</label>
                        <input id="{{ $n }}" type="password" name="{{ $n }}" autocomplete="{{ $ac }}" required class="input @error($n) input-salah @enderror">
                        @error($n) <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                @endforeach
                <button class="tombol-utama w-full sm:w-auto">Simpan Kata Sandi</button>
            </form>
        </section>
    </div>
@endsection
