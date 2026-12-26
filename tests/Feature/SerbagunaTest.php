<?php

namespace Tests\Feature;

use App\Models\Formulir;
use App\Models\Halaman;
use App\Models\Kiriman;
use App\Models\Pengaturan;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\TipeKonten;
use App\Models\Entri;
use App\Support\ImporProduk;
use App\Support\Pemasang;
use App\Support\Penjualan;
use App\Support\Susunan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SerbagunaTest extends TestCase
{
    private function pmb(): array
    {
        $this->jenis('pmb');
        Storage::fake('local');
        Entri::create(['tipe_konten_id' => TipeKonten::where('slug', 'program')->value('id'), 'judul' => 'IPA', 'slug' => 'ipa']);

        return ['nama_lengkap' => 'Budi Uji', 'jenis_kelamin' => 'Laki-laki', 'tempat_lahir' => 'Bandung', 'tanggal_lahir' => '2011-05-07', 'asal_sekolah' => 'SMP Uji', 'program_pilihan' => 'IPA', 'nama_orang_tua_atau_wali' => 'Wali', 'nomor_whatsapp' => '0812 3456 7890', 'alamat' => 'Jl. Uji', 'pas_foto' => UploadedFile::fake()->image('a.jpg'), 'kartu_keluarga' => UploadedFile::fake()->create('kk.pdf', 50, 'application/pdf'), 'data_yang_saya_isi_benar' => '1'];
    }

    public function test_pendaftaran_siswa_dari_isi_sampai_cek_status(): void
    {
        $isi = $this->pmb();
        $u = '/formulir/pendaftaran';
        $this->post($u, ['isi' => [...$isi, 'nama_lengkap' => '', 'program_pilihan' => 'Palsu', 'pas_foto' => UploadedFile::fake()->create('x.php', 5, 'text/php')]])->assertSessionHasErrors(['isi.nama_lengkap', 'isi.program_pilihan', 'isi.pas_foto']);
        $this->assertSame(0, Kiriman::count());
        $this->post($u, ['isi' => [...$isi, 'peran' => 'admin']])->assertSessionHasNoErrors()->assertRedirect();
        $k = Kiriman::first();
        $this->assertStringStartsWith('PMB', $k->nomor);
        $this->assertSame('Baru', $k->status);
        $this->assertArrayNotHasKey('peran', $k->data);
        Storage::disk('local')->assertExists($k->data['pas_foto']);
        $this->get('/kiriman/'.$k->token)->assertOk()->assertSee('Budi Uji')->assertDontSee($k->data['pas_foto']);
        $this->get('/kiriman/'.$k->id)->assertNotFound();

        $this->post('/cek-status', ['nomor' => $k->nomor, 'kunci' => '01-01-2011'])->assertSessionHasErrors('nomor');
        foreach (['7/5/2011', '2011-05-07'] as $t) {
            $this->post('/cek-status', ['nomor' => strtolower($k->nomor), 'kunci' => $t])->assertRedirect('/kiriman/'.$k->token);
        }

        $berkas = "/berkas/{$k->id}/pas_foto";
        $csv = "/kiriman-{$k->formulir_id}.csv";
        $this->get($berkas)->assertRedirect('/admin/login');
        $this->get($csv)->assertRedirect('/admin/login');
        $this->actingAs($this->akun('editor'));
        $this->get($berkas)->assertForbidden();
        $this->get($csv)->assertForbidden();
        $this->get('/admin/kiriman?formulir='.$k->formulir_id)->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->actingAs($this->akun('petugas'));
        $this->get($berkas)->assertOk();
        $this->assertStringContainsString('Budi Uji', $this->get($csv)->assertOk()->streamedContent());
        $this->get('/admin/kiriman?formulir='.$k->formulir_id)->assertOk()->assertSee('Budi Uji');
        $this->get('/admin/formulir')->assertForbidden();
        $this->get("/berkas/{$k->id}/nama_lengkap")->assertNotFound();

        $k->delete();
        Storage::disk('local')->assertMissing($k->data['pas_foto']);
    }

    public function test_formulir_tutup_dan_kuota(): void
    {
        $isi = $this->pmb();
        $f = Formulir::first();
        $f->update(['kuota' => 1]);
        $this->post($f->url(), ['isi' => $isi])->assertRedirect();
        $this->post($f->url(), ['isi' => $isi])->assertRedirect($f->url());
        $this->assertSame(1, Kiriman::count());
        $this->get($f->url())->assertSee('Kuota sudah penuh');
        $f->update(['kuota' => null, 'ditutup' => now()->subMinute()]);
        $this->get($f->url())->assertSee('Sudah ditutup');
        $this->post($f->url(), ['isi' => $isi]);
        $this->assertSame(1, Kiriman::count());
    }

    public function test_pilihan_kosong_tidak_menghalangi_pengiriman(): void
    {
        $isi = $this->pmb();
        Entri::query()->delete();
        unset($isi['program_pilihan']);
        $this->get('/formulir/pendaftaran')->assertOk()->assertDontSee('Program pilihan');
        $this->post('/formulir/pendaftaran', ['isi' => $isi])->assertSessionHasNoErrors();
        $this->assertSame(1, Kiriman::count());
    }

    public function test_satuan_dan_grosir_memakai_satu_stok(): void
    {
        $this->jenis('toko_bangunan');
        $p = $this->produk(['nama' => 'Paku', 'satuan' => 'kg', 'stok' => 50, 'min_grosir' => 10, 'harga_grosir' => 9000]);
        $dus = $p->satuanLain()->create(['nama' => 'dus', 'isi' => 20, 'harga' => 170000]);
        $o = Penjualan::buat('online', [$p->id => 10, "{$p->id}:{$dus->id}" => 2], ['nama' => 'A', 'metode' => 'transfer']);
        $this->assertSame([430000, 0], [$o->total, $p->refresh()->stok]);
        $this->assertSame([20, 120000], [$o->item[1]->isi, $o->item[1]->harga_modal]);
        Penjualan::ubahStatus($o, 'batal');
        $this->assertSame(50, $p->refresh()->stok);

        $this->post('/keranjang', ['produk' => "{$p->id}:{$dus->id}", 'jumlah' => 2]);
        $this->post('/keranjang', ['produk' => $p->id, 'jumlah' => 30]);
        $this->assertSame([$p->id.':'.$dus->id => 2, $p->id => 10], session('keranjang'));
        $this->get('/keranjang')->assertOk()->assertSee('Rp430.000');
        $lain = $this->produk();
        $this->post('/keranjang', ['produk' => "{$lain->id}:{$dus->id}", 'jumlah' => 1])->assertNotFound();
        try {
            Penjualan::buat('online', [$p->id => 11, "{$p->id}:{$dus->id}" => 2], ['nama' => 'A', 'metode' => 'transfer']);
            $this->fail('Stok seharusnya tidak cukup.');
        } catch (ValidationException) {
            $this->assertSame(50, $p->refresh()->stok);
        }
    }

    public function test_tempo_di_kasir(): void
    {
        $this->jenis('toko_bangunan');
        $p = $this->produk();
        $this->actingAs($this->akun('kasir'))->post('/kasir/buka', ['kas_awal' => 1000]);
        $isi = ['kunci' => 'tempo-12345', 'item' => [['id' => (string) $p->id, 'jumlah' => 1]], 'metode' => 'tempo', 'diskon' => 0, 'dibayar' => 0, 'total' => 10000, 'jatuh_tempo' => '2027-01-31'];
        $this->postJson('/kasir/bayar', $isi)->assertStatus(422);
        $id = $this->postJson('/kasir/bayar', [...$isi, 'nama' => 'Pak Uji'])->assertOk()->json('id');
        $o = Pesanan::find($id);
        $this->assertTrue($o->belumLunas());
        $this->get('/struk/'.$id)->assertSee('BELUM LUNAS');
        $this->post('/kasir/tutup', ['kas_akhir' => 1000]);
        $this->assertDatabaseHas('shift_kasir', ['kas_seharusnya' => 1000]);
        Pengaturan::simpan(['metode_kasir' => ['tunai']]);
        $this->post('/kasir/buka', ['kas_awal' => 0]);
        $this->postJson('/kasir/bayar', [...$isi, 'kunci' => 'tempo-67890', 'nama' => 'X'])->assertStatus(422);
    }

    public function test_sesuaikan_mengubah_modul_dan_menu_tanpa_menghapus(): void
    {
        $this->jenis('toko_bangunan');
        $this->produk();
        Pemasang::terapkan('pmb', true);
        $this->assertSame(['situs', 'formulir', 'blog'], atur('modul'));
        $this->assertSame('#14633f', atur('warna'));
        $this->assertSame(1, Produk::count());
        $this->get('/')->assertOk()->assertSee('Penerimaan siswa baru')->assertSee('Pendaftaran Siswa Baru')->assertDontSee('Bahan bangunan')->assertDontSee('>Toko<', false);
        $this->assertSame([1, 1], [Halaman::where('beranda', true)->count(), Halaman::where('slug', 'like', 'beranda-lama-%')->where('terbit', false)->count()]);
        $this->get('/toko')->assertNotFound();
    }

    public function test_susunan_bisa_dipindah_ke_website_lain(): void
    {
        $this->jenis('pmb');
        TipeKonten::create(['nama' => 'Ekskul', 'slug' => 'ekskul', 'kolom' => [['label' => 'Hari', 'kunci' => 'hari', 'jenis' => 'teks']], 'urutan' => 9]);
        $h = Halaman::where('beranda', true)->first();
        $h->update(['judul' => 'Depan', 'blok' => [...$h->blok, ['type' => 'gambar_teks', 'data' => ['judul' => 'X', 'gambar' => 'rahasia/foto.jpg']]]]);
        $menu = atur('menu_utama');
        $json = json_encode(Susunan::buat('PMB saya'));
        $this->assertStringNotContainsString('rahasia', $json);

        foreach ([Halaman::class, Formulir::class, TipeKonten::class, Pengaturan::class] as $m) {
            $m::query()->delete();
        }
        Pengaturan::segarkan();
        Pemasang::terapkan(Susunan::baca($json));
        $this->assertSame(array_column($menu, 'label'), array_column(atur('menu_utama'), 'label'));
        $this->assertSame('Depan', Halaman::where('beranda', true)->value('judul'));
        $kolom = collect(Formulir::first()->kolom)->firstWhere('jenis', 'entri');
        $this->assertSame(TipeKonten::where('slug', 'program')->value('id'), $kolom['tipe']);
        $this->get('/')->assertOk();
        $this->get('/ekskul')->assertOk();
        $this->get('/formulir/pendaftaran')->assertOk();
    }

    public function test_susunan_rusak_ditolak(): void
    {
        $this->jenis('kustom');
        $b = Susunan::buat('X');
        foreach (['{}', 'bukan json', json_encode([...$b, 'modul' => ['aneh']]), json_encode([...$b, 'tipe' => [['nama' => 'A', 'slug' => 'admin', 'ikon' => 'heroicon-o-photo']]]), json_encode([...$b, 'halaman' => [['judul' => 'A', 'slug' => 'a', 'blok' => [['type' => '../../x', 'data' => []]]]]])] as $s) {
            try {
                Susunan::baca($s);
                $this->fail('Seharusnya ditolak: '.$s);
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    private function csv(string $isi): string
    {
        file_put_contents($f = tempnam(sys_get_temp_dir(), 'uji'), "\xEF\xBB\xBFNama barang;Kategori;Satuan;Harga jual;Harga modal;Stok;Barcode;Grosir mulai;Harga grosir;Satuan lain;Isi satuan lain;Harga satuan lain\n".$isi);

        return $f;
    }

    public function test_impor_barang_dari_excel(): void
    {
        $this->jenis('toko_bangunan');
        $h = ImporProduk::jalankan($this->csv("Paku;Alat tukang;kg;Rp 20.000;15000;50;0111;10;18.000;dus;25;430.000\nPasir;Semen dan Pasir;m3;250000;;;;;;;;\nEngsel;Kunci;;5000;;7;;;;;;\n"), true);
        $this->assertSame(['baru' => 3, 'diperbarui' => 0], $h);
        $p = Produk::where('nama', 'Paku')->first();
        $this->assertSame([20000, 18000, 50, '0111', 'kg'], [$p->harga, $p->harga_grosir, $p->stok, $p->sku, $p->satuan]);
        $this->assertSame([25, 430000], [$p->satuanLain[0]->isi, $p->satuanLain[0]->harga]);
        $this->assertSame(9, \App\Models\Kategori::where('jenis', 'produk')->count());

        $h = ImporProduk::jalankan($this->csv("Paku besar;;;21000;;999;0111;;;;;\n"), true);
        $this->assertSame([['baru' => 0, 'diperbarui' => 1], 50, 21000, 15000], [$h, $p->refresh()->stok, $p->harga, $p->harga_modal]);
        $this->assertSame('kg', $p->satuan);
    }

    public function test_impor_salah_tidak_menyimpan_apa_pun(): void
    {
        $this->jenis('toko_bangunan');
        foreach (["Baik;;;1000;;;;;;;;\nBuruk;;;abc;;;;;;;;\n", "A;;;1000;;1,5;;;;;;\n", "A;;;1000;;;;;;dus;;\n", "A;;;1000;;;;;;;;\na;;;2000;;;;;;;;\n", "A;;;1000;;;;5;2000;;;\n", ''] as $isi) {
            try {
                ImporProduk::jalankan($this->csv($isi), true);
                $this->fail('Seharusnya ditolak: '.$isi);
            } catch (ValidationException) {
                $this->assertSame(0, Produk::count());
            }
        }
    }

    public function test_berkas_contoh_excel_bisa_dibaca(): void
    {
        $this->jenis('toko_bangunan');
        file_put_contents($f = tempnam(sys_get_temp_dir(), 'uji'), ImporProduk::contoh());
        $this->expectExceptionMessage('Tidak ada baris barang');
        ImporProduk::jalankan($f, false);
    }
}
