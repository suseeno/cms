# CMS Serbaguna

Satu CMS untuk company profile, blog, toko online, kasir (POS), sekolah, dan website lain. Dibuat dengan Laravel 13, Filament 5, dan MySQL.

Demo (statis, data contoh, tidak ada yang tersimpan):
[toko bangunan](https://suseeno.github.io/cms/bangunan/) dan [kafe](https://suseeno.github.io/cms/)

## Memasang di hosting

Kebutuhan: PHP 8.3 ke atas (ekstensi pdo_mysql, intl, gd, mbstring, fileinfo, zip), MySQL atau MariaDB, dan Apache dengan mod_rewrite.

1. Buat database MySQL kosong di panel hosting.
2. Siapkan berkasnya: jalankan `composer install --no-dev` di folder ini, atau pakai paket siap pasang yang sudah berisi folder `vendor`. Unggah ke folder domain. Kalau bisa, arahkan domain ke folder `public`. Kalau tidak, taruh semua isinya di `public_html`; `.htaccess` sudah mengaturnya.
3. Segera buka domainnya. Halaman pemasangan muncul sendiri. Pilih jenis website, isi akun admin dan data database.

Selesai. Panel admin ada di `/admin` dan layar kasir di `/kasir`. Untuk website berikutnya, ulangi dengan database baru.

Pakai HTTPS. Di Nginx, `.htaccess` tidak berlaku: domain wajib diarahkan ke folder `public`.

## Menyesuaikan dengan website yang dibuat

- **Jenis website**: 21 jenis siap pakai, antara lain company profile, PMB/PPDB, toko bangunan, restoran, klinik, properti, travel, desa, dan acara. Bisa diganti kapan saja.
- **Pembuat formulir**: PMB, booking, reservasi, atau formulir lain. Kolomnya bebas, ada unggah berkas, kuota, jadwal buka, tahapan status, dan cek status oleh pengirim.
- **Tipe konten**: buat jenis isi sendiri (Properti, Dokter, Lowongan) lengkap dengan kolomnya.
- **Halaman**: susun dari blok. **Penyusun menu**: atur menu website dan menu panel admin.
- **Produk**: satu stok dengan banyak satuan (pcs, dus, sak), harga grosir, dan pembayaran tempo di kasir.
- **Impor dari Excel** di menu Produk: unduh contohnya, isi, lalu unggah. Bisa dipakai lagi untuk memperbarui harga.
- **Pengaturan**: modul, warna, huruf, istilah, kontak, dan cara bayar. Matikan "Sembunyikan dari Google" kalau website sudah siap.

### Memakai susunan sendiri untuk website berikutnya

Di **Jenis website**, tekan **Unduh susunan ini**. Berkas `.json` itu bisa dipilih di halaman pemasangan website baru, atau lewat **Pakai berkas susunan** di website yang sudah ada. Produk, artikel, foto, dan data pendaftar tidak ikut.

Jenis bawaan ada di `config/jenis.php` dengan format yang sama.

## Memperbarui versi

Cadangkan dulu, lalu timpa berkas lama dengan paket baru tanpa menghapus `.env`, `storage`, dan `public/media`. Database diperbarui sendiri saat website dibuka.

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

## Memperbarui demo

Demo tayang dari cabang `gh-pages`. Isi database kosong dengan `php demo/isi.php`, salin `demo/gambar` ke `public/media/demo`, jalankan aplikasinya di port 8123, lalu `python3 demo/buat.py <folder> <email> <kata sandi>`. Hasilnya ada di folder `docs`; kirim isinya ke cabang `gh-pages`. Folder `demo` tidak perlu diunggah ke hosting.
