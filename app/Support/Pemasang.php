<?php

namespace App\Support;

use App\Models\Formulir;
use App\Models\Halaman;
use App\Models\Kategori;
use App\Models\Pengaturan;
use App\Models\TipeKonten;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menyiapkan website menurut jenis siap pakai atau berkas susunan buatan sendiri.
 * Isi yang sudah ada tidak pernah dihapus atau ditimpa; yang ditambahkan hanya yang belum ada.
 */
class Pemasang
{
    public static function terpasang(): bool
    {
        return is_file(config('cms.penanda'));
    }

    /**
     * @param  string|array  $jenis  kunci di config/jenis.php atau isi berkas susunan yang sudah diperiksa
     * @param  bool  $sesuaikan  true: modul lain dimatikan, beranda dan menu disusun ulang mengikuti jenis ini
     */
    public static function terapkan(string|array $jenis, bool $sesuaikan = false): void
    {
        $j = is_array($jenis) ? $jenis : (config("jenis.$jenis") ?? abort(422, 'Jenis website tidak dikenal.'));

        DB::transaction(function () use ($j, $jenis, $sesuaikan) {
            $baru = ! Halaman::exists() && ! TipeKonten::exists();
            $modul = $baru || $sesuaikan ? $j['modul'] : [...(array) atur('modul', []), ...$j['modul']];
            Pengaturan::simpan([
                ...($baru || $sesuaikan ? ($j['pengaturan'] ?? []) : []),
                'jenis' => is_string($jenis) ? $jenis : 'sendiri', 'modul' => array_values(array_unique($modul)), 'versi' => config('cms.versi'),
            ]);

            foreach (array_values($j['tipe'] ?? []) as $n => $t) {
                TipeKonten::firstOrCreate(['slug' => $t['slug']], [...$t, 'urutan' => $t['urutan'] ?? $n]);
            }
            $idTipe = TipeKonten::pluck('id', 'slug');
            foreach ($j['kategori_produk'] ?? [] as $nama) {
                Kategori::firstOrCreate(['jenis' => 'produk', 'slug' => Str::slug($nama)], ['nama' => $nama]);
            }
            $idKategori = Kategori::where('jenis', 'produk')->pluck('id', 'slug');
            foreach (array_values($j['formulir'] ?? []) as $n => $f) {
                $f['kolom'] = array_map(fn ($k) => ($k['jenis'] ?? '') === 'entri' ? [...$k, 'tipe' => $idTipe[$k['tipe'] ?? ''] ?? null] : $k, $f['kolom'] ?? []);
                Formulir::firstOrCreate(['slug' => $f['slug']], [...$f, 'urutan' => $f['urutan'] ?? $n]);
            }
            $idFormulir = Formulir::pluck('id', 'slug');

            if ($sesuaikan && collect($j['halaman'] ?? [])->contains(fn ($h) => $h['beranda'] ?? false) && $lama = Halaman::where('beranda', true)->first()) {
                // Beranda lama disimpan sebagai draf, tidak dihapus.
                $lama->update(['beranda' => false, 'terbit' => false, 'judul' => Str::limit($lama->judul, 200, '').' (lama)', 'slug' => 'beranda-lama-'.now()->format('ymdHis').'-'.$lama->id]);
            }

            $nyata = [];
            foreach ($j['halaman'] ?? [] as $h) {
                $awal = (bool) ($h['beranda'] ?? false);
                $ada = $awal ? Halaman::where('beranda', true)->first() : Halaman::where('slug', $h['slug'])->first();
                $blok = array_map(function ($b) use ($idTipe, $idFormulir, $idKategori) {
                    foreach (['tipe' => $idTipe, 'formulir' => $idFormulir, 'kategori' => $idKategori] as $k => $peta) {
                        if (isset($b['data'][$k]) && ! is_array($b['data'][$k])) {
                            $b['data'][$k] = $peta[$b['data'][$k]] ?? null;
                        }
                    }

                    return $b;
                }, $h['blok'] ?? []);
                $nyata[$h['slug']] = ($ada ?? Halaman::create(['judul' => $h['judul'], 'slug' => $h['slug'], 'deskripsi' => $h['deskripsi'] ?? null, 'beranda' => $awal, 'blok' => $blok, 'terbit' => true]))->id;
            }

            if (! atur('menu_utama') || $sesuaikan) {
                $peta = function (array $menu) use (&$peta, $nyata, $idTipe, $idFormulir) {
                    return array_values(array_map(function ($m) use (&$peta, $nyata, $idTipe, $idFormulir) {
                    [$a, $s] = array_pad(explode(':', (string) ($m['tujuan'] ?? ''), 2), 2, '');
                    $id = match ($a) {
                        'halaman' => $nyata[$s] ?? 0, 'tipe' => $idTipe[$s] ?? 0, 'formulir' => $idFormulir[$s] ?? 0, default => null
                    };

                    return [...$m, 'tujuan' => $id === null ? $m['tujuan'] : "$a:$id", 'anak' => $peta($m['anak'] ?? [])];
                    }, $menu));
                };
                $utama = isset($j['menu_utama']) ? $peta($j['menu_utama']) : static::menu($j, $nyata, $idTipe, $idFormulir);
                Pengaturan::simpan(['menu_utama' => $utama, 'menu_kaki' => isset($j['menu_kaki']) ? $peta($j['menu_kaki']) : $utama]);
            }
        });
        Pengaturan::segarkan();
    }

    /** Menu bawaan: beranda, halaman, toko, tipe konten, berita, formulir, lalu kontak. */
    private static function menu(array $j, array $halaman, $tipe, $formulir): array
    {
        $butir = fn ($label, $tujuan) => ['label' => $label, 'tujuan' => $tujuan, 'url' => null, 'baru' => false, 'anak' => []];
        $m = $akhir = [];
        foreach ($j['halaman'] ?? [] as $h) {
            $x = $butir($h['judul'], 'halaman:'.$halaman[$h['slug']]);
            $h['slug'] === 'kontak' ? $akhir[] = $x : $m[] = $x;
        }
        if (in_array('toko', $j['modul'], true)) {
            $m[] = $butir(atur('label_toko'), 'sistem:toko');
        }
        foreach ($j['tipe'] ?? [] as $t) {
            $m[] = $butir($t['nama'], 'tipe:'.$tipe[$t['slug']]);
        }
        if (in_array('blog', $j['modul'], true)) {
            $m[] = $butir(atur('label_blog'), 'sistem:blog');
        }
        foreach ($j['formulir'] ?? [] as $f) {
            $m[] = $butir($f['nama'], 'formulir:'.$formulir[$f['slug']]);
        }

        return [...$m, ...$akhir];
    }
}
