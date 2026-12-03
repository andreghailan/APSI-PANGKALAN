@php
    $edit = isset($jadwal) && $jadwal;
    $v = fn ($k, $d = '') => old($k, $edit ? ($k === 'tanggal_estimasi' ? $jadwal->tanggal_estimasi->toDateString() : ($k === 'jam_estimasi' ? $jadwal->jam : $jadwal->{$k})) : $d);
    $bag = $errors->getBag('jadwal');
    $labelStatus = ['terjadwal' => 'Akan datang', 'tertunda' => 'Tertunda', 'tiba' => 'Sudah tiba', 'dibatalkan' => 'Dibatalkan'];
@endphp
<form method="POST" action="{{ $edit ? route('jadwal.update', $jadwal) : route('jadwal.store') }}" class="space-y-4" novalidate>
    @csrf
    @if ($edit) @method('PUT') @endif
    <div>
        <label for="tanggal_estimasi" class="label">Tanggal gas diperkirakan datang</label>
        <input id="tanggal_estimasi" type="date" name="tanggal_estimasi" value="{{ $v('tanggal_estimasi', today()->addDay()->toDateString()) }}" required class="input {{ $bag->has('tanggal_estimasi') ? 'input-salah' : '' }}">
        <p class="bantuan">Gunakan tanggal yang diberitahukan oleh agen.</p>
        @if ($bag->has('tanggal_estimasi'))<p class="galat">{{ $bag->first('tanggal_estimasi') }}</p>@endif
    </div>
    <div>
        <label for="status" class="label">Kabar dari agen</label>
        <select id="status" name="status" class="input">
            @foreach ($labelStatus as $k => $l)
                <option value="{{ $k }}" @selected($v('status', 'terjadwal') === $k)>{{ $l }}</option>
            @endforeach
        </select>
        <p class="bantuan">Pilih keadaan terbaru yang diberitahukan agen.</p>
        @if ($bag->has('status'))<p class="galat">{{ $bag->first('status') }}</p>@endif
    </div>

    <details {{ $bag->has('jam_estimasi') || $bag->has('perkiraan_jumlah') || $bag->has('sumber_info') || $bag->has('catatan') ? 'open' : '' }}>
        <summary class="min-h-12 cursor-pointer py-3 font-semibold">Isi tambahan (kalau perlu)</summary>
        <div class="space-y-4 pb-2">
            <div>
                <label for="jam_estimasi" class="label">Perkiraan waktu datang</label>
                <input id="jam_estimasi" type="time" name="jam_estimasi" value="{{ $v('jam_estimasi') }}" class="input {{ $bag->has('jam_estimasi') ? 'input-salah' : '' }}">
                <p class="bantuan">Boleh dikosongkan jika agen belum memberi tahu waktunya.</p>
                @if ($bag->has('jam_estimasi'))<p class="galat">{{ $bag->first('jam_estimasi') }}</p>@endif
            </div>
            <div>
                <label for="perkiraan_jumlah" class="label">Kira-kira jumlah tabung</label>
                <input id="perkiraan_jumlah" type="number" inputmode="numeric" min="0" name="perkiraan_jumlah" value="{{ $v('perkiraan_jumlah') }}" class="input tabular-nums {{ $bag->has('perkiraan_jumlah') ? 'input-salah' : '' }}" placeholder="mis. 112">
                <p class="bantuan">Isi jika agen sudah memberi perkiraan jumlahnya.</p>
                @if ($bag->has('perkiraan_jumlah'))<p class="galat">{{ $bag->first('perkiraan_jumlah') }}</p>@endif
            </div>
            <div>
                <label for="sumber_info" class="label">Dari mana kabar ini?</label>
                <input id="sumber_info" name="sumber_info" maxlength="100" value="{{ $v('sumber_info') }}" class="input" placeholder="mis. list harian agen, via WhatsApp">
                <p class="bantuan">Contoh: pesan WhatsApp dari agen.</p>
            </div>
            <div>
                <label for="catatan_jadwal" class="label">Catatan</label>
                <input id="catatan_jadwal" name="catatan" maxlength="255" value="{{ $v('catatan') }}" class="input" placeholder="mis. mobil agen terlambat">
            </div>
        </div>
    </details>

    <div class="flex gap-3 {{ $edit ? 'flex-col-reverse sm:flex-row sm:justify-end' : '' }}">
        @if ($edit)<a href="{{ route('stok.index') }}#jadwal" class="tombol-sekunder min-h-12">Batal</a>@endif
        <button class="tombol-utama min-h-12 {{ $edit ? '' : 'w-full' }}">{{ $edit ? 'Simpan perubahan' : 'Simpan jadwal' }}</button>
    </div>
</form>
