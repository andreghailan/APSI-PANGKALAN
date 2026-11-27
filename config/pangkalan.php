<?php

return [
    'nama' => env('PANGKALAN_NAMA', 'Pangkalan Abdul Rahim'),

    // Harga jual per tabung yang terisi otomatis di formulir transaksi (boleh diubah per transaksi).
    'harga_default' => (int) env('PANGKALAN_HARGA_DEFAULT', 18000),

    // Stok di bawah atau sama dengan angka ini ditandai "menipis" di Beranda.
    'stok_minimum' => (int) env('PANGKALAN_STOK_MINIMUM', 20),

    // Nomor WhatsApp pangkalan (format 62812xxxx) untuk tombol "Hubungi pangkalan" di halaman publik. Kosong = tombol disembunyikan.
    'whatsapp' => env('PANGKALAN_WA'),
    'alamat' => env('PANGKALAN_ALAMAT'),

    // Satu-satunya role pada sistem (A-01 Pemilik/Pengelola).
    'role_pemilik' => 'pemilik',
];
