# Sistem Penjualan & Stok Gas LPG 3 Kg — Pangkalan Abdul Rahim

Website berbasis **Laravel 12 + Blade + Tailwind CSS + Alpine.js** untuk pemilik/pengelola pangkalan. Dibangun dari hasil observasi dan analisis TAHAP 2–5 (temuan T-01 s.d. T-04, use case UC-01 s.d. UC-04, kebutuhan FR-01 s.d. FR-13 dan NFR-01 s.d. NFR-03).

## Tujuan sistem

1. Mencatat dan mencari data penjualan serta stok secara terstruktur (menggantikan catatan HP/WhatsApp).
2. Mengurangi miskomunikasi lewat **jatah, pengambil yang berhak, status, dan sisa jatah**.
3. Mencatat stok dan jadwal gas yang sudah diketahui dari agen, lalu menyampaikannya ke pelanggan dengan cepat (**teks ringkasan siap salin**).

Hanya ada **satu pengguna sistem: Pemilik/Pengelola** (wajib login). Pengecer/pelanggan *tidak punya akun*, tetapi bisa memakai **halaman awal publik yang hanya-baca** untuk mengecek jatahnya sendiri lewat nomor HP, melihat jadwal gas, dan status stok umum. Komunikasi lain tetap lewat WhatsApp/telepon. Di luar lingkup: tabung kosong, integrasi MAP Pertamina, notifikasi otomatis.

> Halaman publik adalah tambahan di luar rancangan awal dokumen (yang menyebut pelanggan bukan pengguna sistem). Tidak ada akun, form pemesanan, maupun perubahan data dari sisi pelanggan.

## Pemetaan masalah → fitur

| Temuan | Masalah | Jawaban di aplikasi |
|---|---|---|
| T-01 | Transaksi dicatat manual, sulit dicari saat ramai | **Catat Transaksi**, **Riwayat** (cari nama/kode/keterangan, filter tanggal & status), rekap harian/mingguan |
| T-02 | Pemesan ≠ pengambil, jatah tertunda, komplain | **Kelola Jatah**: pengambil yang berhak, sisa jatah & status otomatis, konfirmasi pengambil saat transaksi |
| T-03 | Jadwal gas dari agen baru keluar malam hari | **Jadwal gas** + **Salin Ringkasan** (jatah) dan **Salin Info Jadwal** |
| T-04 | Stok fisik ≠ stok tercatat | Stok otomatis, **Terima Gas**, **Sesuaikan Stok** (wajib beralasan), buku mutasi stok |

## Halaman

| Halaman | URL | Use case |
|---|---|---|
| **Beranda publik** (cek jatah lewat nomor HP, jadwal gas, status stok umum) | `/` | T-02, T-03 (pengecer) |
| Masuk pemilik | `/masuk` | FR-11 |
| Beranda pemilik (stok, penjualan hari ini, jatah aktif, jadwal terdekat) | `/beranda` | cek cepat saat ramai |
| Catat Transaksi (konfirmasi simpan + cek pengambil) | `/transaksi/baru` | UC-01 |
| Riwayat Penjualan (cari, filter, rekap, rincian, koreksi/batal) | `/riwayat` | UC-02 |
| Kelola Jatah (daftar, cari, tambah, ubah/batal, salin ringkasan) | `/jatah` | UC-03 |
| Stok & Jadwal (penerimaan, penyesuaian, jadwal gas) | `/stok` | UC-04 |
| Akun (ganti kata sandi) | `/akun` | FR-11 |

## Hak akses

Semua halaman kelola (Beranda pemilik, Catat Transaksi, Riwayat, Jatah, Stok & Jadwal, Akun) dijaga middleware `auth` dan `role:pemilik` (`app/Http/Middleware/EnsureUserHasRole.php`). Akun dengan role lain tidak bisa masuk (login ditolak) dan mendapat **403** bila memaksa membuka halaman. Tidak ada registrasi.

**Halaman publik (`/`) dan privasi pelanggan**
- Pencarian jatah memakai nomor HP yang **sama persis** dengan nomor pemesan atau pengambil di catatan (format `0812…`, `+62812…`, `62812…` dianggap sama). Nomor yang hanya mirip sebagian tidak cocok.
- Yang ditampilkan: nama pemesan, pengambil yang berhak, jumlah, sisa, dan status. **Tidak** ditampilkan: nomor telepon, catatan internal, riwayat transaksi, harga, data pelanggan lain, jumlah stok pasti, dan sumber info jadwal.
- Hanya jatah berjalan dan jatah selesai ≤ 14 hari yang tampil; jatah dibatalkan tidak tampil.
- Pencarian dibatasi **12 kali per menit per alamat IP** untuk mencegah penebakan nomor. Halaman memakai `noindex` agar tidak muncul di mesin pencari.
- Keterbatasan: siapa pun yang tahu nomor HP pelanggan bisa melihat jatah aktif nomor itu. Untuk data yang lebih sensitif, ganti dengan tautan pribadi per jatah.

## Rancangan database

| Tabel | Isi |
|---|---|
| `users` | akun pemilik (kolom `role`) |
| `penjualan` (D1) | tanggal, nama pembeli, jumlah tabung, harga, total, keterangan, `jatah_id` (opsional), status aktif/dibatalkan |
| `stok_mutasi` (D2) | buku stok tabung isi: stok awal, penerimaan, penjualan, koreksi, pembatalan, penyesuaian + alasan + `stok_sesudah` |
| `jatah` (D3) | pemesan, pengambil yang berhak, jumlah jatah, sisa jatah, status (belum/sebagian/sudah diambil/dibatalkan) |
| `jadwal_gas` (D4) | tanggal & jam estimasi, perkiraan jumlah, status (terjadwal/tertunda/tiba/dibatalkan), sumber info |

Semua perubahan stok/jatah berjalan dalam **transaksi database** (NFR-03) dan stok tidak pernah negatif (baris mutasi stok dan jatah dikunci saat ditulis).

## Struktur kode (MVC)

```
app/
  Http/Controllers/   Auth/LoginController, BerandaPublikController, BerandaController, PenjualanController,
                      JatahController, StokController, JadwalController, AkunController
  Http/Middleware/    EnsureUserHasRole
  Http/Requests/      LoginRequest, CekJatahRequest, PenjualanRequest, JatahRequest, PenerimaanRequest,
                      PenyesuaianRequest, JadwalRequest, PembatalanRequest, AkunRequest
  Models/             User, Penjualan, Jatah, StokMutasi, JadwalGas   (relasi Eloquent)
  Services/           StokService, PenjualanService, JatahService, RekapService, RingkasanService,
                      CekJatahService (pencarian jatah publik)
  Exceptions/         AturanBisnisException
  helpers.php         rupiah(), tgl(), nomor_wa()
database/
  migrations/         users, penjualan, stok_mutasi, jatah, jadwal_gas
  seeders/            DatabaseSeeder (data realistis 4 minggu)
resources/views/      layouts, components, publik, auth, penjualan, jatah, stok, akun, errors, pagination
routes/web.php
tests/Feature/        55 test (akses, halaman publik, penjualan, jatah, stok & jadwal, seeder + render halaman)
```

Aturan bisnis ada di **Service**, controller dan form request tetap tipis.

## Instalasi di lokal (MySQL)

Prasyarat: **PHP ≥ 8.2** (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `ctype`, `json`, `tokenizer`, `xml`), **Composer**, **MySQL/MariaDB**. Node.js **tidak diperlukan** karena CSS dan Alpine.js sudah ikut di `public/`.

```bash
# 1. Pasang dependensi
composer install

# 2. Konfigurasi
cp .env.example .env
php artisan key:generate

# 3. Buat database di MySQL
mysql -u root -p -e "CREATE DATABASE pangkalan_abdul_rahim CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
#    lalu sesuaikan DB_USERNAME / DB_PASSWORD di file .env

# 4. Tabel + data contoh
php artisan migrate --seed          # atau: php artisan migrate:fresh --seed (mengulang dari nol)

# 5. Jalankan
php artisan migrate --seed                   # buka http://127.0.0.1:8000
```

Halaman awal `http://127.0.0.1:8000` bisa langsung dicoba dengan nomor contoh `0813-4410-7721` (Bu Rohana) atau `0811-7788-3210` (Bu Siti). Halaman pemilik ada di `/masuk`. Akun contoh (dibuat seeder):

| Email | Kata sandi |
|---|---|
| `abdulrahim@pangkalan.test` | `pangkalan123` |

**Ganti kata sandi** lewat menu Akun sebelum dipakai sungguhan.

Pengaturan di `.env`: `PANGKALAN_HARGA_DEFAULT` (harga awal di form, default 18000), `PANGKALAN_STOK_MINIMUM` (batas label "stok menipis", default 20), serta `PANGKALAN_WA` (nomor WhatsApp pangkalan, format `62812xxxxxxx`) dan `PANGKALAN_ALAMAT` yang tampil di halaman publik bila diisi.

### Tanpa MySQL (opsional, SQLite)

Di `.env` ubah `DB_CONNECTION=sqlite`, hapus baris `DB_HOST/PORT/DATABASE/USERNAME/PASSWORD`, lalu `touch database/database.sqlite` dan `php artisan migrate --seed`.

## Menjalankan test

```bash
php artisan test
```

Test memakai SQLite di memori (lihat `phpunit.xml`), tidak menyentuh database MySQL Anda. Ekstensi `pdo_sqlite` diperlukan.

## Data contoh (seeder)

Dibuat relatif terhadap tanggal hari ini lewat service aplikasi, sehingga stok, sisa jatah, dan status selalu konsisten:

- 4 minggu penjualan harian (±530 transaksi), harga Rp 18.000 dan Rp 20.000 untuk diantar.
- Penerimaan 112 tabung dari agen tiap Senin & Kamis, sebuah penyesuaian stok (tabung bocor).
- 11 jatah: pemesan = pengambil, pemesan ≠ pengambil (anak/suami/karyawan/sopir), belum/sebagian/sudah diambil, dan satu dibatalkan.
- Contoh pembatalan dan koreksi transaksi, serta jadwal gas terjadwal/tertunda/tiba.

## Catatan pengembangan

- Mengubah tampilan: edit file di `resources/`, lalu `npm install && npm run build:css` untuk membangun ulang `public/css/app.css` (Tailwind 3). Alpine.js ada di `public/js/alpine.min.js`.
- Font Plus Jakarta Sans dimuat dari Google Fonts; bila offline, tampilan memakai font sistem.
