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

    <div class="space-y-5">
        <div>
            <label for="nama_pemesan" class="label">Nama pemesan</label>
            <input id="nama_pemesan" name="nama_pemesan" x-model="pemesan" @input="salin()" maxlength="100" required class="input @error('nama_pemesan') input-salah @enderror" placeholder="Orang yang memesan jatah">
            <p class="bantuan">Nama orang yang meminta jatah tabung.</p>
            @error('nama_pemesan') <p class="galat" role="alert">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="nama_pengambil" class="label">Nama pengambil yang berhak</label>
            <label class="mb-2 flex min-h-12 items-center gap-3 text-sm font-semibold">
                <input type="checkbox" x-model="sama" @change="salin()" class="h-5 w-5 rounded border-tanah-300 text-gas-600 focus:ring-gas-200"> Sama dengan pemesan
            </label>
            <input id="nama_pengambil" name="nama_pengambil" x-model="pengambil" :readonly="sama" :class="sama ? 'bg-tanah-100' : ''" maxlength="100" required class="input @error('nama_pengambil') input-salah @enderror" placeholder="Orang yang datang mengambil gas">
            <p class="bantuan">Catat nama orang yang akan datang mengambil tabung.</p>
            @error('nama_pengambil') <p class="galat" role="alert">{{ $message }}</p> @enderror
            <p class="mt-2 text-sm text-amber-900" x-show="pemesan.trim() && pengambil.trim() && pemesan.trim().toLowerCase() !== pengambil.trim().toLowerCase()" x-cloak>
                Pemesan dan pengambil berbeda. Cocokkan nama saat mencatat pengambilan.
            </p>
        </div>

        <div>
            <label for="jumlah_jatah" class="label">Jumlah jatah (tabung)</label>
            <input id="jumlah_jatah" name="jumlah_jatah" type="number" inputmode="numeric" min="1" max="200" value="{{ $v('jumlah_jatah', 1) }}" required class="input tabular-nums @error('jumlah_jatah') input-salah @enderror">
            <p class="bantuan">Jumlah tabung yang boleh diambil seluruhnya.</p>
            @if ($edit && $jatah->jumlah_diambil > 0)<p class="bantuan">Sudah diambil {{ $jatah->jumlah_diambil }} tabung, jumlah jatah tidak boleh lebih kecil.</p>@endif
            @error('jumlah_jatah') <p class="galat" role="alert">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="tanggal" class="label">Tanggal jatah</label>
            <input id="tanggal" name="tanggal" type="date" value="{{ $v('tanggal', today()->toDateString()) }}" required class="input @error('tanggal') input-salah @enderror">
            <p class="bantuan">Tanggal pesanan jatah ini dibuat.</p>
            @error('tanggal') <p class="galat" role="alert">{{ $message }}</p> @enderror
        </div>

        <details class="border-y border-tanah-200" {{ $errors->has('telepon_pemesan') || $errors->has('telepon_pengambil') || $errors->has('catatan') ? 'open' : '' }}>
            <summary class="flex min-h-12 cursor-pointer items-center justify-between gap-3 py-3 font-semibold">Kontak dan catatan (opsional)</summary>
            <div class="space-y-4 pb-4">
                <div>
                    <label for="telepon_pemesan" class="label">Telepon pemesan</label>
                    <input id="telepon_pemesan" name="telepon_pemesan" type="tel" inputmode="tel" x-model="telPemesan" @input="salin()" maxlength="20" class="input @error('telepon_pemesan') input-salah @enderror" placeholder="0812-3456-7890">
                    @error('telepon_pemesan') <p class="galat" role="alert">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="telepon_pengambil" class="label">Telepon pengambil</label>
                    <input id="telepon_pengambil" name="telepon_pengambil" type="tel" inputmode="tel" x-model="telPengambil" :readonly="sama" :class="sama ? 'bg-tanah-100' : ''" maxlength="20" class="input @error('telepon_pengambil') input-salah @enderror">
                    @error('telepon_pengambil') <p class="galat" role="alert">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="catatan" class="label">Catatan</label>
                    <input id="catatan" name="catatan" maxlength="255" value="{{ $v('catatan') }}" class="input" placeholder="mis. diambil sore">
                    @error('catatan') <p class="galat" role="alert">{{ $message }}</p> @enderror
                </div>
            </div>
        </details>

        <details class="text-sm text-tanah-700">
            <summary class="min-h-12 cursor-pointer py-3 font-semibold">Bagaimana jumlah yang masih bisa diambil dihitung?</summary>
            <p class="pb-3">Jumlah yang masih bisa diambil akan berkurang setiap kali jatah ini diambil. Nama pengambil ditampilkan saat penjualan dicatat.</p>
        </details>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ $edit ? route('jatah.show', $jatah) : route('jatah.index') }}" class="tombol-sekunder min-h-12">Batal</a>
            <button type="submit" class="tombol-utama min-h-12 sm:min-w-[200px]">{{ $edit ? 'Simpan perubahan' : 'Simpan jatah' }}</button>
        </div>
    </div>
</form>
