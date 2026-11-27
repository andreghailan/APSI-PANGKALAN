@extends('layouts.guest')
@section('judul', 'Masuk')
@section('isi')
    <h2 class="text-xl font-bold">Masuk ke sistem</h2>
    <p class="mt-1 text-sm text-tanah-700">Gunakan akun pemilik/pengelola untuk membuka data penjualan, stok, dan jatah.</p>

    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4" novalidate>
        @csrf
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   class="input @error('email') input-salah @enderror" placeholder="nama@pangkalan.test">
            @error('email') <p class="galat" role="alert">{{ $message }}</p> @enderror
        </div>
        <div x-data="{ lihat: false }">
            <label for="password" class="label">Kata sandi</label>
            <div class="relative">
                <input id="password" name="password" :type="lihat ? 'text' : 'password'" required autocomplete="current-password"
                       class="input pr-20 @error('password') input-salah @enderror">
                <button type="button" @click="lihat = !lihat" class="absolute inset-y-0 right-2 my-auto h-9 rounded-lg px-3 text-sm font-semibold text-gas-700 hover:bg-gas-50" x-text="lihat ? 'Sembunyi' : 'Lihat'">Lihat</button>
            </div>
            @error('password') <p class="galat" role="alert">{{ $message }}</p> @enderror
        </div>
        <label class="flex items-center gap-3 text-sm font-medium">
            <input type="checkbox" name="ingat" value="1" class="h-5 w-5 rounded border-tanah-300 text-gas-600 focus:ring-gas-200"> Ingat saya di HP ini
        </label>
        <button type="submit" class="tombol-utama w-full">Masuk</button>
    </form>

    <!-- @if (app()->environment('local'))
        <div class="mt-6 rounded-xl bg-tanah-100 p-4 text-sm text-tanah-700">
            <p class="font-semibold text-tanah-900">Akun contoh (hanya tampil di lingkungan lokal)</p>
            <p class="mt-1">Email <code class="rounded bg-white px-1.5 py-0.5 font-mono text-xs">abdulrahim@pangkalan.test</code></p>
            <p>Sandi <code class="rounded bg-white px-1.5 py-0.5 font-mono text-xs">pangkalan123</code></p>
        </div>
    @endif -->
@endsection
