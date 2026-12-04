@extends('layouts.app')
@section('judul', $jatah->kode.' · '.$jatah->nama_pemesan)
@section('isi')
    @php
        $teksTampil = preg_replace('/^Sisa jatah: (\d+) tabung$/m', 'Masih $1 tabung lagi', $teks);
        $teksTampil = str_replace(['Status:', 'Sebagian diambil'], ['Keterangan:', 'Baru diambil sebagian'], $teksTampil);
    @endphp
    <a href="{{ route('jatah.index') }}" class="inline-flex min-h-[44px] items-center gap-1 text-base font-bold text-gas-700">&larr; Daftar jatah</a>

    <header class="mb-6">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="judul-halaman">{{ $jatah->nama_pemesan }}</h1>
            <x-status-jatah :status="$jatah->status" />
        </div>
        <p class="sub-halaman">{{ $jatah->kode }} · {{ tgl($jatah->tanggal, 'd M Y') }}</p>
    </header>

    @if ($jatah->bisa_diambil)
        <a href="{{ route('transaksi.create', ['jatah' => $jatah->id]) }}" class="tombol-utama mb-6 flex min-h-[60px] w-full text-xl">Catat Pengambilan</a>
    @endif

    <section class="kartu" aria-label="Sisa jatah">
        <x-progres-jatah :jatah="$jatah" />
        <dl class="mt-5 space-y-4">
            <div class="rounded-2xl bg-gas-50 p-4">
                <dt class="text-base text-gas-900">Pengambil yang berhak</dt>
                <dd class="text-2xl font-extrabold text-gas-900">{{ $jatah->nama_pengambil }}</dd>
                <dd class="text-base text-tanah-700">{{ $jatah->telepon_pengambil ?: 'Telepon belum dicatat' }}</dd>
            </div>
            <div class="px-1">
                <dt class="text-base text-tanah-700">Pemesan</dt>
                <dd class="text-lg font-bold">{{ $jatah->nama_pemesan }}</dd>
                <dd class="text-base text-tanah-700">{{ $jatah->telepon_pemesan ?: 'Telepon belum dicatat' }}</dd>
            </div>
            @if ($jatah->catatan)
                <div class="px-1"><dt class="text-base text-tanah-700">Catatan</dt><dd class="text-lg font-semibold">{{ $jatah->catatan }}</dd></div>
            @endif
        </dl>
    </section>

    {{-- Tab terlihat: Ringkasan / Riwayat / Tindakan --}}
    <section class="mt-6" x-data="{ tab: 'ringkasan' }" aria-label="Lainnya">
        <div class="flex gap-1 rounded-2xl bg-tanah-100 p-1" role="tablist">
            <button type="button" role="tab" @click="tab = 'ringkasan'" :class="tab === 'ringkasan' ? 'tab-aktif' : ''" class="tab" :aria-selected="tab === 'ringkasan'">Kirim WA</button>
            <button type="button" role="tab" @click="tab = 'riwayat'" :class="tab === 'riwayat' ? 'tab-aktif' : ''" class="tab" :aria-selected="tab === 'riwayat'">Pengambilan ({{ $jatah->penjualan->count() }})</button>
            <button type="button" role="tab" @click="tab = 'tindakan'" :class="tab === 'tindakan' ? 'tab-aktif' : ''" class="tab" :aria-selected="tab === 'tindakan'">Atur</button>
        </div>

        <div x-show="tab === 'ringkasan'" class="kartu mt-4">
            <h2 class="judul-bagian">Ringkasan untuk pelanggan</h2>
            <p class="mb-3 text-base text-tanah-700">Salin lalu tempel di WhatsApp, atau kirim langsung.</p>
            <pre class="max-h-72 overflow-auto whitespace-pre-wrap rounded-2xl bg-tanah-50 p-4 font-sans text-base leading-relaxed">{{ $teksTampil }}</pre>
            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-salin :teks="$teks" kelas="tombol-utama" />
                @if ($wa = nomor_wa($jatah->telepon_pemesan))
                    <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode($teks) }}" target="_blank" rel="noopener" class="tombol-sekunder"><x-ikon nama="pesan" class="h-5 w-5" /> Buka WhatsApp</a>
                @endif
            </div>
        </div>

        <div x-show="tab === 'riwayat'" x-cloak class="kartu mt-4">
            <h2 class="judul-bagian">Riwayat pengambilan ({{ $jatah->penjualan->count() }})</h2>
            <div class="divide-y divide-tanah-100">
                @forelse ($jatah->penjualan as $p)
                    <a href="{{ route('riwayat.show', $p) }}" class="baris -mx-2">
                        <span class="min-w-0">
                            <span class="block truncate text-lg font-bold {{ $p->dibatalkan ? 'line-through text-tanah-700' : '' }}">{{ $p->nama_pembeli }}</span>
                            <span class="block text-sm text-tanah-700">{{ $p->kode }} · {{ tgl($p->tanggal, 'd M Y') }}@if ($p->dibatalkan) · dibatalkan @endif</span>
                        </span>
                        <span class="shrink-0 text-lg font-extrabold tabular-nums {{ $p->dibatalkan ? 'line-through text-tanah-700' : '' }}">{{ $p->jumlah_tabung }} tabung</span>
                    </a>
                @empty
                    <p class="py-2 text-base text-tanah-700">Belum ada pengambilan untuk jatah ini.</p>
                @endforelse
            </div>
        </div>

        <div x-show="tab === 'tindakan'" x-cloak class="kartu mt-4 space-y-3">
            <h2 class="judul-bagian">Tindakan lain</h2>
            @if ($jatah->status !== 'dibatalkan')
                <a href="{{ route('jatah.edit', $jatah) }}" class="tombol-sekunder flex w-full"><x-ikon nama="ubah" class="h-5 w-5" /> Ubah Jatah</a>
            @endif
            @if ($jatah->status === 'dibatalkan')
                <form method="POST" action="{{ route('jatah.aktifkan', $jatah) }}">@csrf
                    <button class="tombol-sekunder w-full">Aktifkan kembali jatah ini</button>
                </form>
            @else
                <button type="button" x-data @click="$dispatch('buka-modal', 'batal-jatah')" class="tombol-sekunder w-full border-red-200 text-red-700 hover:bg-red-50"><x-ikon nama="sampah" class="h-5 w-5" /> Batalkan jatah</button>
                @if ($jatah->jumlah_diambil > 0)<p class="text-base text-tanah-700">Jatah yang sudah diambil sebagian tidak bisa dibatalkan. Ubah jumlah jatah menjadi sebanyak yang sudah diambil untuk menutupnya.</p>@endif
            @endif
        </div>
    </section>

    <x-modal nama="batal-jatah" judul="Batalkan jatah ini?">
        <p class="text-base text-tanah-700">Jatah {{ $jatah->kode }} a.n. {{ $jatah->nama_pemesan }} tidak akan muncul lagi di daftar jatah berjalan. Bisa diaktifkan kembali kapan saja.</p>
        <form method="POST" action="{{ route('jatah.batal', $jatah) }}" class="mt-4 space-y-4">@csrf
            <div><label for="alasan" class="label">Alasan <span class="font-normal text-tanah-700">(boleh dikosongkan)</span></label>
                <input id="alasan" name="alasan" maxlength="255" class="input" placeholder="mis. pelanggan tidak jadi mengambil"></div>
            <div class="grid grid-cols-2 gap-3">
                <button type="button" @click="buka = false" class="tombol-sekunder">Jangan</button>
                <button class="tombol-bahaya">Ya, batalkan</button>
            </div>
        </form>
    </x-modal>
@endsection
