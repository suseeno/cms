<?php

namespace App\Support;

use App\Filament\Bidang;
use App\Models\Formulir;
use App\Models\Halaman;
use App\Models\Kategori;
use App\Models\TipeKonten;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Susunan website sebagai satu berkas JSON: modul, tipe konten, formulir, halaman, menu, dan tampilan.
 * Produk, artikel, kiriman, pengguna, dan foto tidak ikut, jadi aman dipakai untuk klien lain.
 */
class Susunan
{
    private const TAMPILAN = ['warna', 'huruf', 'sudut', 'label_toko', 'label_blog', 'metode_kasir', 'metode_toko', 'lebar_struk', 'menu_admin'];

    public static function buat(string $nama): array
    {
        $tipe = TipeKonten::orderBy('urutan')->get();
        $slugTipe = $tipe->pluck('slug', 'id');
        $form = Formulir::orderBy('urutan')->get();
        $slugForm = $form->pluck('slug', 'id');
        $hal = Halaman::orderByDesc('beranda')->orderBy('id')->get();
        $slugHal = $hal->pluck('slug', 'id');
        $slugKat = Kategori::where('jenis', 'produk')->pluck('slug', 'id');

        $menu = function (array $isi) use (&$menu, $slugHal, $slugTipe, $slugForm) {
            return array_values(array_map(function ($m) use (&$menu, $slugHal, $slugTipe, $slugForm) {
            [$a, $id] = array_pad(explode(':', (string) ($m['tujuan'] ?? ''), 2), 2, '');
            $peta = ['halaman' => $slugHal, 'tipe' => $slugTipe, 'formulir' => $slugForm][$a] ?? null;

            return ['label' => $m['label'] ?? '', 'tujuan' => $peta ? "$a:".($peta[$id] ?? '') : ($m['tujuan'] ?? ''), 'url' => $m['url'] ?? null, 'baru' => (bool) ($m['baru'] ?? false), 'anak' => $menu($m['anak'] ?? [])];
            }, $isi));
        };

        return [
            'format' => 'cms-serbaguna/1', 'nama' => $nama, 'ket' => '', 'modul' => array_values((array) atur('modul')),
            'pengaturan' => collect(self::TAMPILAN)->mapWithKeys(fn ($k) => [$k => atur($k)])->all(),
            'tipe' => $tipe->map(fn ($t) => $t->only(['nama', 'slug', 'ikon', 'deskripsi', 'kolom', 'halaman_detail', 'urutan']))->all(),
            'formulir' => $form->map(fn ($f) => [...$f->only(['nama', 'slug', 'ikon', 'pembuka', 'status', 'awalan', 'tombol', 'pesan_selesai', 'kolom_cek', 'urutan']), 'kolom' => array_map(fn ($k) => ($k['jenis'] ?? '') === 'entri' ? [...$k, 'tipe' => $slugTipe[$k['tipe'] ?? 0] ?? null] : $k, $f->kolom ?? [])])->all(),
            'kategori_produk' => Kategori::where('jenis', 'produk')->orderBy('id')->pluck('nama')->all(),
            'halaman' => $hal->map(fn ($h) => [...$h->only(['judul', 'slug', 'deskripsi', 'beranda']), 'blok' => array_map(function ($b) use ($slugTipe, $slugForm, $slugKat) {
                $d = static::tanpaFoto($b['data'] ?? []);
                foreach (['tipe' => $slugTipe, 'formulir' => $slugForm, 'kategori' => $slugKat] as $k => $peta) {
                    if (isset($d[$k]) && ! is_array($d[$k])) {
                        $d[$k] = $peta[$d[$k]] ?? null;
                    }
                }

                return ['type' => $b['type'], 'data' => $d];
            }, array_values($h->blok ?? []))])->all(),
            'menu_utama' => $menu((array) atur('menu_utama')), 'menu_kaki' => $menu((array) atur('menu_kaki')),
        ];
    }

    private static function tanpaFoto(array $d): array
    {
        foreach ($d as $k => $v) {
            if ($k === 'gambar') {
                $d[$k] = null;
            } elseif ($k === 'foto') {
                $d[$k] = [];
            } elseif (is_array($v)) {
                $d[$k] = static::tanpaFoto($v);
            }
        }

        return $d;
    }

    /** Memeriksa berkas dari luar. Hanya bagian yang dikenal yang diambil. */
    public static function baca(string $json): array
    {
        $j = strlen($json) <= 2_000_000 ? json_decode($json, true, 40) : null;
        if (! is_array($j) || ($j['format'] ?? '') !== 'cms-serbaguna/1') {
            throw ValidationException::withMessages(['susunan' => 'Berkas ini bukan susunan dari CMS Serbaguna.']);
        }
        $slug = ['required', 'string', 'max:200', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'];
        $kunci = ['required', 'string', 'max:60', 'regex:/^[a-z][a-z0-9_]*$/'];
        $v = Validator::make($j, [
            'nama' => 'required|string|max:100', 'modul' => 'required|array', 'modul.*' => [Rule::in(array_keys(config('cms.modul')))],
            'pengaturan' => 'nullable|array', 'pengaturan.warna' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'], 'pengaturan.huruf' => ['nullable', Rule::in(['modern', 'ramah', 'klasik'])], 'pengaturan.sudut' => ['nullable', Rule::in(['tajam', 'lembut', 'bulat'])],
            'pengaturan.label_toko' => 'nullable|string|max:40', 'pengaturan.label_blog' => 'nullable|string|max:40', 'pengaturan.lebar_struk' => ['nullable', Rule::in(['58', '80'])],
            'pengaturan.metode_kasir' => 'nullable|array', 'pengaturan.metode_kasir.*' => [Rule::in(array_keys(config('cms.metode')))], 'pengaturan.metode_toko' => 'nullable|array', 'pengaturan.metode_toko.*' => [Rule::in(array_keys(config('cms.metode')))],
            'pengaturan.menu_admin' => 'nullable|array', 'pengaturan.menu_admin.*.kunci' => [Rule::in(array_keys(MenuAdmin::BAWAAN))], 'pengaturan.menu_admin.*.label' => 'nullable|string|max:40', 'pengaturan.menu_admin.*.tampil' => 'boolean',
            'tipe' => 'nullable|array|max:60', 'tipe.*.nama' => 'required|string|max:255', 'tipe.*.slug' => [...$slug, Rule::notIn(config('cms.slug_terlarang'))], 'tipe.*.ikon' => ['required', Rule::in(array_keys(Bidang::IKON))], 'tipe.*.deskripsi' => 'nullable|string|max:300', 'tipe.*.halaman_detail' => 'boolean', 'tipe.*.urutan' => 'integer|min:0',
            'tipe.*.kolom' => 'nullable|array|max:60', 'tipe.*.kolom.*.label' => 'required|string|max:60', 'tipe.*.kolom.*.kunci' => $kunci, 'tipe.*.kolom.*.jenis' => ['required', Rule::in(array_keys(Bidang::KOLOM))], 'tipe.*.kolom.*.pilihan' => 'nullable|array', 'tipe.*.kolom.*.pilihan.*' => 'string|max:150',
            'formulir' => 'nullable|array|max:40', 'formulir.*.nama' => 'required|string|max:255', 'formulir.*.slug' => $slug, 'formulir.*.ikon' => ['nullable', Rule::in(array_keys(Bidang::IKON))], 'formulir.*.pembuka' => 'nullable|string|max:3000', 'formulir.*.awalan' => 'nullable|alpha_num:ascii|max:10', 'formulir.*.tombol' => 'nullable|string|max:60', 'formulir.*.pesan_selesai' => 'nullable|string|max:3000', 'formulir.*.kolom_cek' => 'nullable|string|max:60', 'formulir.*.urutan' => 'integer|min:0', 'formulir.*.status' => 'nullable|array|max:30', 'formulir.*.status.*' => 'string|max:60',
            'formulir.*.kolom' => 'required|array|max:100', 'formulir.*.kolom.*.label' => 'required|string|max:200', 'formulir.*.kolom.*.kunci' => $kunci, 'formulir.*.kolom.*.jenis' => ['required', Rule::in(array_keys(Formulir::JENIS))], 'formulir.*.kolom.*.wajib' => 'boolean', 'formulir.*.kolom.*.bantuan' => 'nullable|string|max:300', 'formulir.*.kolom.*.tipe' => 'nullable|string|max:200', 'formulir.*.kolom.*.pilihan' => 'nullable|array|max:200', 'formulir.*.kolom.*.pilihan.*' => 'string|max:150',
            'kategori_produk' => 'nullable|array|max:300', 'kategori_produk.*' => 'string|max:255',
            'halaman' => 'nullable|array|max:200', 'halaman.*.judul' => 'required|string|max:255', 'halaman.*.slug' => [...$slug, Rule::notIn(config('cms.slug_terlarang'))], 'halaman.*.deskripsi' => 'nullable|string|max:300', 'halaman.*.beranda' => 'boolean', 'halaman.*.blok' => 'nullable|array|max:100', 'halaman.*.blok.*.type' => ['required', Rule::in(Bidang::BLOK)], 'halaman.*.blok.*.data' => 'present|array',
            'menu_utama' => 'nullable|array|max:60', 'menu_kaki' => 'nullable|array|max:60',
        ]);
        if ($v->fails()) {
            throw ValidationException::withMessages(['susunan' => 'Berkas susunan rusak atau tidak lengkap: '.$v->errors()->first()]);
        }
        $aman = $v->validated();
        foreach ($aman['halaman'] ?? [] as $n => $_) {
            foreach ($j['halaman'][$n]['blok'] ?? [] as $m => $b) {
                $aman['halaman'][$n]['blok'][$m]['data'] = static::tanpaFoto($b['data']);
            }
        }
        $menu = function ($isi, $dalam = 0) use (&$menu) {
            return array_values(array_map(fn ($m) => ['label' => mb_substr((string) ($m['label'] ?? ''), 0, 60), 'tujuan' => mb_substr((string) ($m['tujuan'] ?? ''), 0, 220), 'url' => isset($m['url']) ? mb_substr((string) $m['url'], 0, 500) : null, 'baru' => (bool) ($m['baru'] ?? false), 'anak' => $dalam ? [] : $menu((array) ($m['anak'] ?? []), 1)], array_filter((array) $isi, 'is_array')));
        };
        foreach (['menu_utama', 'menu_kaki'] as $m) {
            if (isset($j[$m])) {
                $aman[$m] = $menu($j[$m]);
            }
        }
        $aman['pengaturan'] = array_filter($aman['pengaturan'] ?? [], fn ($x) => $x !== null);

        return $aman;
    }
}
