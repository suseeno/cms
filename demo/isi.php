<?php

// Mengisi database KOSONG dengan data contoh untuk demo. Jangan dijalankan di website sungguhan.
$akar = $argv[1] ?? dirname(__DIR__);
require "$akar/vendor/autoload.php";
$app = require "$akar/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Artikel;
use App\Models\Entri;
use App\Models\Halaman;
use App\Models\Kategori;
use App\Models\Pengaturan;
use App\Models\PesanMasuk;
use App\Models\Produk;
use App\Models\ShiftKasir;
use App\Models\TipeKonten;
use App\Models\User;
use App\Support\Pemasang;
use App\Support\Penjualan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

Artisan::call('migrate', ['--force' => true]);
if (User::exists()) {
    exit("Database sudah berisi data. Demo dibatalkan.\n");
}
mt_srand(7);
$u = User::create(['name' => 'Admin Demo', 'email' => 'demo@contoh.test', 'password' => Str::random(24), 'peran' => 'admin', 'aktif' => true]);
$k = User::create(['name' => 'Kasir Demo', 'email' => 'kasir@contoh.test', 'password' => Str::random(24), 'peran' => 'kasir', 'aktif' => true]);
Pengaturan::simpan(['nama_situs' => 'Kopi Tepi Kali', 'slogan' => 'Contoh website dari CMS Serbaguna', 'warna' => '#8a4b2a', 'jam' => 'Setiap hari, 08.00 sampai 21.00', 'alamat' => 'Alamat contoh, bisa diganti dari Pengaturan', 'ongkir' => 10000, 'rekening' => 'Nomor rekening diisi dari Pengaturan']);
$cabang = TipeKonten::create(['nama' => 'Cabang', 'slug' => 'cabang', 'ikon' => 'heroicon-o-map-pin', 'deskripsi' => 'Contoh tipe konten yang dibuat sendiri dari panel admin.', 'kolom' => [['label' => 'Jam buka', 'kunci' => 'jam_buka', 'jenis' => 'teks'], ['label' => 'Jumlah kursi', 'kunci' => 'kursi', 'jenis' => 'angka']]]);
Pemasang::terapkan('toko_kasir');
Pengaturan::simpan(['modul' => ['situs', 'blog', 'toko', 'kasir']]);

$kat = [];
foreach (['Minuman', 'Makanan'] as $n) {
    $kat[$n] = Kategori::create(['jenis' => 'produk', 'nama' => $n, 'slug' => Str::slug($n)])->id;
}
$cerita = Kategori::create(['jenis' => 'artikel', 'nama' => 'Cerita', 'slug' => 'cerita']);
foreach ([['Kopi Susu', 18000, 'Minuman', 'Espreso, susu segar, dan gula aren.'], ['Kopi Tubruk', 12000, 'Minuman', 'Bubuk kopi diseduh langsung di gelas.'], ['Teh Tarik', 15000, 'Minuman', 'Teh hitam dan susu, ditarik sampai berbusa.'], ['Es Jeruk', 13000, 'Minuman', 'Jeruk peras dengan es.'], ['Roti Bakar', 16000, 'Makanan', 'Roti tebal dengan mentega dan cokelat.'], ['Donat Gula', 8000, 'Makanan', 'Donat kentang bertabur gula halus.'], ['Pisang Goreng', 14000, 'Makanan', 'Tiga potong, digoreng saat dipesan.'], ['Kue Cokelat', 20000, 'Makanan', 'Satu potong kue cokelat padat.']] as $n => [$nama, $h, $kt, $r]) {
    Produk::create(['nama' => $nama, 'slug' => Str::slug($nama), 'sku' => '8990'.(101 + $n), 'kategori_id' => $kat[$kt], 'harga' => $h, 'harga_modal' => (int) ($h * .45), 'stok' => 400, 'ringkasan' => $r, 'gambar' => ['demo/'.Str::slug($nama).'.jpg']]);
}
$b = fn ($t, $d) => ['type' => $t, 'data' => $d];
Halaman::where('beranda', true)->first()->update(['blok' => [
    $b('hero', ['judul' => 'Kopi hangat, diseduh saat Anda pesan', 'teks' => 'Pesan dari rumah atau mampir ke cabang terdekat.', 'tombol' => 'Lihat menu', 'tautan' => '/toko', 'gambar' => 'demo/hero.jpg', 'gaya' => 'samping']),
    $b('produk', ['judul' => 'Menu kami', 'jumlah' => 8]),
    $b('entri', ['judul' => 'Cabang', 'tipe' => $cabang->id, 'jumlah' => 3]),
    $b('artikel', ['judul' => 'Cerita dari dapur', 'jumlah' => 3]),
    $b('ajakan', ['judul' => 'Mau pesan untuk acara?', 'teks' => 'Tulis kebutuhan Anda, nanti kami hubungi.', 'tombol' => 'Hubungi kami', 'tautan' => '/kontak']),
]]);
Halaman::where('slug', 'tentang')->first()->update(['blok' => [
    $b('teks', ['judul' => 'Tentang website ini', 'isi' => '<p>Kopi Tepi Kali adalah usaha contoh untuk memperlihatkan apa yang bisa dibuat dengan CMS Serbaguna. Nama, menu, dan penjualannya bukan data sungguhan.</p>']),
    $b('daftar', ['judul' => 'Satu CMS, banyak kegunaan', 'butir' => [['judul' => 'Website', 'teks' => 'Halaman, menu, dan tipe konten disusun sendiri.'], ['judul' => 'Toko online', 'teks' => 'Katalog, keranjang, dan pesanan.'], ['judul' => 'Kasir', 'teks' => 'Barcode, shift, struk, dan laporan dengan stok yang sama.']]]),
    $b('tanya', ['judul' => 'Tanya jawab', 'butir' => [['tanya' => 'Apakah pesanan di sini dikirim?', 'jawab' => 'Tidak. Ini demo, jadi tidak ada pesanan yang tersimpan atau dikirim.'], ['tanya' => 'Bisa dipakai untuk usaha lain?', 'jawab' => 'Bisa. Jenis website dipilih saat pemasangan dan modulnya bisa diubah kapan saja.']]]),
]]);
foreach ([['Cabang Tepi Kali', '08.00 sampai 21.00', 40], ['Cabang Alun-Alun', '09.00 sampai 22.00', 28], ['Cabang Stasiun', '06.00 sampai 20.00', 16]] as $n => [$j, $jam, $kursi]) {
    Entri::create(['tipe_konten_id' => $cabang->id, 'judul' => $j, 'slug' => Str::slug($j), 'urutan' => $n, 'ringkasan' => 'Cabang contoh.', 'data' => ['jam_buka' => $jam, 'kursi' => $kursi]]);
}
foreach ([['Cara menyeduh kopi tubruk di rumah', 'Yang dibutuhkan hanya bubuk kopi, air panas, dan gelas.', '<p>Masukkan dua sendok makan bubuk kopi ke gelas. Tuang air yang baru saja mendidih, lalu aduk pelan.</p><h2>Tunggu ampasnya turun</h2><p>Diamkan sekitar empat menit. Ampas akan turun ke dasar gelas dan kopi siap diminum.</p>', 'kopi-tubruk'], ['Kenapa teh tarik ditarik', 'Bukan cuma gaya. Ada alasan di balik gerakannya.', '<p>Menuang teh dari satu wadah ke wadah lain mencampur susu dengan rata, mendinginkan minuman sedikit, dan membentuk busa di permukaannya.</p>', 'teh-tarik'], ['Roti bakar yang renyah di luar', 'Kuncinya ada di api dan mentega.', '<p>Oleskan mentega tipis sampai ke tepi roti. Panggang dengan api kecil supaya bagian luarnya kering sebelum gosong.</p>', 'roti-bakar']] as $n => [$j, $r, $isi, $g]) {
    Artikel::create(['judul' => $j, 'slug' => Str::slug($j), 'ringkasan' => $r, 'isi' => $isi, 'gambar' => "demo/$g.jpg", 'kategori_id' => $cerita->id, 'user_id' => $u->id, 'terbit' => true, 'terbit_pada' => now()->subDays(2 + $n * 5)]);
}
PesanMasuk::create(['nama' => 'Pengunjung contoh', 'kontak' => 'pengunjung@contoh.test', 'pesan' => 'Apakah bisa pesan 30 gelas untuk rapat?']);

$sekarang = now();
$id = Produk::pluck('id')->all();
$metode = ['tunai', 'tunai', 'qris', 'qris', 'debit'];
for ($h = 13; $h >= 0; $h--) {
    Carbon::setTestNow($sekarang->copy()->subDays($h)->setTime(8, 0));
    $s = ShiftKasir::create(['user_id' => $h ? $k->id : $u->id, 'dibuka' => now(), 'kas_awal' => 200000]);
    for ($i = 0, $n = mt_rand(9, 20); $i < $n; $i++) {
        $isi = [];
        foreach ((array) array_rand(array_flip($id), mt_rand(2, 3)) as $p) {
            $isi[$p] = mt_rand(1, 2);
        }
        Carbon::setTestNow(now()->addMinutes(mt_rand(5, 20)));
        Penjualan::buat('kasir', $isi, ['user_id' => $s->user_id, 'shift_id' => $s->id, 'metode' => $metode[mt_rand(0, 4)], 'dibayar' => 500000]);
    }
    if ($h) {
        Carbon::setTestNow(now()->setTime(21, 0));
        $s->update(['ditutup' => now(), 'kas_seharusnya' => $s->kasSeharusnya(), 'kas_akhir' => $s->kasSeharusnya() - ($h === 5 ? 5000 : 0)]);
    }
}
Carbon::setTestNow($sekarang);
foreach ([['Pembeli Contoh A', 'transfer', [1 => 2, 5 => 1]], ['Pembeli Contoh B', 'whatsapp', [3 => 3]]] as [$n, $m, $isi]) {
    Penjualan::buat('online', $isi, ['nama' => $n, 'telepon' => '080000000000', 'alamat' => 'Alamat contoh', 'metode' => $m, 'ongkir' => 10000]);
}
file_put_contents(config('cms.penanda'), 'demo');
echo "Data demo siap.\n";
