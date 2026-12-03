@props(['status'])
@php
    $kelas = match ($status) {
        'terjadwal' => 'bg-gas-100 text-gas-800',
        'tertunda' => 'bg-amber-100 text-amber-800',
        'tiba' => 'bg-gas-100 text-gas-800',
        'dibatalkan' => 'bg-red-100 text-red-800',
        default => 'bg-tanah-100 text-tanah-700',
    };
    $label = $status === 'terjadwal' ? 'Akan datang' : (\App\Models\JadwalGas::LABEL[$status] ?? $status);
@endphp
<span {{ $attributes->merge(['class' => "lencana $kelas"]) }}>{{ $label }}</span>
