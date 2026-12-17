<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#16804e">
    <title>@yield('judul', 'Masuk') · {{ config('pangkalan.nama') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') . '?v=' . filemtime(public_path('css/app.css')) }}">
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
</head>
<body class="min-h-screen bg-tanah-50">
    {{-- Kepala hijau melengkung + hiasan --}}
    <div class="relative overflow-hidden bg-gradient-to-br from-gas-600 via-gas-700 to-teal-800 pb-28 pt-12 text-white sm:pb-32 sm:pt-16">
        <span class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-white/10"></span>
        <span class="pointer-events-none absolute -left-10 top-24 h-32 w-32 rounded-full bg-amber-300/20"></span>
        <span class="pointer-events-none absolute bottom-6 right-10 h-20 w-20 rounded-full bg-sky-300/20"></span>
        <div class="relative mx-auto max-w-md px-6 text-center">
            <span class="mx-auto mb-5 grid h-20 w-20 place-items-center rounded-3xl bg-white shadow-lg ring-4 ring-white/30"><x-ikon nama="logo" class="h-12 w-12" /></span>
            <p class="text-base font-semibold text-gas-100">Sistem Penjualan &amp; Stok Gas LPG 3 Kg</p>
            <h1 class="mt-1 text-3xl font-extrabold leading-tight">{{ config('pangkalan.nama') }}</h1>
        </div>
    </div>

    <div class="relative mx-auto -mt-20 max-w-md px-5 pb-10">
        <div class="rounded-[28px] border border-tanah-200 bg-white p-6 shadow-xl sm:p-8">
            @yield('isi')
        </div>
        <p class="mt-6 text-center text-sm text-tanah-700">Khusus pemilik/pengelola pangkalan.</p>
    </div>
</body>
</html>
