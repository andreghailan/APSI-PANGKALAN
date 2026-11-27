{{--
    Formulir transaksi bersama untuk Catat (UC-01) dan Koreksi (FR-06).
    Variabel: $penjualan (null saat baru), $jatah (array pilihan), $stok, $hargaDefault, $jatahDipilih
--}}
@php
    $edit = isset($penjualan) && $penjualan;
    $awal = [
        'tanggal' => old('tanggal', $edit ? $penjualan->tanggal->toDateString() : today()->toDateString()),
        'nama' => old('nama_pembeli', $edit ? $penjualan->nama_pembeli : ''),
        'jumlah' => old('jumlah_tabung', $edit ? $penjualan->jumlah_tabung : 1),
        'harga' => (int) preg_replace('/\D+/', '', (string) old('harga_satuan', $edit ? $penjualan->harga_satuan : ($hargaDefault ?? 0))),
        'jatahId' => old('jatah_id', $edit ? $penjualan->jatah_id : ($jatahDipilih ?? '')),
        'ket' => old('keterangan', $edit ? $penjualan->keterangan : ''),
        'konfirmasi' => (bool) old('konfirmasi_pengambil'),
    ];
@endphp

<form method="POST" action="{{ $edit ? route('riwayat.update', $penjualan) : route('transaksi.store') }}" novalidate
      x-data="formTransaksi(@js($awal), @js($jatah), {{ (int) $stok }}, {{ $edit ? 'true' : 'false' }})" x-ref="form" @submit.prevent="periksa()">
    @csrf
    @if ($edit) @method('PUT') @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
        <div class="space-y-5 lg:col-span-3">
            {{-- Jatah (opsional) --}}
            <div class="kartu p-5">
                <label for="jatah_id" class="label">Pengambilan jatah pelanggan? <span class="font-normal text-tanah-700">(opsional)</span></label>
                <select id="jatah_id" name="jatah_id" x-model="jatahId" @change="pilihJatah()" class="input @error('jatah_id') input-salah @enderror">
                    <option value="">Bukan jatah — penjualan biasa</option>
                    @foreach ($jatah as $j)
                        <option value="{{ $j['id'] }}">{{ $j['pemesan'] }}@if ($j['beda']) (diambil {{ $j['pengambil'] }})@endif — sisa {{ $j['sisa'] }} tabung · {{ $j['kode'] }}</option>
                    @endforeach
                </select>
                @error('jatah_id') <p class="galat" role="alert">{{ $message }}</p> @enderror

                <template x-if="j">
                    <div class="mt-4 rounded-xl border-2 border-gas-300 bg-gas-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gas-800">Yang berhak mengambil</p>
                        <p class="mt-0.5 text-2xl font-extrabold text-gas-900" x-text="j.pengambil"></p>
                        <p class="mt-1 text-sm text-gas-900" x-show="j.telepon_pengambil" x-text="'Telepon: ' + j.telepon_pengambil"></p>
                        <dl class="mt-3 grid grid-cols-2 gap-2 text-center text-sm">
                            <div class="col-span-2 rounded-lg bg-white p-2"><dt class="text-xs text-tanah-700">Pemesan</dt><dd class="font-bold" x-text="j.pemesan"></dd></div>
                            <div class="rounded-lg bg-white p-2"><dt class="text-xs text-tanah-700">Jatah</dt><dd class="font-bold" x-text="j.jumlah + ' tbg'"></dd></div>
                            <div class="rounded-lg bg-white p-2"><dt class="text-xs text-tanah-700">Sisa</dt><dd class="font-bold text-amber-700" x-text="j.sisa + ' tbg'"></dd></div>
                        </dl>
                        <p class="mt-2 text-sm text-gas-900" x-show="j.catatan" x-text="'Catatan: ' + j.catatan"></p>
                        <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800" x-show="j.beda">
                            <x-ikon nama="awas" class="h-4 w-4" /> Pemesan dan pengambil berbeda orang
                        </p>
                        @unless ($edit)
                            <label class="mt-4 flex items-start gap-3 rounded-xl bg-white p-3 text-[15px] font-semibold">
                                <input type="checkbox" name="konfirmasi_pengambil" value="1" x-model="konfirmasi" class="mt-0.5 h-6 w-6 shrink-0 rounded border-tanah-300 text-gas-600 focus:ring-gas-200">
                                <span>Orang yang datang sudah saya cocokkan dengan pengambil yang berhak.</span>
                            </label>
                            @error('konfirmasi_pengambil') <p class="galat" role="alert">{{ $message }}</p> @enderror
                        @endunless
                    </div>
                </template>
            </div>

            <div class="kartu space-y-5 p-5">
                <div>
                    <label for="nama_pembeli" class="label">Nama pembeli</label>
                    <input id="nama_pembeli" name="nama_pembeli" type="text" x-model="nama" @input="namaManual = true" maxlength="100" required autocomplete="off"
                           class="input @error('nama_pembeli') input-salah @enderror" placeholder="mis. Bu Siti Aminah">
                    <p class="bantuan" x-show="j && !namaManual">Terisi otomatis dari pengambil yang berhak. Ubah bila orang yang datang berbeda.</p>
                    @error('nama_pembeli') <p class="galat" role="alert">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="jumlah_tabung" class="label">Jumlah tabung</label>
                        <div class="flex items-stretch gap-2">
                            <button type="button" @click="jumlah = Math.max(1, (parseInt(jumlah) || 1) - 1)" class="tombol-sekunder w-12 px-0 text-xl" aria-label="Kurangi">−</button>
                            <input id="jumlah_tabung" name="jumlah_tabung" type="number" inputmode="numeric" min="1" max="500" x-model.number="jumlah" required
                                   class="input text-center text-xl font-bold tabular-nums @error('jumlah_tabung') input-salah @enderror" :class="{ 'input-salah': lebihStok || lebihJatah }">
                            <button type="button" @click="jumlah = (parseInt(jumlah) || 0) + 1" class="tombol-sekunder w-12 px-0 text-xl" aria-label="Tambah">+</button>
                        </div>
                        @error('jumlah_tabung') <p class="galat" role="alert">{{ $message }}</p> @enderror
                        <p class="galat" x-show="lebihStok" x-cloak x-text="'Stok tidak cukup: tersedia ' + stok + ' tabung.'"></p>
                        <p class="galat" x-show="!lebihStok && lebihJatah" x-cloak x-text="'Melebihi sisa jatah ' + (j ? j.pemesan : '') + ' (' + j.sisa + ' tabung).'"></p>
                        <p class="bantuan" x-show="!lebihStok && !lebihJatah">Stok tersedia {{ $stok }} tabung{{ $edit ? ' (termasuk tabung transaksi ini)' : '' }}.</p>
                    </div>
                    <div>
                        <label for="harga_satuan" class="label">Harga per tabung (Rp)</label>
                        <input id="harga_satuan" name="harga_satuan" type="text" inputmode="numeric" x-model="hargaTampil" @input="formatHarga()" required
                               class="input tabular-nums @error('harga_satuan') input-salah @enderror">
                        @error('harga_satuan') <p class="galat" role="alert">{{ $message }}</p> @enderror
                        <p class="bantuan">Total: <strong class="text-tanah-900" x-text="rupiah(total)"></strong></p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="tanggal" class="label">Tanggal</label>
                        <input id="tanggal" name="tanggal" type="date" x-model="tanggal" max="{{ today()->toDateString() }}" required class="input @error('tanggal') input-salah @enderror">
                        @error('tanggal') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="keterangan" class="label">Keterangan <span class="font-normal text-tanah-700">(opsional)</span></label>
                        <input id="keterangan" name="keterangan" type="text" x-model="ket" maxlength="255" class="input" placeholder="mis. diantar ke rumah">
                        @error('keterangan') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                @if ($edit)<a href="{{ route('riwayat.show', $penjualan) }}" class="tombol-sekunder">Batal</a>@endif
                <button type="submit" class="tombol-utama sm:min-w-[220px]" :disabled="!bisaSimpan">{{ $edit ? 'Periksa & Simpan Koreksi' : 'Periksa & Simpan' }}</button>
            </div>
            <p class="text-sm font-medium text-amber-800" x-show="j && !konfirmasi && {{ $edit ? 'false' : 'true' }}" x-cloak>Centang konfirmasi pengambil dulu agar tombol simpan aktif.</p>
        </div>

        {{-- Transaksi terakhir hari ini: bantu pemilik saat ramai --}}
        <aside class="lg:col-span-2">
            <div class="kartu p-5">
                <h2 class="font-bold">{{ $edit ? 'Yang akan berubah' : 'Transaksi hari ini' }}</h2>
                @if ($edit)
                    <ul class="mt-3 space-y-2 text-sm text-tanah-700">
                        <li>Stok tabung menyesuaikan selisih jumlah.</li>
                        <li>Sisa jatah dan statusnya dihitung ulang otomatis.</li>
                        <li>Perubahan tercatat di buku mutasi stok.</li>
                    </ul>
                @else
                    <ul class="mt-3 divide-y divide-tanah-100">
                        @forelse ($terakhirHariIni as $t)
                            <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                                <span class="min-w-0 truncate {{ $t->dibatalkan ? 'line-through text-tanah-700' : 'font-medium' }}">{{ $t->nama_pembeli }}</span>
                                <span class="shrink-0 font-bold tabular-nums">{{ $t->jumlah_tabung }} tbg</span>
                            </li>
                        @empty
                            <li class="py-3 text-sm text-tanah-700">Belum ada transaksi hari ini.</li>
                        @endforelse
                    </ul>
                @endif
            </div>
        </aside>
    </div>

    {{-- Konfirmasi simpan --}}
    <div x-show="konfirmasiBuka" x-cloak class="fixed inset-0 z-50 flex items-end justify-center sm:items-center" role="dialog" aria-modal="true" aria-label="Konfirmasi simpan" @keydown.escape.window="konfirmasiBuka = false">
        <div class="absolute inset-0 bg-tanah-900/50" @click="konfirmasiBuka = false"></div>
        <div class="relative w-full rounded-t-3xl bg-white p-6 shadow-xl sm:max-w-md sm:rounded-3xl">
            <h2 class="text-lg font-bold">{{ $edit ? 'Simpan koreksi ini?' : 'Simpan transaksi ini?' }}</h2>
            <dl class="mt-4 space-y-2 rounded-xl bg-tanah-50 p-4 text-[15px]">
                <div class="flex justify-between gap-4"><dt class="text-tanah-700">Pembeli</dt><dd class="text-right font-bold" x-text="nama || '-'"></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-tanah-700">Jumlah</dt><dd class="font-bold" x-text="jumlah + ' tabung'"></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-tanah-700">Total</dt><dd class="font-bold" x-text="rupiah(total)"></dd></div>
                <template x-if="j">
                    <div class="flex justify-between gap-4 border-t border-tanah-200 pt-2"><dt class="text-tanah-700">Jatah</dt><dd class="text-right font-bold" x-text="j.pemesan + ' → sisa ' + Math.max(0, j.sisa - (parseInt(jumlah) || 0))"></dd></div>
                </template>
                <div class="flex justify-between gap-4 border-t border-tanah-200 pt-2"><dt class="text-tanah-700">Stok sesudah</dt><dd class="font-bold" x-text="(stok - (parseInt(jumlah) || 0)) + ' tabung'"></dd></div>
            </dl>
            <div class="mt-5 grid grid-cols-2 gap-3">
                <button type="button" @click="konfirmasiBuka = false" class="tombol-sekunder">Periksa lagi</button>
                <button type="button" @click="$refs.form.submit()" class="tombol-utama">Ya, simpan</button>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('formTransaksi', (awal, daftarJatah, stok, edit) => ({
        tanggal: awal.tanggal, nama: awal.nama, jumlah: awal.jumlah, harga: awal.harga, ket: awal.ket,
        jatahId: String(awal.jatahId || ''), konfirmasi: awal.konfirmasi, hargaTampil: '',
        daftarJatah, stok, edit, namaManual: !!awal.nama, konfirmasiBuka: false,
        init() { this.hargaTampil = this.fmt(this.harga); },
        get j() { return this.daftarJatah.find(x => String(x.id) === String(this.jatahId)) || null; },
        get total() { return (parseInt(this.jumlah) || 0) * (parseInt(this.harga) || 0); },
        get lebihStok() { return (parseInt(this.jumlah) || 0) > this.stok; },
        get lebihJatah() { return !!this.j && (parseInt(this.jumlah) || 0) > this.j.sisa; },
        get bisaSimpan() {
            const n = parseInt(this.jumlah) || 0;
            if (n < 1 || !this.nama.trim() || this.lebihStok || this.lebihJatah) return false;
            if (!this.edit && this.j && !this.konfirmasi) return false;
            return true;
        },
        fmt(n) { return (parseInt(n) || 0).toLocaleString('id-ID'); },
        rupiah(n) { return 'Rp ' + this.fmt(n); },
        formatHarga() { this.harga = parseInt(String(this.hargaTampil).replace(/\D+/g, '')) || 0; this.hargaTampil = this.fmt(this.harga); },
        pilihJatah() {
            this.konfirmasi = false;
            if (!this.j) return;
            if (!this.namaManual || !this.nama.trim()) { this.nama = this.j.pengambil; this.namaManual = false; }
            this.jumlah = Math.max(1, Math.min(this.j.sisa, this.stok));
        },
        periksa() { if (this.bisaSimpan) this.konfirmasiBuka = true; },
    }));
});
</script>
@endpush
