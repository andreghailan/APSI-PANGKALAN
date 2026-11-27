@extends('layouts.app')
@section('judul', $jatah->kode.' · '.$jatah->nama_pemesan)
@section('isi')
    <a href="{{ route('jatah.index') }}" class="text-sm font-semibold text-gas-700 hover:underline">&larr; Daftar jatah</a>

    <div class="mt-2 mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-extrabold">{{ $jatah->nama_pemesan }}</h1>
                <x-status-jatah :status="$jatah->status" />
            </div>
            <p class="mt-1 text-tanah-700">{{ $jatah->kode }} · jatah tanggal {{ tgl($jatah->tanggal, 'l, d F Y') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($jatah->bisa_diambil)<a href="{{ route('transaksi.create', ['jatah' => $jatah->id]) }}" class="tombol-utama">Catat Pengambilan</a>@endif
            @if ($jatah->status !== 'dibatalkan')<a href="{{ route('jatah.edit', $jatah) }}" class="tombol-sekunder"><x-ikon nama="ubah" class="h-4 w-4" /> Ubah</a>@endif
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
        <div class="space-y-6 lg:col-span-3">
            <section class="kartu p-5">
                <x-progres-jatah :jatah="$jatah" />
                <dl class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="rounded-xl bg-tanah-50 p-4">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-tanah-700">Pemesan</dt>
                        <dd class="mt-1 font-bold">{{ $jatah->nama_pemesan }}</dd>
                        <dd class="text-sm text-tanah-700">{{ $jatah->telepon_pemesan ?: 'Telepon belum dicatat' }}</dd>
                    </div>
                    <div class="rounded-xl p-4 {{ $jatah->beda_orang ? 'bg-amber-50 ring-1 ring-amber-200' : 'bg-gas-50' }}">
                        <dt class="text-xs font-semibold uppercase tracking-wide {{ $jatah->beda_orang ? 'text-amber-800' : 'text-gas-800' }}">Yang berhak mengambil</dt>
                        <dd class="mt-1 font-bold">{{ $jatah->nama_pengambil }}</dd>
                        <dd class="text-sm text-tanah-700">{{ $jatah->telepon_pengambil ?: 'Telepon belum dicatat' }}</dd>
                    </div>
                </dl>
                @if ($jatah->catatan)<p class="mt-4 text-sm"><span class="font-semibold">Catatan:</span> {{ $jatah->catatan }}</p>@endif
            </section>

            <section aria-labelledby="h-pengambilan">
                <h2 id="h-pengambilan" class="mb-3 text-lg font-bold">Riwayat pengambilan</h2>
                <div class="kartu divide-y divide-tanah-100">
                    @forelse ($jatah->penjualan as $p)
                        <a href="{{ route('riwayat.show', $p) }}" class="flex items-center justify-between gap-3 p-4 hover:bg-tanah-50">
                            <div class="min-w-0">
                                <p class="font-semibold {{ $p->dibatalkan ? 'line-through text-tanah-700' : '' }}">{{ $p->nama_pembeli }}</p>
                                <p class="text-xs text-tanah-700">{{ $p->kode }} · {{ tgl($p->tanggal, 'D, d M Y') }}@if ($p->dibatalkan) · dibatalkan @endif</p>
                            </div>
                            <p class="shrink-0 font-bold tabular-nums {{ $p->dibatalkan ? 'line-through text-tanah-700' : '' }}">{{ $p->jumlah_tabung }} tabung</p>
                        </a>
                    @empty
                        <p class="p-6 text-center text-sm text-tanah-700">Belum ada pengambilan untuk jatah ini.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="space-y-6 lg:col-span-2">
            {{-- Ringkasan siap salin (FR-10) --}}
            <section class="kartu p-5" aria-labelledby="h-ringkasan">
                <h2 id="h-ringkasan" class="font-bold">Ringkasan untuk pelanggan</h2>
                <p class="mt-1 text-sm text-tanah-700">Salin lalu tempel di WhatsApp, atau kirim langsung.</p>
                <pre class="mt-3 max-h-72 overflow-auto whitespace-pre-wrap rounded-xl bg-tanah-50 p-4 font-sans text-sm leading-relaxed">{{ $teks }}</pre>
                <div class="mt-3 flex flex-wrap gap-2">
                    <x-salin :teks="$teks" kelas="tombol-utama tombol-kecil" />
                    @if ($wa = nomor_wa($jatah->telepon_pemesan))
                        <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode($teks) }}" target="_blank" rel="noopener" class="tombol-sekunder tombol-kecil"><x-ikon nama="pesan" class="h-4 w-4" /> Buka WhatsApp</a>
                    @endif
                </div>
            </section>

            <section class="kartu p-5">
                <h2 class="font-bold">Tindakan lain</h2>
                @if ($jatah->status === 'dibatalkan')
                    <form method="POST" action="{{ route('jatah.aktifkan', $jatah) }}" class="mt-3">@csrf
                        <button class="tombol-sekunder w-full">Aktifkan kembali jatah ini</button>
                    </form>
                @else
                    <button type="button" x-data @click="$dispatch('buka-modal', 'batal-jatah')" class="tombol-sekunder mt-3 w-full border-red-200 text-red-700 hover:bg-red-50">Batalkan jatah</button>
                    @if ($jatah->jumlah_diambil > 0)<p class="mt-2 text-xs text-tanah-700">Jatah yang sudah diambil sebagian tidak bisa dibatalkan. Ubah jumlah jatah menjadi sebanyak yang sudah diambil untuk menutupnya.</p>@endif
                @endif
            </section>
        </div>
    </div>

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
