@php
    $edit = isset($jatah) && $jatah;
    $v = fn ($k, $d = '') => old($k, $edit ? ($jatah->{$k} instanceof \Carbon\CarbonInterface ? $jatah->{$k}->toDateString() : $jatah->{$k}) : $d);
    $sama = old('nama_pemesan') !== null ? old('nama_pemesan') === old('nama_pengambil') : ($edit ? ! $jatah->beda_orang : false);
@endphp
<form method="POST" action="{{ $edit ? route('jatah.update', $jatah) : route('jatah.store') }}" novalidate
      x-data="{ pemesan: @js((string) $v('nama_pemesan')), telPemesan: @js((string) $v('telepon_pemesan')), pengambil: @js((string) $v('nama_pengambil')), telPengambil: @js((string) $v('telepon_pengambil')), sama: {{ $sama ? 'true' : 'false' }},
                salin() { if (this.sama) { this.pengambil = this.pemesan; this.telPengambil = this.telPemesan; } } }">
    @csrf
    @if ($edit) @method('PUT') @endif

    <div class="space-y-5">
        <section class="kartu space-y-5" aria-label="Pemesan dan pengambil">
            <p class="flex items-center gap-3 text-xl font-extrabold"><span class="grid h-9 w-9 place-items-center rounded-full bg-gas-600 text-base text-white">1</span> Siapa orangnya?</p>
            <div>
                <label for="nama_pemesan" class="label">Nama pemesan</label>
                <input id="nama_pemesan" name="nama_pemesan" x-model="pemesan" @input="salin()" maxlength="100" required class="input @error('nama_pemesan') input-salah @enderror" placeholder="Orang yang memesan jatah">
                @error('nama_pemesan') <p class="galat" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="nama_pengambil" class="label">Nama pengambil yang berhak</label>
                <label class="mb-3 flex min-h-[52px] items-center gap-3 rounded-2xl bg-tanah-50 px-4 text-base font-bold">
                    <input type="checkbox" x-model="sama" @change="salin()" class="h-6 w-6 rounded-lg border-tanah-300 text-gas-600 focus:ring-gas-200"> Sama dengan pemesan
                </label>
                <input id="nama_pengambil" name="nama_pengambil" x-model="pengambil" :readonly="sama" :class="sama ? 'bg-tanah-100' : ''" maxlength="100" required class="input @error('nama_pengambil') input-salah @enderror" placeholder="Orang yang datang mengambil gas">
                @error('nama_pengambil') <p class="galat" role="alert">{{ $message }}</p> @enderror
                <p class="mt-2 text-base font-semibold text-amber-900" x-show="pemesan.trim() && pengambil.trim() && pemesan.trim().toLowerCase() !== pengambil.trim().toLowerCase()" x-cloak>
                    Pemesan dan pengambil berbeda. Cocokkan nama saat mencatat pengambilan.
                </p>
            </div>
        </section>

        <section class="kartu space-y-5" aria-label="Jumlah dan tanggal">
            <p class="flex items-center gap-3 text-xl font-extrabold"><span class="grid h-9 w-9 place-items-center rounded-full bg-gas-600 text-base text-white">2</span> Jumlah dan tanggal</p>
            <div>
                <label for="jumlah_jatah" class="label">Jumlah jatah (tabung)</label>
                <input id="jumlah_jatah" name="jumlah_jatah" type="number" inputmode="numeric" min="1" max="200" value="{{ $v('jumlah_jatah', 1) }}" required class="input text-2xl font-extrabold tabular-nums @error('jumlah_jatah') input-salah @enderror">
                @if ($edit && $jatah->jumlah_diambil > 0)<p class="bantuan">Sudah diambil {{ $jatah->jumlah_diambil }} tabung, jumlah jatah tidak boleh lebih kecil.</p>@endif
                @error('jumlah_jatah') <p class="galat" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="tanggal" class="label">Tanggal jatah</label>
                <input id="tanggal" name="tanggal" type="date" value="{{ $v('tanggal', today()->toDateString()) }}" required class="input @error('tanggal') input-salah @enderror">
                @error('tanggal') <p class="galat" role="alert">{{ $message }}</p> @enderror
            </div>
        </section>

        <section class="kartu space-y-5" aria-label="Kontak dan catatan">
            <p class="flex items-center gap-3 text-xl font-extrabold"><span class="grid h-9 w-9 place-items-center rounded-full bg-gas-600 text-base text-white">3</span> Nomor HP dan catatan <span class="text-base font-medium text-tanah-700">(boleh dikosongkan)</span></p>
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
            <p class="text-[15px] text-tanah-700">Sisa jatah dan statusnya dihitung otomatis dari penjualan yang dikaitkan dengan jatah ini.</p>
        </section>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ $edit ? route('jatah.show', $jatah) : route('jatah.index') }}" class="tombol-sekunder">Batal</a>
            <button type="submit" class="tombol-utama min-h-[60px] w-full text-xl sm:w-auto sm:min-w-[240px]">{{ $edit ? 'Simpan perubahan' : 'Simpan jatah' }}</button>
        </div>
    </div>
</form>
