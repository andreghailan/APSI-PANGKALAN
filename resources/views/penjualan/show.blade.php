@extends('layouts.app')
@section('judul', $penjualan->kode)
@section('isi')
    <a href="{{ route('riwayat.index') }}" class="text-sm font-semibold text-gas-700 hover:underline">&larr; Riwayat penjualan</a>

    <div class="mt-2 mb-5">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-extrabold">{{ $penjualan->kode }}</h1>
                @if ($penjualan->dibatalkan)<span class="lencana bg-red-100 text-red-800">Dibatalkan</span>@else<span class="lencana bg-gas-100 text-gas-800">Aktif</span>@endif
            </div>
            <p class="mt-1 text-tanah-700">{{ tgl($penjualan->tanggal, 'l, d F Y') }}</p>
        </div>
    </div>

    @unless ($penjualan->dibatalkan)
        <div class="mb-5 grid grid-cols-2 gap-3">
            <a href="{{ route('riwayat.edit', $penjualan) }}" class="tombol-sekunder min-h-12">Perbaiki</a>
            <button type="button" x-data class="tombol-sekunder min-h-12 border-red-200 text-red-700 hover:bg-red-50" @click="$dispatch('buka-modal', 'batal')">Batalkan</button>
        </div>
    @endunless

    @if ($penjualan->dibatalkan)
        <div class="mb-5 bg-red-50 p-4 text-red-900" role="status">
            <p class="font-bold">Penjualan ini dibatalkan pada {{ tgl($penjualan->dibatalkan_pada, 'd M Y, H.i') }}.</p>
            @if ($penjualan->alasan_batal)<p class="mt-1 text-sm">Alasan: {{ $penjualan->alasan_batal }}</p>@endif
            <p class="mt-1">Tabung sudah dikembalikan ke stok dan tidak dihitung pada ringkasan.</p>
        </div>
    @endif

    <section class="kartu p-5" aria-label="Rincian penjualan">
        <p class="text-sm font-medium text-tanah-700">Nama pembeli</p>
        <p class="text-xl font-bold">{{ $penjualan->nama_pembeli }}</p>
        <p class="mt-4 text-sm font-medium text-tanah-700">Jumlah</p>
        <p class="text-4xl font-extrabold tabular-nums">{{ $penjualan->jumlah_tabung }} <span class="text-base font-semibold">tabung</span></p>
        <div class="mt-4 border-t border-tanah-100 pt-3">
            <div class="flex justify-between gap-4 text-sm"><span class="text-tanah-700">Harga per tabung</span><span class="font-semibold">{{ rupiah($penjualan->harga_satuan) }}</span></div>
            <div class="mt-2 flex justify-between gap-4"><span class="font-semibold">Total</span><span class="font-extrabold">{{ rupiah($penjualan->total_harga) }}</span></div>
        </div>
    </section>

    <details class="mt-5 border-y border-tanah-200">
        <summary class="flex min-h-12 cursor-pointer items-center justify-between gap-3 py-3 font-semibold">Info lain</summary>
        <dl class="space-y-3 pb-4 text-sm">
            <div><dt class="font-semibold">Keterangan</dt><dd class="text-tanah-700">{{ $penjualan->keterangan ?: '-' }}</dd></div>
            <div>
                <dt class="font-semibold">Jatah terkait</dt>
                <dd class="text-tanah-700">
                    @if ($penjualan->jatah)
                        <a href="{{ route('jatah.show', $penjualan->jatah) }}" class="text-gas-700 hover:underline">{{ $penjualan->jatah->kode }} · {{ $penjualan->jatah->nama_pemesan }}</a>
                        <span class="block">Masih {{ $penjualan->jatah->sisa_jatah }} tabung lagi</span>
                    @else - @endif
                </dd>
            </div>
        </dl>
    </details>

    <details class="mt-3 border-b border-tanah-200">
        <summary class="flex min-h-12 cursor-pointer items-center justify-between gap-3 py-3 font-semibold">Perubahan jumlah stok</summary>
        <div class="divide-y divide-tanah-100 pb-2">
            @forelse ($penjualan->mutasiStok->sortBy('id') as $m)
                <div class="flex items-start justify-between gap-3 py-3 text-sm">
                    <div><p class="font-semibold">{{ $m->jenis_label }}</p><p class="text-tanah-700">{{ $m->keterangan }}</p><p class="text-xs text-tanah-700">{{ tgl($m->created_at, 'd M, H.i') }}</p></div>
                    <div class="shrink-0 text-right"><p class="font-extrabold tabular-nums {{ $m->jumlah < 0 ? 'text-red-700' : 'text-gas-700' }}">{{ $m->jumlah > 0 ? '+' : '' }}{{ $m->jumlah }}</p><p class="text-xs text-tanah-700">stok {{ $m->stok_sesudah }}</p></div>
                </div>
            @empty
                <p class="py-3 text-tanah-700">Belum ada perubahan jumlah stok.</p>
            @endforelse
        </div>
    </details>

    @unless ($penjualan->dibatalkan)
        <x-modal nama="batal" judul="Batalkan penjualan ini?">
            <p class="text-[15px] text-tanah-700">{{ $penjualan->jumlah_tabung }} tabung akan kembali ke stok @if ($penjualan->jatah)dan jumlah tabung yang masih bisa diambil oleh {{ $penjualan->jatah->nama_pemesan }} bertambah lagi @endif. Penjualan tetap tersimpan di daftar sebelumnya.</p>
            <form method="POST" action="{{ route('riwayat.batal', $penjualan) }}" class="mt-4 space-y-4">
                @csrf
                <div><label for="alasan" class="label">Alasan <span class="font-normal text-tanah-700">(opsional)</span></label>
                    <input id="alasan" name="alasan" maxlength="255" class="input" placeholder="mis. salah catat, pembeli batal"></div>
                <div class="grid grid-cols-2 gap-3">
                    <button type="button" @click="buka = false" class="tombol-sekunder">Jangan</button>
                    <button class="tombol-bahaya">Ya, batalkan</button>
                </div>
            </form>
        </x-modal>
    @endunless
@endsection
