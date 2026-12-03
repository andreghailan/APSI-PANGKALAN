@props(['jatah'])
@php $persen = $jatah->jumlah_jatah > 0 ? round($jatah->jumlah_diambil / $jatah->jumlah_jatah * 100) : 0; @endphp
<div {{ $attributes }}>
    <div class="flex items-baseline justify-between text-sm">
        <span class="text-tanah-700">Sudah diambil <strong class="text-tanah-900">{{ $jatah->jumlah_diambil }}</strong> dari {{ $jatah->jumlah_jatah }} tabung</span>
        <span class="font-semibold {{ $jatah->sisa_jatah > 0 && $jatah->status !== 'dibatalkan' ? 'text-amber-700' : 'text-tanah-700' }}">Masih {{ $jatah->sisa_jatah }} tabung lagi</span>
    </div>
    <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-tanah-100" role="progressbar" aria-valuenow="{{ $persen }}" aria-valuemin="0" aria-valuemax="100">
        <div class="h-full rounded-full {{ $jatah->status === 'sudah_diambil' ? 'bg-gas-500' : ($jatah->status === 'dibatalkan' ? 'bg-red-500' : 'bg-amber-500') }}" style="width: {{ $persen }}%"></div>
    </div>
</div>
