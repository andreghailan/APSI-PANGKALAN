@extends('layouts.app')
@section('judul', 'Akun Saya')
@section('isi')
    <h1 class="judul-halaman mb-6">Akun Saya</h1>
    <div class="space-y-6">
        <section class="kartu">
            <h2 class="judul-bagian">Data akun</h2>
            <dl class="mt-3 divide-y divide-tanah-100 text-lg">
                <div class="flex justify-between gap-4 py-3"><dt class="text-tanah-700">Nama</dt><dd class="font-semibold">{{ auth()->user()->name }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-tanah-700">Email</dt><dd class="font-semibold">{{ auth()->user()->email }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-tanah-700">Peran</dt><dd class="font-semibold">Pemilik / Pengelola</dd></div>
            </dl>
        </section>
        <section class="kartu">
            <h2 class="judul-bagian">Ganti kata sandi</h2>
            <form method="POST" action="{{ route('akun.update') }}" class="mt-4 space-y-5" novalidate>
                @csrf @method('PUT')
                @foreach ([['password_lama', 'Kata sandi lama', 'current-password'], ['password', 'Kata sandi baru (minimal 8 karakter)', 'new-password'], ['password_confirmation', 'Ulangi kata sandi baru', 'new-password']] as [$n, $l, $ac])
                    <div>
                        <label for="{{ $n }}" class="label">{{ $l }}</label>
                        <input id="{{ $n }}" type="password" name="{{ $n }}" autocomplete="{{ $ac }}" required class="input @error($n) input-salah @enderror">
                        @error($n) <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                @endforeach
                <button class="tombol-utama w-full">Simpan Kata Sandi</button>
            </form>
        </section>
    </div>
@endsection
