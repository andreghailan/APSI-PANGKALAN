<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#16804e">
    <title>@yield('judul', 'Cek Jatah Gas') · {{ config('pangkalan.nama') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen">
    <header class="border-b border-tanah-200 bg-white">
        <div class="mx-auto flex max-w-3xl items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route('publik') }}" class="flex items-center gap-2.5">
                <span class="grid h-9 w-9 place-items-center rounded-lg bg-gas-50 ring-1 ring-gas-200"><x-ikon nama="logo" class="h-5 w-5" /></span>
                <span class="text-[15px] font-extrabold leading-tight">{{ config('pangkalan.nama') }}</span>
            </a>
            @auth
                <a href="{{ route('beranda') }}" class="tombol-sekunder tombol-kecil">Ke Beranda Pemilik</a>
            @else
                <a href="{{ route('login') }}" class="tombol-sekunder tombol-kecil">Masuk Pemilik</a>
            @endauth
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 pb-12">
        @yield('isi')
    </main>

    <footer class="border-t border-tanah-200 bg-white">
        <div class="mx-auto max-w-3xl px-4 py-6 text-center text-sm text-tanah-700">
            <p class="font-semibold text-tanah-900">{{ config('pangkalan.nama') }} · Gas LPG 3 Kg</p>
            @if (config('pangkalan.alamat'))<p class="mt-1">{{ config('pangkalan.alamat') }}</p>@endif
            <p class="mt-1">Info pada halaman ini berasal dari catatan pangkalan dan bisa berubah.</p>
        </div>
    </footer>
</body>
</html>
