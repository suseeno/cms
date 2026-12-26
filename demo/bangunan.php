<?php

// Mengisi database KOSONG dengan contoh toko bangunan untuk demo. Harga dan stoknya karangan. Jangan dijalankan di website sungguhan.
$akar = $argv[1] ?? dirname(__DIR__);
require "$akar/vendor/autoload.php";
$app = require "$akar/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Halaman;
use App\Models\Kategori;
use App\Models\Kiriman;
use App\Models\Formulir;
use App\Models\Pengaturan;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\ShiftKasir;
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
mt_srand(11);
$u = User::create(['name' => 'Admin Demo', 'email' => 'demo@contoh.test', 'password' => Str::random(24), 'peran' => 'admin', 'aktif' => true]);
$k = User::create(['name' => 'Kasir Demo', 'email' => 'kasir@contoh.test', 'password' => Str::random(24), 'peran' => 'kasir', 'aktif' => true]);
Pemasang::terapkan('toko_bangunan');
Pengaturan::simpan(['nama_situs' => $argv[2] ?? 'Toko Bangunan Contoh', 'slogan' => 'Bahan bangunan eceran dan grosir', 'alamat' => 'Alamat toko diisi dari Pengaturan', 'jam' => 'Jam buka diisi dari Pengaturan', 'ongkir' => 50000, 'rekening' => 'Nomor rekening diisi dari Pengaturan']);
$kat = Kategori::where('jenis', 'produk')->pluck('id', 'nama');
foreach ([
    // nama, kategori, satuan, harga, stok, min grosir, harga grosir, [satuan lain, isi, harga], ringkasan
    ['Kuas Cat 3 inci', 'Cat', 'pcs', 15000, 240, null, null, ['lusin', 12, 165000], 'Bulu halus untuk cat tembok dan kayu.'],
    ['Palu Kambing', 'Alat tukang', 'pcs', 55000, 60, null, null, null, 'Gagang kayu, bisa untuk mencabut paku.'],
    ['Paku 5 cm', 'Alat tukang', 'kg', 20000, 400, 10, 18000, ['dus', 25, 430000], 'Paku biasa untuk kayu dan bekisting.'],
    ['Triplek 9 mm', 'Kayu dan triplek', 'lembar', 120000, 150, 10, 114000, null, 'Ukuran 122 x 244 cm.'],
    ['Kabel NYM 2 x 1,5', 'Listrik', 'meter', 10000, 2000, null, null, ['roll', 50, 460000], 'Untuk instalasi rumah, bisa beli per meter.'],
    ['Pipa PVC 3/4 inci', 'Pipa dan saniter', 'batang', 32000, 300, 20, 29500, null, 'Panjang 4 meter per batang.'],
    ['Keramik 40 x 40', 'Keramik', 'dus', 62000, 500, 30, 58000, null, 'Isi 6 keping, sekitar 1 meter persegi.'],
    ['Cat Tembok 5 kg', 'Cat', 'kaleng', 135000, 120, null, null, null, 'Untuk dinding dalam, banyak pilihan warna.'],
    ['Besi Beton 10 mm', 'Besi dan baja', 'batang', 78000, 600, 50, 74000, null, 'Panjang 12 meter per batang.'],
    ['Bata Merah', 'Semen dan pasir', 'pcs', 1000, 20000, 1000, 900, null, 'Harga per biji, lebih murah mulai 1.000 biji.'],
    ['Pasir Pasang', 'Semen dan pasir', 'm3', 280000, 90, null, null, null, 'Harga per meter kubik.'],
    ['Semen 50 kg', 'Semen dan pasir', 'sak', 68000, 800, 20, 65500, null, 'Untuk cor, pasangan bata, dan plester.'],
] as $n => [$nama, $kt, $satuan, $h, $stok, $min, $grosir, $lain, $r]) {
    $p = Produk::create(['nama' => $nama, 'slug' => Str::slug($nama), 'sku' => '7770'.(101 + $n), 'kategori_id' => $kat[$kt], 'satuan' => $satuan, 'harga' => $h, 'harga_modal' => (int) ($h * .86), 'min_grosir' => $min, 'harga_grosir' => $grosir, 'stok' => $stok, 'ringkasan' => $r, 'gambar' => ['demo/'.Str::slug($nama).'.jpg']]);
    if ($lain) {
        $p->satuanLain()->create(['nama' => $lain[0], 'isi' => $lain[1], 'harga' => $lain[2], 'sku' => '8880'.(101 + $n)]);
    }
}
$b = fn ($t, $d) => ['type' => $t, 'data' => $d];
$penawaran = Formulir::where('slug', 'penawaran')->first();
Halaman::where('beranda', true)->first()->update(['blok' => [
    $b('hero', ['judul' => 'Bahan bangunan untuk rumah dan proyek', 'teks' => 'Beli eceran atau grosir, langsung di toko atau pesan dari sini.', 'tombol' => 'Lihat barang', 'tautan' => '/toko', 'gambar' => 'demo/hero.jpg', 'gaya' => 'samping']),
    $b('produk', ['judul' => 'Barang di toko', 'jumlah' => 8]),
    $b('daftar', ['judul' => 'Belanja sesuai kebutuhan', 'butir' => [['judul' => 'Eceran atau grosir', 'teks' => 'Harga turun sendiri kalau jumlahnya mencapai batas grosir.'], ['judul' => 'Per batang, sak, atau dus', 'teks' => 'Pilih satuan yang pas, misalnya kabel per meter atau per roll.'], ['judul' => 'Belanja proyek', 'teks' => 'Kirim daftar barangnya, nanti kami buatkan penawaran.']]]),
    $b('ajakan', ['judul' => 'Belanja untuk proyek?', 'teks' => 'Tulis daftar barang atau kirim fotonya.', 'tombol' => 'Minta penawaran', 'tautan' => '/formulir/penawaran']),
]]);
Halaman::where('slug', 'tentang')->first()->update(['blok' => [$b('teks', ['judul' => 'Tentang website ini', 'isi' => '<p>Ini demo CMS Serbaguna untuk toko bangunan. Barang, harga, stok, dan penjualannya hanya contoh. Tidak ada pesanan yang tersimpan atau dikirim.</p>'])]]);
Kiriman::create(['formulir_id' => $penawaran->id, 'nomor' => 'PN26-00001', 'token' => Str::random(40), 'status' => 'Baru', 'data' => ['nama_lengkap' => 'Pelanggan Contoh', 'nomor_whatsapp' => '080000000000', 'alamat_pengiriman' => 'Alamat contoh', 'daftar_barang_dan_jumlah' => "Semen 50 kg, 40 sak\nPasir pasang, 6 m3"]]);

$sekarang = now();
$id = Produk::pluck('id')->all();
$metode = ['tunai', 'tunai', 'tunai', 'qris', 'transfer', 'tempo'];
for ($h = 13; $h >= 0; $h--) {
    Carbon::setTestNow($sekarang->copy()->subDays($h)->setTime(7, 30));
    $s = ShiftKasir::create(['user_id' => $h ? $k->id : $u->id, 'dibuka' => now(), 'kas_awal' => 500000]);
    for ($i = 0, $n = mt_rand(6, 12); $i < $n; $i++) {
        $isi = [];
        foreach ((array) array_rand(array_flip($id), mt_rand(2, 3)) as $p) {
            $isi[$p] = mt_rand(1, 3);
        }
        Carbon::setTestNow(now()->addMinutes(mt_rand(5, 30)));
        $m = $metode[mt_rand(0, 5)];
        $o = Penjualan::buat('kasir', $isi, ['user_id' => $s->user_id, 'shift_id' => $s->id, 'metode' => $m, 'dibayar' => 5000000, 'nama' => $m === 'tempo' ? 'Pelanggan Contoh' : null, 'jatuh_tempo' => $m === 'tempo' ? now()->addDays(30)->toDateString() : null]);
        if ($m === 'tempo' && $h > 5) {
            $o->update(['dilunasi' => now(), 'dibayar' => $o->total]);
        }
    }
    if ($h) {
        Carbon::setTestNow(now()->setTime(17, 0));
        $s->update(['ditutup' => now(), 'kas_seharusnya' => $s->kasSeharusnya(), 'kas_akhir' => $s->kasSeharusnya()]);
    }
}
Carbon::setTestNow($sekarang);
Penjualan::buat('online', [$id[11] => 20, $id[10] => 1], ['nama' => 'Pembeli Contoh', 'telepon' => '080000000000', 'alamat' => 'Alamat contoh', 'metode' => 'transfer', 'ongkir' => 50000]);
file_put_contents(config('cms.penanda'), 'demo');
echo "Data demo siap.\n";
