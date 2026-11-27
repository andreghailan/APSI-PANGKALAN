@php
    $edit = isset($jatah) && $jatah;
    $v = fn ($k, $d = '') => old($k, $edit ? ($jatah->{$k} instanceof \Carbon\CarbonInterface ? $jatah->{$k}->toDateString() : $jatah->{$k}) : $d);
    $sama = old('nama_pemesan') !== null ? old('nama_pemesan') === old('nama_pengambil') : ($edit ? ! $jatah->beda_orang : false);
@endphp
<form method="POST" action="{{ $edit ? route('jatah.update', $jatah) : route('jatah.store') }}" novalidate
      x-data="{ pemesan: @js($v('nama_pemesan')), telPemesan: @js($v('telepon_pemesan')), pengambil: @js($v('nama_pengambil')), telPengambil: @js($v('telepon_pengambil')), sama: {{ $sama ? 'true' : 'false' }},
                salin() { if (this.sama) { this.pengambil = this.pemesan; this.telPengambil = this.telPemesan; } } }">
    @csrf
    @if ($edit) @method('PUT') @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
        <div class="space-y-5 lg:col-span-3">
            <div class="kartu space-y-5 p-5">
                <h2 class="font-bold">Pemesan</h2>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="nama_pemesan" class="label">Nama pemesan</label>
                        <input id="nama_pemesan" name="nama_pemesan" x-model="pemesan" @input="salin()" maxlength="100" required class="input @error('nama_pemesan') input-salah @enderror" placeholder="Orang yang memesan jatah">
                        @error('nama_pemesan') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="telepon_pemesan" class="label">Telepon / WhatsApp <span class="font-normal text-tanah-700">(opsional)</span></label>
                        <input id="telepon_pemesan" name="telepon_pemesan" type="tel" inputmode="tel" x-model="telPemesan" @input="salin()" maxlength="20" class="input @error('telepon_pemesan') input-salah @enderror" placeholder="0812-3456-7890">
                        @error('telepon_pemesan') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="kartu space-y-5 p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-bold">Pengambil yang berhak</h2>
                    <label class="flex items-center gap-2.5 text-sm font-semibold">
                        <input type="checkbox" x-model="sama" @change="salin()" class="h-5 w-5 rounded border-tanah-300 text-gas-600 focus:ring-gas-200"> Sama dengan pemesan
                    </label>
                </div>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="nama_pengambil" class="label">Nama pengambil</label>
                        <input id="nama_pengambil" name="nama_pengambil" x-model="pengambil" :readonly="sama" :class="sama ? 'bg-tanah-100' : ''" maxlength="100" required class="input @error('nama_pengambil') input-salah @enderror" placeholder="Orang yang datang mengambil gas">
                        @error('nama_pengambil') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="telepon_pengambil" class="label">Telepon pengambil <span class="font-normal text-tanah-700">(opsional)</span></label>
                        <input id="telepon_pengambil" name="telepon_pengambil" type="tel" inputmode="tel" x-model="telPengambil" :readonly="sama" :class="sama ? 'bg-tanah-100' : ''" maxlength="20" class="input @error('telepon_pengambil') input-salah @enderror">
                        @error('telepon_pengambil') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>
                <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900" x-show="pemesan.trim() && pengambil.trim() && pemesan.trim().toLowerCase() !== pengambil.trim().toLowerCase()" x-cloak>
                    <strong>Pemesan dan pengambil berbeda.</strong> Nama pengambil akan ditampilkan saat transaksi dicatat supaya gas tidak salah diberikan.
                </p>
            </div>

            <div class="kartu space-y-5 p-5">
                <h2 class="font-bold">Jatah</h2>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="jumlah_jatah" class="label">Jumlah jatah (tabung)</label>
                        <input id="jumlah_jatah" name="jumlah_jatah" type="number" inputmode="numeric" min="1" max="200" value="{{ $v('jumlah_jatah', 1) }}" required class="input tabular-nums @error('jumlah_jatah') input-salah @enderror">
                        @if ($edit && $jatah->jumlah_diambil > 0)<p class="bantuan">Sudah diambil {{ $jatah->jumlah_diambil }} tabung, jumlah jatah tidak boleh lebih kecil.</p>@endif
                        @error('jumlah_jatah') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="tanggal" class="label">Tanggal jatah</label>
                        <input id="tanggal" name="tanggal" type="date" value="{{ $v('tanggal', today()->toDateString()) }}" required class="input @error('tanggal') input-salah @enderror">
                        @error('tanggal') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label for="catatan" class="label">Catatan <span class="font-normal text-tanah-700">(opsional)</span></label>
                    <input id="catatan" name="catatan" maxlength="255" value="{{ $v('catatan') }}" class="input" placeholder="mis. diambil sore, bawa tabung kosong sendiri">
                    @error('catatan') <p class="galat" role="alert">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ $edit ? route('jatah.show', $jatah) : route('jatah.index') }}" class="tombol-sekunder">Batal</a>
                <button type="submit" class="tombol-utama sm:min-w-[200px]">{{ $edit ? 'Simpan Perubahan' : 'Simpan Jatah' }}</button>
            </div>
        </div>

        <aside class="lg:col-span-2">
            <div class="kartu p-5 text-sm text-tanah-700">
                <h2 class="font-bold text-tanah-900">Kenapa ada pengambil yang berhak?</h2>
                <p class="mt-2">Orang yang memesan kadang bukan orang yang datang mengambil. Dengan mencatat keduanya, saat transaksi dicatat sistem menampilkan siapa yang berhak membawa gas — jatah tidak salah orang dan komplain berkurang.</p>
                <p class="mt-3">Sisa jatah dan status (belum / sebagian / sudah diambil) dihitung otomatis dari transaksi yang dikaitkan dengan jatah ini.</p>
            </div>
        </aside>
    </div>
</form>
