<?php

namespace App\Support;

use App\Models\Halaman;
use App\Models\Pengaturan;
use App\Models\TipeKonten;

/** Menyiapkan modul, halaman, tipe konten, dan menu menurut jenis website. Tidak pernah menghapus isi yang sudah ada. */
class Pemasang
{
    public static function terpasang(): bool
    {
        return is_file(config('cms.penanda'));
    }

    public static function terapkan(string $jenis): void
    {
        $j = config("cms.jenis.$jenis") ?? abort(422, 'Jenis website tidak dikenal.');
        Pengaturan::simpan(['jenis' => $jenis, 'modul' => array_values(array_unique([...(TipeKonten::exists() || Halaman::exists() ? (array) atur('modul', []) : []), ...$j['modul']]))]);

        foreach ($j['tipe'] as $n => $t) {
            TipeKonten::firstOrCreate(['slug' => $t['slug']], [...$t, 'urutan' => $n]);
        }
        foreach ($j['halaman'] as $h) {
            if ($h === 'beranda' ? ! Halaman::where('beranda', true)->exists() : ! Halaman::where('slug', $h)->exists()) {
                Halaman::create(static::halaman($h, $j));
            }
        }
        if (! atur('menu_utama')) {
            Pengaturan::simpan(['menu_utama' => $menu = static::menu(), 'menu_kaki' => $menu]);
        }
    }

    private static function menu(): array
    {
        $beranda = Halaman::where('beranda', true)->first();
        $lain = Halaman::where('beranda', false)->orderBy('id')->get();
        $butir = fn ($label, $tujuan) => ['label' => $label, 'tujuan' => $tujuan, 'url' => null, 'baru' => false, 'anak' => []];
        $m = $beranda ? [$butir('Beranda', "halaman:{$beranda->id}")] : [];
        $kontak = null;
        foreach ($lain as $h) {
            $h->slug === 'kontak' ? $kontak = $h : $m[] = $butir($h->judul, "halaman:{$h->id}");
        }
        if (modul('toko')) {
            $m[] = $butir('Toko', 'sistem:toko');
        }
        foreach (TipeKonten::orderBy('urutan')->get() as $t) {
            $m[] = $butir($t->nama, "tipe:{$t->id}");
        }
        if (modul('blog')) {
            $m[] = $butir('Berita', 'sistem:blog');
        }

        return $kontak ? [...$m, $butir($kontak->judul, "halaman:{$kontak->id}")] : $m;
    }

    /** Isi awal hanya berupa petunjuk pengisian, bukan data karangan. */
    private static function halaman(string $h, array $j): array
    {
        $b = fn (string $type, array $data) => ['type' => $type, 'data' => $data];
        $toko = in_array('toko', $j['modul'], true);
        $blok = match ($h) {
            'beranda' => array_values(array_filter([
                $b('hero', ['judul' => 'Tulis kalimat utama website Anda di sini', 'teks' => 'Jelaskan dalam satu atau dua kalimat apa yang Anda tawarkan dan untuk siapa.', 'tombol' => $toko ? 'Lihat produk' : 'Hubungi kami', 'tautan' => $toko ? '/toko' : '/kontak', 'gambar' => null, 'gaya' => 'samping']),
                $toko ? $b('produk', ['judul' => 'Produk terbaru', 'jumlah' => 8]) : null,
                ...array_map(fn ($t) => $b('entri', ['judul' => $t['nama'], 'tipe' => TipeKonten::where('slug', $t['slug'])->value('id'), 'jumlah' => 6]), $j['tipe']),
                in_array('blog', $j['modul'], true) ? $b('artikel', ['judul' => 'Berita terbaru', 'jumlah' => 3]) : null,
            ])),
            'tentang' => [
                $b('teks', ['judul' => 'Tentang kami', 'isi' => '<p>Ceritakan siapa Anda, kapan mulai, dan apa yang membuat orang bisa percaya.</p>']),
                $b('ajakan', ['judul' => 'Ada yang ingin ditanyakan?', 'teks' => '', 'tombol' => 'Hubungi kami', 'tautan' => '/kontak']),
            ],
            default => [$b('kontak', ['judul' => 'Kontak', 'teks' => 'Kirim pesan lewat formulir ini, nanti kami balas.', 'peta' => null])],
        };

        return ['judul' => ['beranda' => 'Beranda', 'tentang' => 'Tentang', 'kontak' => 'Kontak'][$h], 'slug' => $h, 'beranda' => $h === 'beranda', 'blok' => $blok, 'terbit' => true];
    }
}
