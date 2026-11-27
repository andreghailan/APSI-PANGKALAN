@props(['status'])
@php
    $kelas = match ($status) {
        'belum_diambil' => 'bg-amber-100 text-amber-800',
        'sebagian_diambil' => 'bg-sky-100 text-sky-800',
        'sudah_diambil' => 'bg-gas-100 text-gas-800',
        default => 'bg-tanah-100 text-tanah-700',
    };
@endphp
<span {{ $attributes->merge(['class' => "lencana $kelas"]) }}>{{ \App\Models\Jatah::LABEL[$status] ?? $status }}</span>
