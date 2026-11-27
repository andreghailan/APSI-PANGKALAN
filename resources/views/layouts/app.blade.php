<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#16804e">
    <title>@yield('judul', 'Beranda') · {{ config('pangkalan.nama') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
</head>
@php
    $menu = [
        ['rute' => 'beranda', 'pola' => 'beranda', 'label' => 'Beranda', 'ikon' => 'beranda'],
        ['rute' => 'riwayat.index', 'pola' => 'riwayat.*', 'label' => 'Riwayat', 'ikon' => 'riwayat'],
        ['rute' => 'transaksi.create', 'pola' => 'transaksi.*', 'label' => 'Catat', 'ikon' => 'tambah', 'utama' => true],
        ['rute' => 'jatah.index', 'pola' => 'jatah.*', 'label' => 'Jatah', 'ikon' => 'jatah'],
        ['rute' => 'stok.index', 'pola' => ['stok.*', 'jadwal.*'], 'label' => 'Stok & Jadwal', 'labelPendek' => 'Stok', 'ikon' => 'stok'],
    ];
@endphp
<body class="min-h-screen">
    {{-- Sidebar desktop --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col border-r border-tanah-200 bg-white lg:flex">
        <a href="{{ route('beranda') }}" class="flex items-center gap-3 border-b border-tanah-100 px-5 py-5">
            <span class="grid h-11 w-11 place-items-center rounded-xl bg-gas-50 ring-1 ring-gas-200"><x-ikon nama="logo" class="h-6 w-6" /></span>
            <span class="leading-tight"><span class="block text-xs font-medium text-tanah-700">Gas LPG 3 Kg</span><span class="block text-base font-extrabold">{{ config('pangkalan.nama') }}</span></span>
        </a>
        <nav class="flex-1 space-y-1 p-3" aria-label="Menu utama">
            @foreach ($menu as $m)
                @php $aktif = request()->routeIs($m['pola']); @endphp
                <a href="{{ route($m['rute']) }}" @class(['flex items-center gap-3 rounded-xl px-4 py-3 text-[15px] font-semibold transition', 'bg-gas-600 text-white shadow-sm' => $aktif && ($m['utama'] ?? false), 'bg-gas-50 text-gas-800' => $aktif && ! ($m['utama'] ?? false), 'text-tanah-700 hover:bg-tanah-100' => ! $aktif]) @if($aktif) aria-current="page" @endif>
                    <x-ikon :nama="$m['ikon']" /> {{ $m['label'] === 'Catat' ? 'Catat Transaksi' : $m['label'] }}
                </a>
            @endforeach
        </nav>
        <div class="border-t border-tanah-100 p-3">
            <a href="{{ route('akun.edit') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold text-tanah-700 hover:bg-tanah-100"><x-ikon nama="akun" /> <span class="truncate">{{ auth()->user()->name }}</span></a>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="flex w-full items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold text-tanah-700 hover:bg-tanah-100"><x-ikon nama="keluar" /> Keluar</button>
            </form>
        </div>
    </aside>

    {{-- Bilah atas mobile --}}
    <header class="sticky top-0 z-20 border-b border-tanah-200 bg-white/95 backdrop-blur lg:hidden">
        <div class="mx-auto flex max-w-3xl items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route('beranda') }}" class="flex items-center gap-2.5">
                <span class="grid h-9 w-9 place-items-center rounded-lg bg-gas-50 ring-1 ring-gas-200"><x-ikon nama="logo" class="h-5 w-5" /></span>
                <span class="text-[15px] font-extrabold leading-tight">{{ config('pangkalan.nama') }}</span>
            </a>
            <div class="flex items-center gap-1">
                <a href="{{ route('akun.edit') }}" class="rounded-lg p-2 text-tanah-700 hover:bg-tanah-100" aria-label="Akun"><x-ikon nama="akun" /></a>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="rounded-lg p-2 text-tanah-700 hover:bg-tanah-100" aria-label="Keluar"><x-ikon nama="keluar" /></button>
                </form>
            </div>
        </div>
    </header>

    <main class="px-4 pb-28 pt-5 lg:ml-64 lg:px-8 lg:pb-10 lg:pt-8">
        <div class="mx-auto max-w-5xl">
            @if (session('sukses'))
                <div x-data="{ t: true }" x-show="t" x-init="setTimeout(() => t = false, 9000)" x-transition class="mb-5 flex items-start gap-3 rounded-2xl border border-gas-200 bg-gas-50 p-4 text-gas-900" role="status">
                    <x-ikon nama="centang" class="mt-0.5 h-6 w-6 shrink-0 text-gas-600" />
                    <p class="flex-1 text-[15px] font-medium">{{ session('sukses') }}</p>
                    <button type="button" @click="t = false" class="-m-1 rounded p-1 text-gas-700" aria-label="Tutup"><x-ikon nama="tutup" class="h-4 w-4" /></button>
                </div>
            @endif
            @if ($errors->has('aturan'))
                <div class="mb-5 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-red-900" role="alert">
                    <x-ikon nama="awas" class="mt-0.5 h-6 w-6 shrink-0 text-red-600" />
                    <p class="text-[15px] font-medium">{{ $errors->first('aturan') }}</p>
                </div>
            @endif

            @yield('isi')
        </div>
    </main>

    {{-- Navigasi bawah mobile --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-tanah-200 bg-white pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Menu utama">
        <ul class="mx-auto grid max-w-3xl grid-cols-5 items-end px-2">
            @foreach ($menu as $m)
                @php $aktif = request()->routeIs($m['pola']); @endphp
                <li>
                    @if ($m['utama'] ?? false)
                        <a href="{{ route($m['rute']) }}" class="-mt-5 flex flex-col items-center gap-1 pb-2" @if($aktif) aria-current="page" @endif>
                            <span class="grid h-14 w-14 place-items-center rounded-full border border-gas-200 bg-gas-50 shadow-lg ring-4 ring-white"><x-ikon nama="tambah" class="h-7 w-7" /></span>
                            <span class="text-[11px] font-bold {{ $aktif ? 'text-gas-700' : 'text-tanah-700' }}">{{ $m['label'] }}</span>
                        </a>
                    @else
                        <a href="{{ route($m['rute']) }}" class="flex flex-col items-center gap-1 py-2.5 {{ $aktif ? 'text-gas-700' : 'text-tanah-700' }}" @if($aktif) aria-current="page" @endif>
                            <x-ikon :nama="$m['ikon']" class="h-6 w-6" />
                            <span class="text-[11px] font-bold">{{ $m['labelPendek'] ?? $m['label'] }}</span>
                        </a>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>

    @stack('scripts')
</body>
</html>
