@props(['status'])
@php
    $kelas = match ($status) {
        'terjadwal' => 'bg-gas-100 text-gas-800',
        'tertunda' => 'bg-amber-100 text-amber-800',
        'tiba' => 'bg-sky-100 text-sky-800',
        default => 'bg-tanah-100 text-tanah-700',
    };
@endphp
<span {{ $attributes->merge(['class' => "lencana $kelas"]) }}>{{ \App\Models\JadwalGas::LABEL[$status] ?? $status }}</span>
