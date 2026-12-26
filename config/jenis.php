<?php

/*
| Jenis website siap pakai. Format tiap jenis sama dengan berkas susunan yang diunduh dari
| panel (Jenis website > Unduh susunan), jadi susunan sendiri bisa ditempel di sini.
| Isi halaman hanya petunjuk pengisian, bukan data karangan.
*/

$k = function (string $label, string $jenis = 'teks', array $lain = []): array {
    return ['label' => $label, 'kunci' => trim(preg_replace('/[^a-z0-9]+/', '_', strtolower($label)), '_'), 'jenis' => $jenis, ...$lain];
};
$w = fn (string $label, string $jenis = 'teks', array $lain = []) => $k($label, $jenis, ['wajib' => true, ...$lain]);
$bagian = fn (string $label) => $k($label, 'bagian');
$b = fn (string $type, array $data = []) => ['type' => $type, 'data' => $data];
$hero = fn (string $judul, string $teks, string $tombol, string $tautan) => $b('hero', ['judul' => $judul, 'teks' => $teks, 'tombol' => $tombol, 'tautan' => $tautan, 'gambar' => null, 'gaya' => 'samping']);
$daftar = fn (string $judul, array $butir) => $b('daftar', ['judul' => $judul, 'butir' => array_map(fn ($j) => ['judul' => $j, 'teks' => 'Tulis penjelasannya di sini.'], $butir)]);
$tipe = fn (string $nama, string $slug, string $ikon, array $kolom = [], array $lain = []) => ['nama' => $nama, 'slug' => $slug, 'ikon' => "heroicon-o-$ikon", 'kolom' => $kolom, ...$lain];
$entri = fn (string $judul, string $slug, int $n = 6) => $b('entri', ['judul' => $judul, 'tipe' => $slug, 'jumlah' => $n]);
$form = fn (string $slug, string $judul = '') => $b('formulir', ['judul' => $judul, 'formulir' => $slug]);
$beranda = fn (array ...$blok) => ['judul' => 'Beranda', 'slug' => 'beranda', 'beranda' => true, 'blok' => $blok];
$hal = fn (string $judul, string $slug, array ...$blok) => ['judul' => $judul, 'slug' => $slug, 'blok' => $blok];
$tentang = $hal('Tentang', 'tentang', $b('teks', ['judul' => 'Tentang kami', 'isi' => '<p>Ceritakan siapa Anda, kapan mulai, dan apa yang membuat orang bisa percaya.</p>']), $b('ajakan', ['judul' => 'Ada yang ingin ditanyakan?', 'teks' => '', 'tombol' => 'Hubungi kami', 'tautan' => '/kontak']));
$kontak = $hal('Kontak', 'kontak', $b('kontak', ['judul' => 'Kontak', 'teks' => 'Kirim pesan lewat formulir ini, nanti kami balas.', 'peta' => null]));
$artikel = $b('artikel', ['judul' => 'Berita terbaru', 'jumlah' => 3]);
$produk = fn (string $judul = 'Produk terbaru') => $b('produk', ['judul' => $judul, 'jumlah' => 8]);
$ajak = fn (string $judul, string $tombol, string $tautan) => $b('ajakan', ['judul' => $judul, 'teks' => '', 'tombol' => $tombol, 'tautan' => $tautan]);
$orang = [$w('Nama lengkap'), $w('Nomor WhatsApp', 'telepon')];

return [
    'perusahaan' => [
        'nama' => 'Company profile', 'kelompok' => 'Usaha dan jasa', 'ket' => 'Profil, layanan, portofolio, berita, dan kontak.',
        'modul' => ['situs', 'blog'],
        'tipe' => [$tipe('Layanan', 'layanan', 'briefcase'), $tipe('Portofolio', 'portofolio', 'photo', [$k('Klien'), $k('Tahun', 'angka')])],
        'halaman' => [$beranda($hero('Tulis kalimat utama perusahaan Anda', 'Jelaskan apa yang Anda kerjakan dan untuk siapa.', 'Hubungi kami', '/kontak'), $entri('Layanan', 'layanan'), $entri('Portofolio', 'portofolio'), $artikel, $ajak('Punya kebutuhan serupa?', 'Hubungi kami', '/kontak')), $tentang, $kontak],
    ],
    'jasa' => [
        'nama' => 'Jasa dan bengkel', 'kelompok' => 'Usaha dan jasa', 'ket' => 'Daftar layanan dengan harga dan formulir booking.',
        'modul' => ['situs', 'formulir'],
        'tipe' => [$tipe('Layanan', 'layanan', 'wrench-screwdriver', [$k('Harga mulai', 'harga'), $k('Lama pengerjaan')])],
        'formulir' => [['nama' => 'Booking Layanan', 'slug' => 'booking', 'awalan' => 'BK', 'tombol' => 'Booking', 'kolom_cek' => 'nomor_whatsapp', 'status' => ['Baru', 'Dijadwalkan', 'Dikerjakan', 'Selesai', 'Batal'], 'kolom' => [...$orang, $w('Layanan', 'entri', ['tipe' => 'layanan']), $w('Tanggal', 'tanggal'), $k('Keluhan atau catatan', 'paragraf')]]],
        'halaman' => [$beranda($hero('Tulis layanan utama Anda di sini', 'Sebutkan area layanan dan keunggulannya.', 'Booking sekarang', '/formulir/booking'), $entri('Layanan', 'layanan'), $daftar('Cara booking', ['Pilih layanan', 'Tentukan tanggal', 'Kami konfirmasi']), $ajak('Siap dijadwalkan?', 'Booking sekarang', '/formulir/booking')), $tentang, $kontak],
    ],
    'kontraktor' => [
        'nama' => 'Kontraktor dan arsitek', 'kelompok' => 'Usaha dan jasa', 'ket' => 'Proyek, layanan, dan permintaan penawaran.',
        'modul' => ['situs', 'formulir'],
        'tipe' => [$tipe('Proyek', 'proyek', 'building-office', [$k('Lokasi'), $k('Luas'), $k('Tahun', 'angka'), $k('Status', 'pilihan', ['pilihan' => ['Berjalan', 'Selesai']])]), $tipe('Layanan', 'layanan', 'briefcase')],
        'formulir' => [['nama' => 'Minta Penawaran', 'slug' => 'penawaran', 'awalan' => 'PN', 'tombol' => 'Kirim permintaan', 'kolom_cek' => 'nomor_whatsapp', 'status' => ['Baru', 'Survei', 'Penawaran dikirim', 'Deal', 'Tidak lanjut'], 'kolom' => [...$orang, $w('Lokasi proyek'), $w('Jenis pekerjaan', 'pilihan', ['pilihan' => ['Bangun baru', 'Renovasi', 'Desain saja']]), $k('Perkiraan luas'), $w('Kebutuhan', 'paragraf'), $k('Gambar atau foto lokasi', 'berkas')]]],
        'halaman' => [$beranda($hero('Tulis kalimat utama Anda di sini', 'Jelaskan jenis bangunan yang biasa dikerjakan.', 'Minta penawaran', '/formulir/penawaran'), $entri('Proyek', 'proyek'), $entri('Layanan', 'layanan'), $ajak('Punya rencana membangun?', 'Minta penawaran', '/formulir/penawaran')), $tentang, $kontak],
    ],
    'properti' => [
        'nama' => 'Properti', 'kelompok' => 'Usaha dan jasa', 'ket' => 'Daftar rumah, tanah, atau ruko dan jadwal survei.',
        'modul' => ['situs', 'formulir'],
        'tipe' => [$tipe('Properti', 'properti', 'home-modern', [$k('Harga', 'harga'), $k('Lokasi'), $k('Jenis', 'pilihan', ['pilihan' => ['Rumah', 'Tanah', 'Ruko', 'Apartemen']]), $k('Luas tanah'), $k('Luas bangunan'), $k('Kamar tidur', 'angka'), $k('Kamar mandi', 'angka'), $k('Sertifikat')])],
        'formulir' => [['nama' => 'Jadwalkan Survei', 'slug' => 'survei', 'awalan' => 'SV', 'tombol' => 'Jadwalkan', 'kolom_cek' => 'nomor_whatsapp', 'status' => ['Baru', 'Dijadwalkan', 'Selesai', 'Batal'], 'kolom' => [...$orang, $w('Properti', 'entri', ['tipe' => 'properti']), $w('Tanggal survei', 'tanggal'), $k('Catatan', 'paragraf')]]],
        'halaman' => [$beranda($hero('Temukan properti yang pas', 'Tulis area dan jenis properti yang Anda tawarkan.', 'Lihat properti', '/properti'), $entri('Properti terbaru', 'properti'), $ajak('Mau lihat langsung?', 'Jadwalkan survei', '/formulir/survei')), $tentang, $kontak],
    ],
    'travel' => [
        'nama' => 'Travel dan wisata', 'kelompok' => 'Usaha dan jasa', 'ket' => 'Paket perjalanan dan pemesanan.',
        'modul' => ['situs', 'formulir', 'blog'],
        'tipe' => [$tipe('Paket', 'paket', 'map-pin', [$k('Harga per orang', 'harga'), $k('Durasi'), $k('Berangkat dari'), $k('Termasuk', 'paragraf')])],
        'formulir' => [['nama' => 'Pesan Paket', 'slug' => 'pesan-paket', 'awalan' => 'TR', 'tombol' => 'Pesan', 'kolom_cek' => 'nomor_whatsapp', 'status' => ['Baru', 'Dikonfirmasi', 'Lunas', 'Selesai', 'Batal'], 'kolom' => [...$orang, $w('Paket', 'entri', ['tipe' => 'paket']), $w('Tanggal berangkat', 'tanggal'), $w('Jumlah peserta', 'angka'), $k('Permintaan khusus', 'paragraf')]]],
        'halaman' => [$beranda($hero('Tulis tujuan andalan Anda', 'Jelaskan jenis perjalanan yang Anda layani.', 'Lihat paket', '/paket'), $entri('Paket perjalanan', 'paket'), $b('tanya', ['judul' => 'Pertanyaan umum', 'butir' => []]), $artikel), $tentang, $kontak],
    ],
    'rental' => [
        'nama' => 'Rental', 'kelompok' => 'Usaha dan jasa', 'ket' => 'Kendaraan, alat, atau perlengkapan yang disewakan.',
        'modul' => ['situs', 'formulir'],
        'tipe' => [$tipe('Unit', 'unit', 'truck', [$k('Harga per hari', 'harga'), $k('Kapasitas'), $k('Syarat sewa', 'paragraf')])],
        'formulir' => [['nama' => 'Sewa Unit', 'slug' => 'sewa', 'awalan' => 'SW', 'tombol' => 'Ajukan sewa', 'kolom_cek' => 'nomor_whatsapp', 'status' => ['Baru', 'Disetujui', 'Sedang disewa', 'Selesai', 'Batal'], 'kolom' => [...$orang, $w('Unit', 'entri', ['tipe' => 'unit']), $w('Mulai sewa', 'tanggal'), $w('Selesai sewa', 'tanggal'), $k('Catatan', 'paragraf')]]],
        'halaman' => [$beranda($hero('Tulis apa yang Anda sewakan', 'Sebutkan area layanan dan jam operasional.', 'Lihat unit', '/unit'), $entri('Unit tersedia', 'unit'), $ajak('Sudah tahu tanggalnya?', 'Ajukan sewa', '/formulir/sewa')), $tentang, $kontak],
    ],

    'toko' => [
        'nama' => 'Toko online', 'kelompok' => 'Jualan', 'ket' => 'Katalog, keranjang, checkout, dan blog.',
        'modul' => ['situs', 'toko', 'blog'],
        'halaman' => [$beranda($hero('Tulis kalimat utama toko Anda', 'Jelaskan apa yang Anda jual dan untuk siapa.', 'Lihat produk', '/toko'), $produk(), $artikel), $tentang, $kontak],
    ],
    'toko_bangunan' => [
        'nama' => 'Toko bangunan', 'kelompok' => 'Jualan', 'ket' => 'Satuan sak, dus, dan batang, harga grosir, tempo, kasir, dan minta penawaran.',
        'modul' => ['situs', 'toko', 'kasir', 'formulir'],
        'kategori_produk' => ['Semen dan pasir', 'Besi dan baja', 'Cat', 'Keramik', 'Pipa dan saniter', 'Listrik', 'Kayu dan triplek', 'Alat tukang'],
        'formulir' => [['nama' => 'Minta Penawaran', 'slug' => 'penawaran', 'awalan' => 'PN', 'tombol' => 'Kirim permintaan', 'kolom_cek' => 'nomor_whatsapp', 'status' => ['Baru', 'Penawaran dikirim', 'Jadi pesan', 'Tidak lanjut'], 'kolom' => [...$orang, $k('Nama proyek atau perusahaan'), $w('Alamat pengiriman', 'paragraf'), $w('Daftar barang dan jumlah', 'paragraf'), $k('Foto daftar belanja', 'berkas'), $k('Dibutuhkan tanggal', 'tanggal')]]],
        'halaman' => [$beranda($hero('Bahan bangunan untuk rumah dan proyek', 'Tulis area pengiriman dan jam buka toko.', 'Lihat produk', '/toko'), $produk('Produk'), $daftar('Belanja di sini', ['Bisa grosir', 'Bisa dikirim', 'Bisa minta penawaran']), $ajak('Belanja untuk proyek?', 'Minta penawaran', '/formulir/penawaran')), $tentang, $kontak],
        'pengaturan' => ['warna' => '#b4430f', 'metode_kasir' => ['tunai', 'qris', 'debit', 'transfer', 'tempo']],
    ],
    'toko_kasir' => [
        'nama' => 'Toko online + kasir', 'kelompok' => 'Jualan', 'ket' => 'Stok toko fisik dan online jadi satu.',
        'modul' => ['situs', 'toko', 'kasir'],
        'halaman' => [$beranda($hero('Tulis kalimat utama toko Anda', 'Jelaskan apa yang Anda jual dan untuk siapa.', 'Lihat produk', '/toko'), $produk()), $tentang, $kontak],
    ],
    'restoran' => [
        'nama' => 'Restoran dan kafe', 'kelompok' => 'Jualan', 'ket' => 'Menu, pesan online, kasir, dan reservasi meja.',
        'modul' => ['situs', 'toko', 'kasir', 'formulir'], 'kategori_produk' => ['Makanan', 'Minuman', 'Camilan'],
        'formulir' => [['nama' => 'Reservasi Meja', 'slug' => 'reservasi', 'awalan' => 'RS', 'tombol' => 'Reservasi', 'kolom_cek' => 'nomor_whatsapp', 'status' => ['Baru', 'Dikonfirmasi', 'Selesai', 'Batal'], 'kolom' => [...$orang, $w('Tanggal', 'tanggal'), $w('Jam', 'teks'), $w('Jumlah orang', 'angka'), $k('Catatan', 'paragraf')]]],
        'halaman' => [$beranda($hero('Tulis menu andalan Anda', 'Ceritakan suasana atau ciri khas masakannya.', 'Lihat menu', '/toko'), $produk('Menu'), $b('galeri', ['judul' => 'Suasana', 'foto' => []]), $ajak('Mau datang beramai-ramai?', 'Reservasi meja', '/formulir/reservasi')), $tentang, $kontak],
        'pengaturan' => ['warna' => '#9a3412', 'label_toko' => 'Menu'],
    ],
    'kasir' => [
        'nama' => 'Kasir (POS)', 'kelompok' => 'Jualan', 'ket' => 'Hanya aplikasi kasir dan stok, tanpa website.', 'modul' => ['kasir'],
    ],

    'pmb' => [
        'nama' => 'PMB / PPDB sekolah', 'kelompok' => 'Pendidikan', 'ket' => 'Pendaftaran siswa baru online, unggah berkas, dan cek status.',
        'modul' => ['situs', 'formulir', 'blog'],
        'tipe' => [$tipe('Program', 'program', 'academic-cap', [$k('Kuota', 'angka'), $k('Biaya pendaftaran', 'harga')]), $tipe('Jadwal', 'jadwal', 'calendar-days', [$k('Mulai', 'tanggal'), $k('Selesai', 'tanggal')], ['halaman_detail' => false])],
        'formulir' => [['nama' => 'Pendaftaran Siswa Baru', 'slug' => 'pendaftaran', 'awalan' => 'PMB', 'tombol' => 'Kirim pendaftaran', 'kolom_cek' => 'tanggal_lahir', 'pembuka' => 'Siapkan foto atau PDF kartu keluarga dan pas foto sebelum mengisi.', 'pesan_selesai' => 'Simpan nomor pendaftaran ini. Panitia akan memeriksa berkas Anda, dan hasilnya bisa dilihat di halaman ini.',
            'status' => ['Baru', 'Berkas kurang', 'Terverifikasi', 'Diterima', 'Cadangan', 'Tidak diterima'],
            'kolom' => [$bagian('Calon siswa'), $w('Nama lengkap'), $w('Jenis kelamin', 'pilihan', ['pilihan' => ['Laki-laki', 'Perempuan']]), $w('Tempat lahir'), $w('Tanggal lahir', 'tanggal'), $k('NISN'), $w('Asal sekolah'), $w('Program pilihan', 'entri', ['tipe' => 'program']),
                $bagian('Orang tua atau wali'), $w('Nama orang tua atau wali'), $w('Nomor WhatsApp', 'telepon'), $k('Email', 'email'), $w('Alamat', 'paragraf'),
                $bagian('Berkas'), $w('Pas foto', 'berkas'), $w('Kartu keluarga', 'berkas'), $k('Ijazah atau rapor', 'berkas'), $w('Data yang saya isi benar', 'setuju')]]],
        'halaman' => [$beranda($hero('Penerimaan siswa baru sudah dibuka', 'Tulis tahun ajaran dan batas pendaftarannya.', 'Daftar sekarang', '/formulir/pendaftaran'), $daftar('Alur pendaftaran', ['Isi formulir', 'Panitia memeriksa berkas', 'Lihat pengumuman']), $entri('Program', 'program'), $entri('Jadwal', 'jadwal'), $b('tanya', ['judul' => 'Pertanyaan umum', 'butir' => []]), $ajak('Sudah mendaftar?', 'Cek status', '/cek-status')), $tentang, $kontak],
        'pengaturan' => ['warna' => '#14633f', 'label_blog' => 'Pengumuman'],
    ],
    'sekolah' => [
        'nama' => 'Sekolah / yayasan', 'kelompok' => 'Pendidikan', 'ket' => 'Unit pendidikan, guru, berita, dan kontak.',
        'modul' => ['situs', 'blog'],
        'tipe' => [$tipe('Unit Pendidikan', 'unit-pendidikan', 'academic-cap', [$k('Jenjang')]), $tipe('Guru', 'guru', 'user-group', [$k('Mata pelajaran')])],
        'halaman' => [$beranda($hero('Tulis kalimat utama sekolah Anda', 'Jelaskan jenjang dan nilai yang dipegang.', 'Hubungi kami', '/kontak'), $entri('Unit pendidikan', 'unit-pendidikan'), $b('galeri', ['judul' => 'Kegiatan', 'foto' => []]), $artikel), $tentang, $kontak],
        'pengaturan' => ['warna' => '#14633f'],
    ],
    'kursus' => [
        'nama' => 'Kursus dan bimbel', 'kelompok' => 'Pendidikan', 'ket' => 'Kelas, pengajar, dan pendaftaran peserta.',
        'modul' => ['situs', 'formulir'],
        'tipe' => [$tipe('Kelas', 'kelas', 'book-open', [$k('Biaya', 'harga'), $k('Jadwal'), $k('Tingkat')]), $tipe('Pengajar', 'pengajar', 'user-group', [$k('Bidang')])],
        'formulir' => [['nama' => 'Daftar Kelas', 'slug' => 'daftar-kelas', 'awalan' => 'KL', 'tombol' => 'Daftar', 'kolom_cek' => 'nomor_whatsapp', 'status' => ['Baru', 'Menunggu pembayaran', 'Aktif', 'Selesai', 'Batal'], 'kolom' => [...$orang, $k('Email', 'email'), $w('Kelas', 'entri', ['tipe' => 'kelas']), $k('Pertanyaan', 'paragraf')]]],
        'halaman' => [$beranda($hero('Tulis apa yang bisa dipelajari di sini', 'Jelaskan untuk siapa kelasnya.', 'Lihat kelas', '/kelas'), $entri('Kelas', 'kelas'), $entri('Pengajar', 'pengajar'), $ajak('Siap mulai belajar?', 'Daftar kelas', '/formulir/daftar-kelas')), $tentang, $kontak],
    ],

    'klinik' => [
        'nama' => 'Klinik dan praktik', 'kelompok' => 'Layanan umum', 'ket' => 'Dokter, layanan, dan janji temu.',
        'modul' => ['situs', 'formulir', 'blog'],
        'tipe' => [$tipe('Dokter', 'dokter', 'user-group', [$k('Spesialis'), $k('Jadwal praktik', 'paragraf')]), $tipe('Layanan', 'layanan', 'heart')],
        'formulir' => [['nama' => 'Janji Temu', 'slug' => 'janji-temu', 'awalan' => 'JT', 'tombol' => 'Buat janji', 'kolom_cek' => 'nomor_whatsapp', 'status' => ['Baru', 'Dikonfirmasi', 'Selesai', 'Batal'], 'pembuka' => 'Untuk keadaan darurat, jangan memakai formulir ini. Langsung datang ke unit gawat darurat terdekat.', 'kolom' => [...$orang, $w('Dokter', 'entri', ['tipe' => 'dokter']), $w('Tanggal', 'tanggal'), $k('Catatan', 'paragraf')]]],
        'halaman' => [$beranda($hero('Tulis nama dan layanan klinik Anda', 'Sebutkan jam buka dan lokasinya.', 'Buat janji', '/formulir/janji-temu'), $entri('Dokter', 'dokter'), $entri('Layanan', 'layanan'), $artikel), $tentang, $kontak],
        'pengaturan' => ['warna' => '#0f6b74'],
    ],
    'desa' => [
        'nama' => 'Desa / kelurahan', 'kelompok' => 'Layanan umum', 'ket' => 'Profil desa, perangkat, berita, dan permohonan surat.',
        'modul' => ['situs', 'formulir', 'blog'],
        'tipe' => [$tipe('Perangkat Desa', 'perangkat-desa', 'user-group', [$k('Jabatan')]), $tipe('Potensi Desa', 'potensi-desa', 'star')],
        'formulir' => [['nama' => 'Permohonan Surat', 'slug' => 'permohonan-surat', 'awalan' => 'SRT', 'tombol' => 'Ajukan', 'kolom_cek' => 'nomor_whatsapp', 'status' => ['Baru', 'Diproses', 'Siap diambil', 'Selesai', 'Ditolak'], 'kolom' => [...$orang, $w('Alamat', 'paragraf'), $w('Jenis surat', 'pilihan', ['pilihan' => ['Keterangan domisili', 'Keterangan usaha', 'Pengantar']]), $w('Keperluan', 'paragraf')]]],
        'halaman' => [$beranda($hero('Selamat datang di website desa', 'Tulis nama desa dan kecamatannya.', 'Ajukan surat', '/formulir/permohonan-surat'), $artikel, $entri('Perangkat desa', 'perangkat-desa'), $entri('Potensi desa', 'potensi-desa')), $tentang, $kontak],
    ],
    'organisasi' => [
        'nama' => 'Organisasi / komunitas', 'kelompok' => 'Layanan umum', 'ket' => 'Kegiatan, pengurus, dan pendaftaran anggota.',
        'modul' => ['situs', 'formulir', 'blog'],
        'tipe' => [$tipe('Kegiatan', 'kegiatan', 'calendar-days', [$k('Tanggal', 'tanggal'), $k('Tempat')]), $tipe('Pengurus', 'pengurus', 'user-group', [$k('Jabatan')], ['halaman_detail' => false])],
        'formulir' => [['nama' => 'Pendaftaran Anggota', 'slug' => 'anggota', 'awalan' => 'AG', 'tombol' => 'Daftar', 'kolom_cek' => 'nomor_whatsapp', 'status' => ['Baru', 'Aktif', 'Nonaktif'], 'kolom' => [...$orang, $k('Email', 'email'), $w('Alamat', 'paragraf'), $k('Alasan bergabung', 'paragraf')]]],
        'halaman' => [$beranda($hero('Tulis tujuan organisasi Anda', 'Jelaskan siapa yang bisa bergabung.', 'Gabung', '/formulir/anggota'), $entri('Kegiatan', 'kegiatan'), $entri('Pengurus', 'pengurus'), $artikel), $tentang, $kontak],
    ],
    'acara' => [
        'nama' => 'Acara / seminar', 'kelompok' => 'Layanan umum', 'ket' => 'Susunan acara, pembicara, dan pendaftaran peserta.',
        'modul' => ['situs', 'formulir'],
        'tipe' => [$tipe('Pembicara', 'pembicara', 'user-group', [$k('Topik')]), $tipe('Susunan Acara', 'susunan-acara', 'calendar-days', [$k('Jam')], ['halaman_detail' => false])],
        'formulir' => [['nama' => 'Daftar Peserta', 'slug' => 'daftar-peserta', 'awalan' => 'EV', 'tombol' => 'Daftar', 'kolom_cek' => 'nomor_whatsapp', 'status' => ['Terdaftar', 'Hadir', 'Batal'], 'kolom' => [...$orang, $w('Email', 'email'), $k('Instansi')]]],
        'halaman' => [$beranda($hero('Tulis nama acara Anda', 'Tulis tanggal, jam, dan tempatnya.', 'Daftar', '/formulir/daftar-peserta'), $entri('Pembicara', 'pembicara'), $entri('Susunan acara', 'susunan-acara', 12), $form('daftar-peserta', 'Daftar sekarang')), $kontak],
    ],

    'portofolio' => [
        'nama' => 'Portofolio pribadi', 'kelompok' => 'Pribadi dan lainnya', 'ket' => 'Karya, pengalaman, dan kontak.',
        'modul' => ['situs'],
        'tipe' => [$tipe('Karya', 'karya', 'photo', [$k('Tahun', 'angka'), $k('Peran'), $k('Tautan', 'tautan')]), $tipe('Pengalaman', 'pengalaman', 'briefcase', [$k('Tempat'), $k('Periode')], ['halaman_detail' => false])],
        'halaman' => [$beranda($hero('Tulis nama dan keahlian Anda', 'Satu kalimat tentang pekerjaan Anda.', 'Lihat karya', '/karya'), $entri('Karya', 'karya'), $entri('Pengalaman', 'pengalaman')), $kontak],
    ],
    'blog' => [
        'nama' => 'Blog / portal berita', 'kelompok' => 'Pribadi dan lainnya', 'ket' => 'Artikel, kategori, dan halaman.',
        'modul' => ['situs', 'blog'],
        'halaman' => [$beranda($b('artikel', ['judul' => 'Tulisan terbaru', 'jumlah' => 12])), $tentang, $kontak],
    ],
    'kustom' => [
        'nama' => 'Kustom', 'kelompok' => 'Pribadi dan lainnya', 'ket' => 'Mulai dari satu halaman kosong, sisanya Anda atur sendiri.',
        'modul' => ['situs'],
        'halaman' => [$beranda($hero('Tulis kalimat utama website Anda', 'Jelaskan dalam satu atau dua kalimat.', '', ''))],
    ],
];
