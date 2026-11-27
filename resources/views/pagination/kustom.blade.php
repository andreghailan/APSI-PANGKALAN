@if ($paginator->hasPages())
    <nav class="mt-5 flex items-center justify-between gap-3" role="navigation" aria-label="Halaman">
        @if ($paginator->onFirstPage())
            <span class="tombol-sekunder tombol-kecil pointer-events-none opacity-40">&larr; Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="tombol-sekunder tombol-kecil">&larr; Sebelumnya</a>
        @endif

        <p class="text-center text-sm text-tanah-700">
            Halaman <strong>{{ $paginator->currentPage() }}</strong>@if (method_exists($paginator, 'lastPage')) dari {{ $paginator->lastPage() }}@endif
            @if (method_exists($paginator, 'total'))<span class="hidden sm:inline"> · {{ $paginator->total() }} data</span>@endif
        </p>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="tombol-sekunder tombol-kecil">Berikutnya &rarr;</a>
        @else
            <span class="tombol-sekunder tombol-kecil pointer-events-none opacity-40">Berikutnya &rarr;</span>
        @endif
    </nav>
@endif
