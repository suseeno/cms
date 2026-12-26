<?php

/*
| Modul, pengaturan bawaan, dan pilihan tetap. Jenis website siap pakai ada di config/jenis.php.
*/

return [
    'penanda' => storage_path('app/terpasang'),

    'modul' => [
        'situs' => ['nama' => 'Website', 'ket' => 'Halaman, menu, tipe konten, dan formulir kontak.'],
        'blog' => ['nama' => 'Blog / berita', 'ket' => 'Artikel dan kategori.'],
        'formulir' => ['nama' => 'Formulir dan pendaftaran', 'ket' => 'PMB, booking, reservasi, atau formulir lain dengan status dan unggah berkas.'],
        'toko' => ['nama' => 'Toko online', 'ket' => 'Katalog, keranjang, checkout, dan pesanan.'],
        'kasir' => ['nama' => 'Kasir (POS)', 'ket' => 'Layar kasir, shift, struk, dan stok.'],
    ],

    // Naikkan setiap kali ada migrasi baru; pembaruan database berjalan sendiri.
    'versi' => 2,

    'slug_terlarang' => ['admin', 'kasir', 'blog', 'toko', 'keranjang', 'checkout', 'pesanan', 'pasang', 'media', 'build', 'up', 'kirim-pesan', 'livewire', 'filament', 'storage', 'struk', 'bukti', 'formulir', 'kiriman', 'cek-status', 'berkas', 'css', 'js', 'fonts', 'sitemap.xml', 'vendor'],

    'pengaturan' => [
        'nama_situs' => 'Website Baru', 'slogan' => '', 'deskripsi' => '', 'logo' => null, 'ikon' => null,
        'jenis' => 'kustom', 'modul' => ['situs'],
        'warna' => '#1d4ed8', 'huruf' => 'modern', 'sudut' => 'lembut',
        'telepon' => '', 'whatsapp' => '', 'email' => '', 'alamat' => '', 'jam' => '',
        'instagram' => '', 'facebook' => '', 'tiktok' => '', 'youtube' => '', 'teks_kaki' => '', 'sembunyikan_google' => true,
        'pajak' => 0, 'ongkir' => 0, 'metode_toko' => ['transfer', 'whatsapp'], 'rekening' => '', 'struk_kaki' => 'Terima kasih', 'lebar_struk' => '58',
        'metode_kasir' => ['tunai', 'qris', 'debit', 'transfer'], 'label_toko' => 'Toko', 'label_blog' => 'Berita',
        'menu_utama' => [], 'menu_kaki' => [], 'menu_admin' => [],
    ],

    'metode' => ['tempo' => 'Tempo (bayar nanti)', 'tunai' => 'Tunai', 'qris' => 'QRIS', 'debit' => 'Kartu debit', 'transfer' => 'Transfer bank', 'cod' => 'Bayar di tempat', 'whatsapp' => 'Konfirmasi lewat WhatsApp'],
    'status' => ['menunggu' => 'Menunggu pembayaran', 'diproses' => 'Diproses', 'dikirim' => 'Dikirim', 'selesai' => 'Selesai', 'batal' => 'Dibatalkan'],
    'peran' => ['admin' => 'Admin (semua akses)', 'editor' => 'Editor (isi website)', 'petugas' => 'Petugas (data formulir)', 'kasir' => 'Kasir (hanya layar kasir)'],
];
