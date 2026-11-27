@extends('layouts.app')
@section('judul', $penjualan->kode)
@section('isi')
    <a href="{{ route('riwayat.index') }}" class="text-sm font-semibold text-gas-700 hover:underline">&larr; Riwayat penjualan</a>

    <div class="mt-2 mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-extrabold">{{ $penjualan->kode }}</h1>
                @if ($penjualan->dibatalkan)<span class="lencana bg-red-100 text-red-800">Dibatalkan</span>@else<span class="lencana bg-gas-100 text-gas-800">Aktif</span>@endif
            </div>
            <p class="mt-1 text-tanah-700">{{ tgl($penjualan->tanggal, 'l, d F Y') }}</p>
        </div>
        @unless ($penjualan->dibatalkan)
            <div class="flex gap-2">
                <a href="{{ route('riwayat.edit', $penjualan) }}" class="tombol-sekunder"><x-ikon nama="ubah" class="h-4 w-4" /> Koreksi</a>
                <button type="button" x-data class="tombol-sekunder border-red-200 text-red-700 hover:bg-red-50" @click="$dispatch('buka-modal', 'batal')"><x-ikon nama="tutup" class="h-4 w-4" /> Batalkan</button>
            </div>
        @endunless
    </div>

    @if ($penjualan->dibatalkan)
        <div class="mb-5 rounded-2xl border border-red-200 bg-red-50 p-4 text-red-900">
            <p class="font-bold">Transaksi ini dibatalkan pada {{ tgl($penjualan->dibatalkan_pada, 'd M Y, H.i') }}.</p>
            @if ($penjualan->alasan_batal)<p class="mt-1 text-sm">Alasan: {{ $penjualan->alasan_batal }}</p>@endif
            <p class="mt-1 text-sm">Tabung sudah dikembalikan ke stok dan tidak dihitung pada rekap.</p>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
        <section class="kartu p-5 lg:col-span-3">
            <dl class="divide-y divide-tanah-100 text-[15px]">
                @foreach ([
                    'Nama pembeli' => $penjualan->nama_pembeli,
                    'Jumlah' => $penjualan->jumlah_tabung.' tabung',
                    'Harga per tabung' => rupiah($penjualan->harga_satuan),
                    'Total' => rupiah($penjualan->total_harga),
                    'Keterangan' => $penjualan->keterangan ?: '-',
                ] as $k => $v)
                    <div class="flex justify-between gap-4 py-3"><dt class="text-tanah-700">{{ $k }}</dt><dd class="text-right font-semibold">{{ $v }}</dd></div>
                @endforeach
                <div class="flex justify-between gap-4 py-3">
                    <dt class="text-tanah-700">Jatah terkait</dt>
                    <dd class="text-right font-semibold">
                        @if ($penjualan->jatah)
                            <a href="{{ route('jatah.show', $penjualan->jatah) }}" class="text-gas-700 hover:underline">{{ $penjualan->jatah->kode }} · {{ $penjualan->jatah->nama_pemesan }}</a>
                            <span class="block text-xs font-normal text-tanah-700">Sisa jatah sekarang {{ $penjualan->jatah->sisa_jatah }} tabung</span>
                        @else - @endif
                    </dd>
                </div>
            </dl>
        </section>

        <section class="lg:col-span-2" aria-labelledby="h-mutasi">
            <h2 id="h-mutasi" class="mb-3 text-lg font-bold">Pengaruh ke stok</h2>
            <div class="kartu divide-y divide-tanah-100">
                @forelse ($penjualan->mutasiStok->sortBy('id') as $m)
                    <div class="flex items-start justify-between gap-3 p-4 text-sm">
                        <div><p class="font-semibold">{{ $m->jenis_label }}</p><p class="text-tanah-700">{{ $m->keterangan }}</p><p class="text-xs text-tanah-700">{{ tgl($m->created_at, 'd M, H.i') }}</p></div>
                        <div class="shrink-0 text-right"><p class="font-extrabold tabular-nums {{ $m->jumlah < 0 ? 'text-red-700' : 'text-gas-700' }}">{{ $m->jumlah > 0 ? '+' : '' }}{{ $m->jumlah }}</p><p class="text-xs text-tanah-700">stok {{ $m->stok_sesudah }}</p></div>
                    </div>
                @empty
                    <p class="p-5 text-sm text-tanah-700">Belum ada mutasi stok.</p>
                @endforelse
            </div>
        </section>
    </div>

    @unless ($penjualan->dibatalkan)
        <x-modal nama="batal" judul="Batalkan transaksi ini?">
            <p class="text-[15px] text-tanah-700">{{ $penjualan->jumlah_tabung }} tabung akan kembali ke stok @if ($penjualan->jatah)dan sisa jatah {{ $penjualan->jatah->nama_pemesan }} bertambah lagi @endif. Transaksi tetap tersimpan sebagai riwayat.</p>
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
