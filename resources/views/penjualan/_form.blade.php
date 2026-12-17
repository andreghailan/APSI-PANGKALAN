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
    $jumlahError = $errors->first('jumlah_tabung');
    if (preg_match('/Stok tidak mencukupi: tersedia (\d+) tabung, diminta (\d+) tabung/', $jumlahError, $cocok)) {
        $jumlahError = 'Stok tinggal '.$cocok[1].' tabung, jadi tidak bisa menjual '.$cocok[2].'.';
    } elseif (preg_match('/Jumlah tabung \((\d+)\) melebihi sisa jatah \((\d+) tabung\)/', $jumlahError, $cocok)) {
        $jumlahError = 'Jatah masih '.$cocok[2].' tabung, jadi tidak bisa mengambil '.$cocok[1].'.';
    }
@endphp

<form method="POST" action="{{ $edit ? route('riwayat.update', $penjualan) : route('transaksi.store') }}" novalidate
      x-data="formTransaksi(@js($awal), @js($jatah), {{ (int) $stok }}, {{ $edit ? 'true' : 'false' }}, {{ ($autoPilihJatah ?? false) ? 'true' : 'false' }})" x-ref="form" @submit.prevent="periksa()">
    @csrf
    @if ($edit) @method('PUT') @endif

    <div class="space-y-5">
        {{-- 1. Pembeli --}}
        <section class="kartu" aria-label="Pembeli">
            <p class="mb-4 flex items-center gap-3 text-xl font-extrabold"><span class="grid h-9 w-9 place-items-center rounded-full bg-gas-600 text-base text-white">1</span> Siapa pembelinya?</p>

            {{-- Jenis penjualan: selalu terlihat --}}
            <div class="mb-5 grid grid-cols-2 gap-3" role="radiogroup" aria-label="Jenis penjualan">
                <button type="button" role="radio" :aria-checked="mode === 'biasa'" @click="setMode('biasa')"
                        class="pilihan justify-center text-center" :class="mode === 'biasa' ? 'border-gas-600 bg-gas-50 text-gas-900' : 'text-tanah-700'">Beli biasa</button>
                <button type="button" role="radio" :aria-checked="mode === 'jatah'" @click="setMode('jatah')"
                        class="pilihan justify-center text-center" :class="mode === 'jatah' ? 'border-gas-600 bg-gas-50 text-gas-900' : 'text-tanah-700'">Ambil jatah</button>
            </div>

            <div x-show="mode === 'jatah'" x-cloak class="mb-5">
                <label for="jatah_id" class="label">Jatah siapa yang diambil?</label>
                <select id="jatah_id" name="jatah_id" x-model="jatahId" @change="pilihJatah()" class="input @error('jatah_id') input-salah @enderror">
                    <option value="">— Pilih jatah —</option>
                    @foreach ($jatah as $j)
                        <option value="{{ $j['id'] }}">{{ $j['pemesan'] }}@if ($j['beda']) (diambil {{ $j['pengambil'] }})@endif — sisa {{ $j['sisa'] }} tabung · {{ $j['kode'] }}</option>
                    @endforeach
                </select>
                @error('jatah_id') <p class="galat" role="alert">{{ $message }}</p> @enderror
                @if (count($jatah) === 0)<p class="bantuan">Belum ada jatah yang menunggu diambil.</p>@endif

                <template x-if="j">
                    <div class="mt-4 rounded-2xl bg-gas-50 p-4">
                        <p class="text-[15px] text-gas-900">Yang berhak mengambil</p>
                        <p class="text-xl font-extrabold text-gas-900" x-text="j.pengambil"></p>
                        <p class="font-bold text-gas-900" x-text="'Sisa jatah ' + j.sisa + ' tabung (dari ' + j.jumlah + ')'"></p>
                        <p class="mt-1 text-[15px] text-tanah-700" x-show="j.telepon_pengambil" x-text="'Telepon: ' + j.telepon_pengambil"></p>
                        <p class="mt-1 text-[15px] text-tanah-700" x-show="j.catatan" x-text="'Catatan: ' + j.catatan"></p>
                        <p class="mt-2 font-bold text-amber-800" x-show="j.beda" x-text="'Pemesan: ' + j.pemesan + ' (berbeda dengan pengambil)'"></p>
                        @unless ($edit)
                            <label class="mt-4 flex items-start gap-3 rounded-2xl bg-white p-4 text-base font-bold">
                                <input type="checkbox" name="konfirmasi_pengambil" value="1" x-model="konfirmasi" class="mt-0.5 h-7 w-7 shrink-0 rounded-lg border-tanah-300 text-gas-600 focus:ring-gas-200">
                                <span>Orang yang datang sudah saya cocokkan dengan pengambil yang berhak.</span>
                            </label>
                            @error('konfirmasi_pengambil') <p class="galat" role="alert">{{ $message }}</p> @enderror
                        @endunless
                    </div>
                </template>
            </div>

            <label for="nama_pembeli" class="label">Nama pembeli</label>
            <input id="nama_pembeli" name="nama_pembeli" type="text" x-model="nama" @input="namaManual = true" maxlength="100" required autocomplete="off"
                   class="input @error('nama_pembeli') input-salah @enderror" placeholder="mis. Bu Siti Aminah">
            <p class="bantuan" x-show="j && !namaManual">Terisi otomatis dari pengambil yang berhak. Ubah bila orang yang datang berbeda.</p>
            @error('nama_pembeli') <p class="galat" role="alert">{{ $message }}</p> @enderror
        </section>

        {{-- 2. Jumlah --}}
        <section class="kartu" aria-label="Jumlah tabung">
            <p class="mb-4 flex items-center gap-3 text-xl font-extrabold"><span class="grid h-9 w-9 place-items-center rounded-full bg-gas-600 text-base text-white">2</span> Berapa tabung?</p>
            <label for="jumlah_tabung" class="sr-only">Jumlah tabung</label>
            <div class="flex items-stretch gap-3">
                <button type="button" @click="jumlah = Math.max(1, (parseInt(jumlah) || 1) - 1)" class="tombol-sekunder w-16 px-0 text-3xl" aria-label="Kurangi">−</button>
                <input id="jumlah_tabung" name="jumlah_tabung" type="number" inputmode="numeric" min="1" max="500" x-model.number="jumlah" required
                       class="input text-center text-4xl font-extrabold tabular-nums @error('jumlah_tabung') input-salah @enderror" :class="{ 'input-salah': lebihStok || lebihJatah }">
                <button type="button" @click="jumlah = (parseInt(jumlah) || 0) + 1" class="tombol-sekunder w-16 px-0 text-3xl" aria-label="Tambah">+</button>
            </div>
            @if ($jumlahError)<p class="galat" role="alert">{{ $jumlahError }}</p>@endif
            <p class="galat" x-show="lebihStok" x-cloak x-text="'Stok tinggal ' + stok + ' tabung, jadi tidak bisa menjual ' + (parseInt(jumlah) || 0) + '.'"></p>
            <p class="galat" x-show="!lebihStok && lebihJatah" x-cloak x-text="'Jatah masih ' + (j ? j.sisa : 0) + ' tabung, jadi tidak bisa mengambil ' + (parseInt(jumlah) || 0) + '.'"></p>
            <p class="bantuan" x-show="!lebihStok && !lebihJatah">Stok tersedia {{ $stok }} tabung{{ $edit ? ' (termasuk tabung transaksi ini)' : '' }}.</p>
        </section>

        {{-- 3. Harga & tanggal --}}
        <section class="kartu space-y-5" aria-label="Harga dan tanggal">
            <p class="flex items-center gap-3 text-xl font-extrabold"><span class="grid h-9 w-9 place-items-center rounded-full bg-gas-600 text-base text-white">3</span> Isi tambahan (kalau perlu)</p>
            <div>
                <label for="harga_satuan" class="label">Harga per tabung (Rp)</label>
                <input id="harga_satuan" name="harga_satuan" type="text" inputmode="numeric" x-model="hargaTampil" @input="formatHarga()" required
                       class="input tabular-nums @error('harga_satuan') input-salah @enderror">
                @error('harga_satuan') <p class="galat" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="flex items-center justify-between rounded-2xl bg-gas-50 px-5 py-4">
                <span class="text-base font-bold text-gas-900">Total bayar</span>
                <strong class="text-2xl font-extrabold tabular-nums text-gas-900" x-text="rupiah(total)"></strong>
            </div>
            <div>
                <label for="tanggal" class="label">Tanggal</label>
                <input id="tanggal" name="tanggal" type="date" x-model="tanggal" max="{{ today()->toDateString() }}" required class="input @error('tanggal') input-salah @enderror">
                @error('tanggal') <p class="galat" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="keterangan" class="label">Catatan <span class="font-normal text-tanah-700">(boleh dikosongkan)</span></label>
                <input id="keterangan" name="keterangan" type="text" x-model="ket" maxlength="255" class="input" placeholder="mis. diantar ke rumah">
                @error('keterangan') <p class="galat" role="alert">{{ $message }}</p> @enderror
            </div>
            @if ($edit)
                <div class="rounded-2xl bg-tanah-50 p-4 text-[15px] text-tanah-700">
                    <p class="mb-1 font-bold text-tanah-900">Yang ikut berubah setelah diperbaiki</p>
                    <ul class="list-inside list-disc space-y-1">
                        <li>Perubahan jumlah stok ikut dicatat.</li>
                        <li>Sisa jatah dan statusnya dihitung ulang otomatis.</li>
                        <li>Perubahan tercatat di buku mutasi stok.</li>
                    </ul>
                </div>
            @endif
        </section>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            @if ($edit)<a href="{{ route('riwayat.show', $penjualan) }}" class="tombol-sekunder">Batal</a>@endif
            <button type="submit" class="tombol-utama min-h-[60px] w-full text-xl sm:w-auto sm:min-w-[260px]" :disabled="!bisaSimpan">Periksa dan Simpan</button>
        </div>
        <p class="text-base font-bold text-amber-800" x-show="mode === 'jatah' && !j" x-cloak>Pilih jatah dulu, atau ganti ke “Beli biasa”.</p>
        <p class="text-base font-bold text-amber-800" x-show="j && !konfirmasi && {{ $edit ? 'false' : 'true' }}" x-cloak>Centang konfirmasi pengambil dulu agar tombol simpan aktif.</p>

        @unless ($edit)
            <section class="kartu" aria-label="Penjualan hari ini">
                <h2 class="mb-2 text-lg font-extrabold">Penjualan hari ini ({{ $terakhirHariIni->count() }})</h2>
                <ul class="divide-y divide-tanah-100">
                    @forelse ($terakhirHariIni as $t)
                        <li class="flex items-center justify-between gap-3 py-3">
                            <span class="min-w-0 truncate text-lg {{ $t->dibatalkan ? 'line-through text-tanah-700' : 'font-semibold' }}">{{ $t->nama_pembeli }}</span>
                            <span class="shrink-0 font-bold tabular-nums">{{ $t->jumlah_tabung }} tabung</span>
                        </li>
                    @empty
                        <li class="py-2 text-base text-tanah-700">Belum ada penjualan hari ini.</li>
                    @endforelse
                </ul>
            </section>
        @endunless
    </div>

    {{-- Konfirmasi simpan --}}
    <div x-show="konfirmasiBuka" x-cloak class="fixed inset-0 z-50 flex items-end justify-center sm:items-center" role="dialog" aria-modal="true" aria-label="Konfirmasi simpan" @keydown.escape.window="konfirmasiBuka = false">
        <div class="absolute inset-0 bg-tanah-900/50" @click="konfirmasiBuka = false"></div>
        <div class="relative w-full rounded-t-3xl bg-white p-6 shadow-xl sm:max-w-md sm:rounded-3xl">
            <h2 class="text-2xl font-extrabold">{{ $edit ? 'Simpan koreksi ini?' : 'Simpan transaksi ini?' }}</h2>
            <dl class="mt-4 space-y-2 rounded-2xl bg-tanah-50 p-4 text-base">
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
    Alpine.data('formTransaksi', (awal, daftarJatah, stok, edit, autoPilihJatah = false) => ({
        tanggal: awal.tanggal, nama: awal.nama, jumlah: awal.jumlah, harga: awal.harga, ket: awal.ket,
        jatahId: String(awal.jatahId || ''), mode: awal.jatahId ? 'jatah' : 'biasa', konfirmasi: awal.konfirmasi, hargaTampil: '',
        daftarJatah, stok, edit, namaManual: !!awal.nama, konfirmasiBuka: false,
        init() {
            this.hargaTampil = this.fmt(this.harga);
            if (autoPilihJatah && this.j) this.pilihJatah();
        },
        get j() { return this.daftarJatah.find(x => String(x.id) === String(this.jatahId)) || null; },
        get total() { return (parseInt(this.jumlah) || 0) * (parseInt(this.harga) || 0); },
        get lebihStok() { return (parseInt(this.jumlah) || 0) > this.stok; },
        get lebihJatah() { return !!this.j && (parseInt(this.jumlah) || 0) > this.j.sisa; },
        get bisaSimpan() {
            const n = parseInt(this.jumlah) || 0;
            if (n < 1 || !this.nama.trim() || this.lebihStok || this.lebihJatah) return false;
            if (this.mode === 'jatah' && !this.j) return false;
            if (!this.edit && this.j && !this.konfirmasi) return false;
            return true;
        },
        fmt(n) { return (parseInt(n) || 0).toLocaleString('id-ID'); },
        rupiah(n) { return 'Rp ' + this.fmt(n); },
        formatHarga() { this.harga = parseInt(String(this.hargaTampil).replace(/\D+/g, '')) || 0; this.hargaTampil = this.fmt(this.harga); },
        setMode(m) {
            this.mode = m;
            if (m === 'biasa') { this.jatahId = ''; this.konfirmasi = false; }
        },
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
