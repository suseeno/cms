<?php

/*
| Modul dan jenis website. Menambah jenis website baru cukup dengan menambah satu
| entri di 'jenis': pilih modulnya, halaman awalnya, dan tipe kontennya.
*/

return [
    'penanda' => storage_path('app/terpasang'),

    'modul' => [
        'situs' => ['nama' => 'Website', 'ket' => 'Halaman, menu, tipe konten, dan formulir kontak.'],
        'blog' => ['nama' => 'Blog / berita', 'ket' => 'Artikel dan kategori.'],
        'toko' => ['nama' => 'Toko online', 'ket' => 'Katalog, keranjang, checkout, dan pesanan.'],
        'kasir' => ['nama' => 'Kasir (POS)', 'ket' => 'Layar kasir, shift, struk, dan stok.'],
    ],

    'jenis' => [
        'perusahaan' => [
            'nama' => 'Company profile', 'ket' => 'Profil, layanan, portofolio, berita, dan kontak.',
            'modul' => ['situs', 'blog'], 'halaman' => ['beranda', 'tentang', 'kontak'],
            'tipe' => [
                ['nama' => 'Layanan', 'slug' => 'layanan', 'ikon' => 'heroicon-o-briefcase', 'kolom' => []],
                ['nama' => 'Portofolio', 'slug' => 'portofolio', 'ikon' => 'heroicon-o-photo', 'kolom' => [
                    ['label' => 'Klien', 'kunci' => 'klien', 'jenis' => 'teks'],
                    ['label' => 'Tahun', 'kunci' => 'tahun', 'jenis' => 'angka'],
                ]],
            ],
        ],
        'toko' => [
            'nama' => 'Toko online', 'ket' => 'Katalog, keranjang, checkout, dan blog.',
            'modul' => ['situs', 'toko', 'blog'], 'halaman' => ['beranda', 'tentang', 'kontak'], 'tipe' => [],
        ],
        'kasir' => [
            'nama' => 'Kasir (POS)', 'ket' => 'Hanya aplikasi kasir dan stok, tanpa website.',
            'modul' => ['kasir'], 'halaman' => [], 'tipe' => [],
        ],
        'toko_kasir' => [
            'nama' => 'Toko online + kasir', 'ket' => 'Stok toko fisik dan online jadi satu.',
            'modul' => ['situs', 'toko', 'kasir'], 'halaman' => ['beranda', 'tentang', 'kontak'], 'tipe' => [],
        ],
        'blog' => [
            'nama' => 'Blog / portal berita', 'ket' => 'Artikel, kategori, dan halaman.',
            'modul' => ['situs', 'blog'], 'halaman' => ['beranda', 'tentang', 'kontak'], 'tipe' => [],
        ],
        'sekolah' => [
            'nama' => 'Sekolah / yayasan', 'ket' => 'Unit pendidikan, guru, berita, dan kontak.',
            'modul' => ['situs', 'blog'], 'halaman' => ['beranda', 'tentang', 'kontak'],
            'tipe' => [
                ['nama' => 'Unit Pendidikan', 'slug' => 'unit-pendidikan', 'ikon' => 'heroicon-o-academic-cap', 'kolom' => [
                    ['label' => 'Jenjang', 'kunci' => 'jenjang', 'jenis' => 'teks'],
                ]],
                ['nama' => 'Guru', 'slug' => 'guru', 'ikon' => 'heroicon-o-user-group', 'kolom' => [
                    ['label' => 'Mata pelajaran', 'kunci' => 'mata_pelajaran', 'jenis' => 'teks'],
                ]],
            ],
        ],
        'kustom' => [
            'nama' => 'Kustom', 'ket' => 'Mulai dari satu halaman, sisanya Anda atur sendiri.',
            'modul' => ['situs'], 'halaman' => ['beranda'], 'tipe' => [],
        ],
    ],

    'slug_terlarang' => ['admin', 'kasir', 'blog', 'toko', 'keranjang', 'checkout', 'pesanan', 'pasang', 'media', 'build', 'up', 'kirim-pesan', 'livewire', 'filament', 'storage', 'struk', 'bukti', 'css', 'js', 'fonts', 'sitemap.xml', 'vendor'],

    'pengaturan' => [
        'nama_situs' => 'Website Baru', 'slogan' => '', 'deskripsi' => '', 'logo' => null, 'ikon' => null,
        'jenis' => 'kustom', 'modul' => ['situs'],
        'warna' => '#1d4ed8', 'huruf' => 'modern', 'sudut' => 'lembut',
        'telepon' => '', 'whatsapp' => '', 'email' => '', 'alamat' => '', 'jam' => '',
        'instagram' => '', 'facebook' => '', 'tiktok' => '', 'youtube' => '', 'teks_kaki' => '', 'sembunyikan_google' => true,
        'pajak' => 0, 'ongkir' => 0, 'metode_toko' => ['transfer', 'whatsapp'], 'rekening' => '', 'struk_kaki' => 'Terima kasih', 'lebar_struk' => '58',
        'menu_utama' => [], 'menu_kaki' => [], 'menu_admin' => [],
    ],

    'metode' => ['tunai' => 'Tunai', 'qris' => 'QRIS', 'debit' => 'Kartu debit', 'transfer' => 'Transfer bank', 'cod' => 'Bayar di tempat', 'whatsapp' => 'Konfirmasi lewat WhatsApp'],
    'metode_kasir' => ['tunai', 'qris', 'debit', 'transfer'],
    'status' => ['menunggu' => 'Menunggu pembayaran', 'diproses' => 'Diproses', 'dikirim' => 'Dikirim', 'selesai' => 'Selesai', 'batal' => 'Dibatalkan'],
    'peran' => ['admin' => 'Admin (semua akses)', 'editor' => 'Editor (isi website)', 'kasir' => 'Kasir (hanya layar kasir)'],
];
