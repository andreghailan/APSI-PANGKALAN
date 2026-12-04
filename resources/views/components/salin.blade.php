{{-- Tombol salin teks ke clipboard. Dipakai untuk ringkasan jatah/jadwal siap kirim lewat WhatsApp (FR-10). --}}
@props(['teks', 'label' => 'Salin Ringkasan', 'kelas' => 'tombol-sekunder'])
<button type="button"
        x-data="{ ok: false, async salin() {
            const t = @js($teks);
            try { await navigator.clipboard.writeText(t); }
            catch (e) { const a = document.createElement('textarea'); a.value = t; document.body.appendChild(a); a.select(); document.execCommand('copy'); a.remove(); }
            this.ok = true; setTimeout(() => this.ok = false, 2200);
        } }"
        @click="salin()"
        {{ $attributes->merge(['class' => $kelas]) }}>
    <template x-if="!ok"><span class="inline-flex items-center gap-1.5"><x-ikon nama="salin" class="h-5 w-5" />{{ $label }}</span></template>
    <template x-if="ok"><span class="inline-flex items-center gap-1.5 text-gas-700"><x-ikon nama="centang" class="h-5 w-5" />Tersalin</span></template>
</button>
