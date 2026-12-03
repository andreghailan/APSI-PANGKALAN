@props(['status'])
@php
    $kelas = match ($status) {
        'belum_diambil' => 'bg-amber-100 text-amber-800',
        'sebagian_diambil' => 'bg-amber-100 text-amber-800',
        'sudah_diambil' => 'bg-gas-100 text-gas-800',
        'dibatalkan' => 'bg-red-100 text-red-800',
        default => 'bg-tanah-100 text-tanah-700',
    };
    $label = $status === 'sebagian_diambil' ? 'Baru diambil sebagian' : (\App\Models\Jatah::LABEL[$status] ?? $status);
@endphp
<span {{ $attributes->merge(['class' => "lencana $kelas"]) }}>{{ $label }}</span>
