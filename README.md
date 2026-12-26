# CMS Serbaguna

Satu CMS untuk company profile, blog, toko online, kasir (POS), sekolah, dan website lain. Dibuat dengan Laravel 13, Filament 5, dan MySQL.

## Memasang di hosting

Kebutuhan: PHP 8.3 ke atas (ekstensi pdo_mysql, intl, gd, mbstring, fileinfo, zip), MySQL atau MariaDB, dan Apache dengan mod_rewrite.

1. Buat database MySQL kosong di panel hosting.
2. Unggah dan ekstrak paket siap pasang ke folder domain. Kalau bisa, arahkan domain ke folder `public`. Kalau tidak, taruh semua isinya di `public_html`; `.htaccess` sudah mengaturnya.
3. Segera buka domainnya. Halaman pemasangan muncul sendiri. Pilih jenis website, isi akun admin dan data database.

Selesai. Panel admin ada di `/admin` dan layar kasir di `/kasir`. Untuk website berikutnya, ulangi dengan database baru.

Pakai HTTPS. Di Nginx, `.htaccess` tidak berlaku: domain wajib diarahkan ke folder `public`.

## Menyesuaikan isi

- **Pengaturan > Modul**: nyalakan atau matikan website, blog, toko, dan kasir.
- **Penyusun menu**: menu atas, menu bawah, submenu, serta nama dan urutan menu panel admin.
- **Tipe konten**: buat jenis isi sendiri (Properti, Dokter, Lowongan) lengkap dengan kolomnya.
- **Halaman**: susun dari blok.
- **Pengaturan > Identitas**: matikan "Sembunyikan dari Google" kalau website sudah siap.

Jenis website baru ditambahkan di `config/cms.php`, bagian `jenis`.

## Mengembangkan

```bash
composer install
npm install
npm run build
php artisan serve
```

Tes memakai database MySQL terpisah bernama `cms_uji`: `composer test`.

Lupa kata sandi admin: `php artisan cms:sandi email@anda.com`.

## Cadangan

Cadangkan database, folder `public/media`, `storage/app`, dan berkas `.env`.
