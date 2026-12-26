<?php

namespace Tests\Feature;

use App\Models\Artikel;
use App\Models\Entri;
use App\Models\Halaman;
use App\Models\Pengaturan;
use App\Models\Pesanan;
use App\Models\PesanMasuk;
use App\Models\TipeKonten;
use App\Support\HitungLaporan;
use App\Support\Penjualan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CmsTest extends TestCase
{
    public static function semuaJenis(): array
    {
        return array_map(fn ($j) => [$j], array_keys(require __DIR__.'/../../config/jenis.php'));
    }

    #[DataProvider('semuaJenis')]
    public function test_setiap_jenis_website_bisa_dibuka(string $j): void
    {
        $this->jenis($j);
        $j === 'kasir' ? $this->get('/')->assertRedirect('/kasir') : $this->get('/')->assertOk();
        foreach (Halaman::where('beranda', false)->get()->concat(TipeKonten::all())->concat(\App\Models\Formulir::all()) as $h) {
            $this->get($h->url())->assertOk();
        }
        foreach (['blog', 'toko'] as $m) {
            $this->get("/$m")->assertStatus(modul($m) ? 200 : 404);
        }
        $this->actingAs($this->akun('admin'));
        foreach (['', '/pengaturan', '/menu', '/pengguna', '/jenis'] as $u) {
            $this->get('/admin'.$u)->assertOk();
        }
        foreach (\App\Models\Formulir::all() as $f) {
            $this->get('/admin/kiriman?formulir='.$f->id)->assertOk();
            $this->get('/admin/formulir/'.$f->id.'/edit')->assertOk();
        }
        $this->get('/admin/produk')->assertStatus(modul('toko') || modul('kasir') ? 200 : 403);
        $this->get('/kasir')->assertStatus(modul('kasir') ? 200 : 404);
    }

    public function test_ganti_jenis_tidak_menghapus_isi(): void
    {
        $this->jenis('perusahaan');
        Halaman::where('slug', 'tentang')->update(['judul' => 'Milik saya']);
        $n = TipeKonten::count();
        $this->jenis('toko_kasir');
        $this->assertSame('Milik saya', Halaman::where('slug', 'tentang')->value('judul'));
        $this->assertSame($n, TipeKonten::count());
        $this->assertTrue(modul('blog') && modul('toko') && modul('kasir'));
        $this->assertSame(1, Halaman::where('beranda', true)->count());
    }

    public function test_menu_kustom_dan_tautan_berbahaya(): void
    {
        $this->jenis('kustom');
        Pengaturan::simpan(['menu_utama' => [
            ['label' => 'Induk', 'tujuan' => 'induk', 'anak' => [['label' => 'Submenu A', 'tujuan' => 'url', 'url' => 'https://contoh.test']]],
            ['label' => 'Jahat', 'tujuan' => 'url', 'url' => 'javascript:alert(1)'], ['label' => 'Toko mati', 'tujuan' => 'sistem:toko'],
        ]]);
        $this->get('/')->assertSee('Submenu A')->assertDontSee('javascript:alert', false)->assertDontSee('Toko mati');
        $this->assertSame('#', tautan_aman('//jahat.test'));
        $this->assertSame('/kontak', tautan_aman('kontak'));
    }

    public function test_isi_kaya_dibersihkan(): void
    {
        $this->jenis('blog');
        Artikel::create(['judul' => 'A <b>', 'slug' => 'a', 'isi' => '<p>Halo</p><script>alert(1)</script><img src=x onerror=alert(2)>', 'terbit' => true]);
        $this->get('/blog/a')->assertOk()->assertSee('Halo')->assertDontSee('alert(1)', false)->assertDontSee('onerror', false);
    }

    public function test_draf_dan_jadwal_tidak_bocor(): void
    {
        $this->jenis('perusahaan');
        Artikel::create(['judul' => 'Draf', 'slug' => 'draf', 'terbit' => false]);
        Artikel::create(['judul' => 'Artikel nanti', 'slug' => 'nanti', 'terbit' => true, 'terbit_pada' => now()->addDay()]);
        $t = TipeKonten::first();
        Entri::create(['tipe_konten_id' => $t->id, 'judul' => 'Rahasia', 'slug' => 'rahasia', 'terbit' => false]);
        foreach (['/blog/draf', '/blog/nanti', "/{$t->slug}/rahasia"] as $u) {
            $this->get($u)->assertNotFound();
        }
        $this->get('/blog')->assertDontSee('Artikel nanti');
    }

    public function test_hak_akses_tiap_peran(): void
    {
        $this->jenis('toko_kasir');
        foreach (['/admin', '/admin/produk', '/admin/pengaturan', '/kasir'] as $u) {
            $this->get($u)->assertRedirect('/admin/login');
        }
        $e = $this->akun('editor');
        $this->actingAs($e)->get('/admin/halaman')->assertOk();
        foreach (['/admin/produk', '/admin/pesanan', '/admin/pengguna', '/admin/pengaturan', '/admin/menu', '/admin/laporan', '/kasir', '/laporan.csv'] as $u) {
            $this->get($u)->assertForbidden();
        }
        $lain = Penjualan::buat('online', [$this->produk()->id => 1], ['nama' => 'X', 'metode' => 'transfer']);
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->actingAs($this->akun('kasir'))->get('/admin/produk')->assertRedirect('/kasir');
        $this->get('/kasir')->assertOk();
        $this->get('/laporan.csv')->assertForbidden();
        $this->get('/struk/'.$lain->id)->assertForbidden();
    }

    public function test_belanja_online_harga_dari_server(): void
    {
        $this->jenis('toko');
        Pengaturan::simpan(['pajak' => 11, 'ongkir' => 15000]);
        $p = $this->produk();
        $this->post('/keranjang', ['produk' => $p->id, 'jumlah' => 99])->assertRedirect('/keranjang');
        $this->assertSame(5, session('keranjang')[$p->id]);
        $this->post('/keranjang', ['produk' => $p->id, 'jumlah' => 2]);
        $isi = ['nama' => 'Ani', 'telepon' => '081234567890', 'alamat' => 'Jl. Uji', 'metode' => 'transfer', 'total_layar' => 1];
        $this->post('/checkout', $isi)->assertSessionHasErrors('keranjang');
        $this->post('/checkout', [...$isi, 'metode' => 'cod', 'total_layar' => 37200])->assertSessionHasErrors('metode');
        $this->post('/checkout', [...$isi, 'total_layar' => 37200, 'status' => 'selesai', 'total' => 1])->assertRedirect();
        $o = Pesanan::first();
        $this->assertSame([20000, 2200, 15000, 37200, 'menunggu'], [$o->subtotal, $o->pajak, $o->ongkir, $o->total, $o->status]);
        $this->assertSame(3, $p->refresh()->stok);
        $this->get('/pesanan/'.$o->token)->assertOk()->assertSee('Rp37.200');
        $this->get('/pesanan/'.$o->id)->assertNotFound();

        Storage::fake('local');
        $this->post("/pesanan/{$o->token}/bukti", ['bukti' => UploadedFile::fake()->create('x.php', 5, 'text/php')])->assertSessionHasErrors('bukti');
        $this->post("/pesanan/{$o->token}/bukti", ['bukti' => UploadedFile::fake()->image('x.jpg')])->assertSessionHasNoErrors();
        $this->get('/bukti/'.$o->id)->assertRedirect('/admin/login');

        Penjualan::ubahStatus($o->refresh(), 'batal');
        $this->assertSame(5, $p->refresh()->stok);
        $this->expectException(ValidationException::class);
        Penjualan::ubahStatus($o, 'diproses');
    }

    public function test_kasir_dari_buka_sampai_tutup(): void
    {
        $this->jenis('kasir');
        $p = $this->produk();
        $isi = ['kunci' => 'transaksi-1', 'item' => [['id' => $p->id, 'jumlah' => 2]], 'metode' => 'tunai', 'diskon' => 1000, 'dibayar' => 20000, 'total' => 19000];
        $this->actingAs($this->akun('kasir'))->postJson('/kasir/bayar', $isi)->assertStatus(409);
        $this->post('/kasir/buka', ['kas_awal' => 50000])->assertRedirect('/kasir');
        $this->postJson('/kasir/bayar', [...$isi, 'dibayar' => 100])->assertStatus(422);
        $this->postJson('/kasir/bayar', [...$isi, 'total' => 5])->assertStatus(422);
        $a = $this->postJson('/kasir/bayar', $isi)->assertOk()->assertJson(['kembalian' => 1000])->json('id');
        $this->assertSame($a, $this->postJson('/kasir/bayar', $isi)->assertOk()->json('id'));
        $this->assertSame([1, 3], [Pesanan::count(), $p->refresh()->stok]);
        $this->postJson('/kasir/bayar', [...$isi, 'kunci' => 'transaksi-2', 'item' => [['id' => $p->id, 'jumlah' => 4]], 'diskon' => 0, 'total' => 40000, 'dibayar' => 40000])->assertStatus(422)->assertJsonPath('message', 'Stok Kopi tersisa 3.');
        $this->postJson('/kasir/bayar', [...$isi, 'kunci' => 'transaksi-3', 'item' => [['id' => $p->id, 'jumlah' => 1]], 'metode' => 'qris', 'diskon' => 0, 'total' => 10000, 'dibayar' => 0])->assertOk();
        $this->post('/kasir/tutup', ['kas_akhir' => 68000])->assertRedirect('/kasir');
        $this->assertDatabaseHas('shift_kasir', ['kas_seharusnya' => 69000, 'kas_akhir' => 68000]);
        $l = HitungLaporan::untuk(null, null);
        $this->assertSame([2, 29000, 11000], [$l['jumlah'], $l['total'], $l['laba']]);
    }

    public function test_formulir_kontak_menahan_robot(): void
    {
        $this->jenis('perusahaan');
        $isi = ['nama' => 'A', 'kontak' => 'a@a.test', 'pesan' => 'Halo'];
        $this->post('/kirim-pesan', [...$isi, 'situs_web' => 'spam'])->assertRedirect();
        $this->assertSame(0, PesanMasuk::count());
        $this->post('/kirim-pesan', $isi);
        $this->assertSame(1, PesanMasuk::count());
    }

    public function test_pemasang_terkunci_setelah_terpasang(): void
    {
        $this->get('/pasang')->assertRedirect('/');
        $this->post('/pasang')->assertRedirect('/');
    }
}
