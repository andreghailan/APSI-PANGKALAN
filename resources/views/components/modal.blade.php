{{-- Modal sederhana berbasis Alpine. Buka dengan: $dispatch('buka-modal', 'nama') --}}
@props(['nama', 'judul'])
<div x-data="{ buka: false }" x-on:buka-modal.window="if ($event.detail === '{{ $nama }}') buka = true" x-on:keydown.escape.window="buka = false"
     x-show="buka" x-cloak class="fixed inset-0 z-50 flex items-end justify-center sm:items-center" role="dialog" aria-modal="true" aria-label="{{ $judul }}">
    <div class="absolute inset-0 bg-tanah-900/50" @click="buka = false" x-transition.opacity></div>
    <div class="relative max-h-[90vh] w-full overflow-y-auto rounded-t-[28px] bg-white p-6 pb-8 shadow-xl sm:max-w-md sm:rounded-3xl" x-transition>
        <div class="mb-4 flex items-start justify-between gap-4">
            <h2 class="text-2xl font-extrabold">{{ $judul }}</h2>
            <button type="button" @click="buka = false" class="-m-2 rounded-lg p-2 text-tanah-700 hover:bg-tanah-100" aria-label="Tutup"><x-ikon nama="tutup" /></button>
        </div>
        {{ $slot }}
    </div>
</div>
