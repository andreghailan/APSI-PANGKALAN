@extends('layouts.app')
@section('judul', $jatah->kode.' · '.$jatah->nama_pemesan)
@section('isi')
    @php
        $teksTampil = preg_replace('/^Sisa jatah: (\d+) tabung$/m', 'Masih $1 tabung lagi', $teks);
        $teksTampil = str_replace(['Status:', 'Sebagian diambil'], ['Keterangan:', 'Baru diambil sebagian'], $teksTampil);
    @endphp
    <a href="{{ route('jatah.index') }}" class="text-sm font-semibold text-gas-700 hover:underline">&larr; Daftar jatah</a>

    <header class="mt-2 mb-5">
        <div class="flex flex-wrap items-center gap-2">
            <h1 class="text-2xl font-extrabold">{{ $jatah->nama_pemesan }}</h1>
            <x-status-jatah :status="$jatah->status" />
        </div>
        <p class="mt-1 text-sm text-tanah-700">{{ $jatah->kode }} · {{ tgl($jatah->tanggal, 'd M Y') }}</p>
    </header>

    @if ($jatah->bisa_diambil)
        <a href="{{ route('transaksi.create', ['jatah' => $jatah->id]) }}" class="tombol-utama mb-5 flex min-h-12 w-full">Catat penjualan dari jatah ini</a>
    @endif

    <section class="kartu p-5" aria-label="Jumlah tabung jatah">
        <x-progres-jatah :jatah="$jatah" />
        <dl class="mt-5 divide-y divide-tanah-100 text-sm">
            <div class="py-3">
                <dt class="font-semibold">Pengambil yang berhak</dt>
                <dd class="mt-1 font-bold">{{ $jatah->nama_pengambil }}</dd>
                <dd class="text-tanah-700">{{ $jatah->telepon_pengambil ?: 'Telepon belum dicatat' }}</dd>
            </div>
            <div class="py-3">
                <dt class="font-semibold">Pemesan</dt>
                <dd class="mt-1">{{ $jatah->nama_pemesan }}</dd>
                <dd class="text-tanah-700">{{ $jatah->telepon_pemesan ?: 'Telepon belum dicatat' }}</dd>
            </div>
            @if ($jatah->catatan)
                <div class="py-3"><dt class="font-semibold">Catatan</dt><dd class="mt-1 text-tanah-700">{{ $jatah->catatan }}</dd></div>
            @endif
        </dl>
    </section>

    <details class="mt-4 border-y border-tanah-200">
        <summary class="flex min-h-12 cursor-pointer items-center justify-between gap-3 py-3 font-semibold">Ringkasan untuk pelanggan</summary>
        <div class="pb-4">
            <p class="mb-3 text-sm text-tanah-700">Salin lalu tempel di WhatsApp, atau kirim langsung.</p>
            <pre class="max-h-72 overflow-auto whitespace-pre-wrap bg-tanah-50 p-3 font-sans leading-relaxed">{{ $teksTampil }}</pre>
            <div class="mt-3 flex flex-wrap gap-2">
                <x-salin :teks="$teksTampil" kelas="tombol-utama min-h-12" />
                @if ($wa = nomor_wa($jatah->telepon_pemesan))
                    <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode($teksTampil) }}" target="_blank" rel="noopener" class="tombol-sekunder min-h-12"><x-ikon nama="pesan" class="h-4 w-4" /> Buka WhatsApp</a>
                @endif
            </div>
        </div>
    </details>

    <details class="border-b border-tanah-200">
        <summary class="flex min-h-12 cursor-pointer items-center justify-between gap-3 py-3 font-semibold">Penjualan dari jatah ({{ $jatah->penjualan->count() }})</summary>
        <div class="divide-y divide-tanah-100 pb-2">
            @forelse ($jatah->penjualan as $p)
                <a href="{{ route('riwayat.show', $p) }}" class="flex min-h-14 items-center justify-between gap-3 py-2">
                    <span class="min-w-0">
                        <span class="block truncate font-semibold {{ $p->dibatalkan ? 'line-through text-tanah-700' : '' }}">{{ $p->nama_pembeli }}</span>
                        <span class="block text-xs text-tanah-700">{{ $p->kode }} · {{ tgl($p->tanggal, 'd M Y') }}@if ($p->dibatalkan) · dibatalkan @endif</span>
                    </span>
                    <span class="shrink-0 font-bold tabular-nums {{ $p->dibatalkan ? 'line-through text-tanah-700' : '' }}">{{ $p->jumlah_tabung }} tabung</span>
                </a>
            @empty
                <p class="py-3 text-tanah-700">Belum ada penjualan dari jatah ini.</p>
            @endforelse
        </div>
    </details>

    <details class="border-b border-tanah-200">
        <summary class="flex min-h-12 cursor-pointer items-center justify-between gap-3 py-3 font-semibold">Tindakan lain</summary>
        <div class="space-y-3 pb-4">
            @if ($jatah->status !== 'dibatalkan')
                <a href="{{ route('jatah.edit', $jatah) }}" class="tombol-sekunder flex min-h-12 w-full">Ubah Jatah</a>
            @endif
            @if ($jatah->status === 'dibatalkan')
                <form method="POST" action="{{ route('jatah.aktifkan', $jatah) }}">@csrf
                    <button class="tombol-sekunder min-h-12 w-full">Aktifkan kembali jatah ini</button>
                </form>
            @else
                <button type="button" x-data @click="$dispatch('buka-modal', 'batal-jatah')" class="tombol-sekunder min-h-12 w-full border-red-200 text-red-700 hover:bg-red-50">Batalkan jatah</button>
                @if ($jatah->jumlah_diambil > 0)<p class="text-tanah-700">Jatah yang sudah dipakai sebagian tidak bisa dibatalkan. Ubah jumlah jatah menjadi sebanyak yang sudah diambil untuk menutupnya.</p>@endif
            @endif
        </div>
    </details>

    <x-modal nama="batal-jatah" judul="Batalkan jatah ini?">
        <p class="text-[15px] text-tanah-700">Jatah {{ $jatah->kode }} a.n. {{ $jatah->nama_pemesan }} tidak akan muncul lagi di daftar jatah berjalan. Bisa diaktifkan kembali kapan saja.</p>
        <form method="POST" action="{{ route('jatah.batal', $jatah) }}" class="mt-4 space-y-4">@csrf
            <div><label for="alasan" class="label">Alasan <span class="font-normal text-tanah-700">(opsional)</span></label>
                <input id="alasan" name="alasan" maxlength="255" class="input" placeholder="mis. pelanggan tidak jadi mengambil"></div>
            <div class="grid grid-cols-2 gap-3">
                <button type="button" @click="buka = false" class="tombol-sekunder">Jangan</button>
                <button class="tombol-bahaya">Ya, batalkan</button>
            </div>
        </form>
    </x-modal>
@endsection
