@extends('layouts.app')
@section('judul', $penjualan->kode)
@section('isi')
    <a href="{{ route('riwayat.index') }}" class="inline-flex min-h-[44px] items-center gap-1 text-base font-bold text-gas-700">&larr; Riwayat penjualan</a>

    <div class="mb-6">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="judul-halaman">{{ $penjualan->kode }}</h1>
            @if ($penjualan->dibatalkan)<span class="lencana bg-red-100 text-red-800">Dibatalkan</span>@else<span class="lencana bg-gas-100 text-gas-800">Aktif</span>@endif
        </div>
        <p class="sub-halaman">{{ tgl($penjualan->tanggal, 'l, d F Y') }}</p>
    </div>

    @if ($penjualan->dibatalkan)
        <div class="mb-6 rounded-3xl border-2 border-red-200 bg-red-50 p-5 text-red-900" role="status">
            <p class="text-lg font-bold">Transaksi ini dibatalkan pada {{ tgl($penjualan->dibatalkan_pada, 'd M Y, H.i') }}.</p>
            @if ($penjualan->alasan_batal)<p class="mt-1 text-base">Alasan: {{ $penjualan->alasan_batal }}</p>@endif
            <p class="mt-1 text-base">Tabung sudah dikembalikan ke stok dan tidak dihitung pada rekap.</p>
        </div>
    @endif

    <section class="kartu" aria-label="Rincian transaksi">
        <p class="text-base text-tanah-700">Nama pembeli</p>
        <p class="text-2xl font-extrabold">{{ $penjualan->nama_pembeli }}</p>
        <p class="mt-5 text-base text-tanah-700">Jumlah</p>
        <p class="text-6xl font-extrabold tabular-nums">{{ $penjualan->jumlah_tabung }} <span class="text-xl font-bold">tabung</span></p>
        <dl class="mt-5 space-y-3 border-t border-tanah-100 pt-4 text-lg">
            <div class="flex justify-between gap-4"><dt class="text-tanah-700">Harga per tabung</dt><dd class="font-bold">{{ rupiah($penjualan->harga_satuan) }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="font-bold">Total</dt><dd class="text-xl font-extrabold">{{ rupiah($penjualan->total_harga) }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-tanah-700">Catatan</dt><dd class="text-right font-semibold">{{ $penjualan->keterangan ?: '-' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-tanah-700">Jatah terkait</dt>
                <dd class="text-right font-semibold">
                    @if ($penjualan->jatah)
                        <a href="{{ route('jatah.show', $penjualan->jatah) }}" class="text-gas-700 underline">{{ $penjualan->jatah->kode }} · {{ $penjualan->jatah->nama_pemesan }}</a>
                        <span class="block text-[15px] font-normal text-tanah-700">Sisa jatah sekarang {{ $penjualan->jatah->sisa_jatah }} tabung</span>
                    @else - @endif
                </dd>
            </div>
        </dl>
    </section>

    @unless ($penjualan->dibatalkan)
        <div class="mt-5 grid grid-cols-2 gap-3">
            <a href="{{ route('riwayat.edit', $penjualan) }}" class="tombol-sekunder"><x-ikon nama="ubah" class="h-5 w-5" /> Perbaiki</a>
            <button type="button" x-data class="tombol-sekunder border-red-200 text-red-700 hover:bg-red-50" @click="$dispatch('buka-modal', 'batal')"><x-ikon nama="sampah" class="h-5 w-5" /> Batalkan</button>
        </div>
    @endunless

    <section class="kartu mt-6" aria-labelledby="h-stok">
        <h2 id="h-stok" class="judul-bagian">Perubahan jumlah stok</h2>
        <div class="divide-y divide-tanah-100">
            @forelse ($penjualan->mutasiStok->sortBy('id') as $m)
                <div class="flex items-start justify-between gap-3 py-3">
                    <div><p class="text-base font-bold">{{ $m->jenis_label }}</p><p class="text-[15px] text-tanah-700">{{ $m->keterangan }}</p><p class="text-sm text-tanah-700">{{ tgl($m->created_at, 'd M, H.i') }}</p></div>
                    <div class="shrink-0 text-right"><p class="text-xl font-extrabold tabular-nums {{ $m->jumlah < 0 ? 'text-red-700' : 'text-gas-700' }}">{{ $m->jumlah > 0 ? '+' : '' }}{{ $m->jumlah }}</p><p class="text-sm text-tanah-700">stok {{ $m->stok_sesudah }}</p></div>
                </div>
            @empty
                <p class="py-2 text-base text-tanah-700">Belum ada perubahan stok.</p>
            @endforelse
        </div>
    </section>

    @unless ($penjualan->dibatalkan)
        <x-modal nama="batal" judul="Batalkan transaksi ini?">
            <p class="text-base text-tanah-700">{{ $penjualan->jumlah_tabung }} tabung akan kembali ke stok @if ($penjualan->jatah)dan sisa jatah {{ $penjualan->jatah->nama_pemesan }} bertambah lagi @endif. Transaksi tetap tersimpan sebagai riwayat.</p>
            <form method="POST" action="{{ route('riwayat.batal', $penjualan) }}" class="mt-4 space-y-4">
                @csrf
                <div><label for="alasan" class="label">Alasan <span class="font-normal text-tanah-700">(boleh dikosongkan)</span></label>
                    <input id="alasan" name="alasan" maxlength="255" class="input" placeholder="mis. salah catat, pembeli batal"></div>
                <div class="grid grid-cols-2 gap-3">
                    <button type="button" @click="buka = false" class="tombol-sekunder">Jangan</button>
                    <button class="tombol-bahaya">Ya, batalkan</button>
                </div>
            </form>
        </x-modal>
    @endunless
@endsection
