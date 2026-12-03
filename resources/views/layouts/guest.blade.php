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
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="admin-app min-h-screen bg-gas-900 bg-[radial-gradient(ellipse_at_top,_#16804e_0%,_#10432f_70%)]">
    <div class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-4 py-10">
        <div class="mb-6 text-center text-white">
            <span class="mx-auto mb-4 grid h-16 w-16 place-items-center rounded-2xl bg-white/15 ring-1 ring-white/30"><x-ikon nama="logo" class="h-9 w-9" /></span>
            <p class="text-sm font-medium text-gas-100">Sistem Penjualan & Stok Gas LPG 3 Kg</p>
            <h1 class="mt-1 text-2xl font-extrabold">{{ config('pangkalan.nama') }}</h1>
        </div>
        <div class="rounded-3xl bg-white p-6 shadow-2xl sm:p-8">
            @yield('isi')
        </div>
        <p class="mt-6 text-center text-xs text-gas-200">Khusus pemilik/pengelola pangkalan.</p>
    </div>
</body>
</html>
