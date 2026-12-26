<?php

namespace App\Support;

use App\Models\Formulir;
use App\Models\Halaman;
use App\Models\TipeKonten;

/** Menu website yang disusun sendiri dari panel admin. */
class Menu
{
    /** Pilihan tujuan untuk penyusun menu. */
    public static function tujuan(): array
    {
        $sistem = array_filter(['sistem:blog' => modul('blog') ? atur('label_blog') : null, 'sistem:toko' => modul('toko') ? atur('label_toko') : null, 'sistem:keranjang' => modul('toko') ? 'Keranjang' : null, 'sistem:cek-status' => modul('formulir') ? 'Cek status' : null]);

        return array_filter([
            'Halaman' => Halaman::orderBy('judul')->get()->mapWithKeys(fn ($h) => ["halaman:{$h->id}" => $h->judul])->all(),
            'Tipe konten' => TipeKonten::orderBy('urutan')->get()->mapWithKeys(fn ($t) => ["tipe:{$t->id}" => $t->nama])->all(),
            'Formulir' => modul('formulir') ? Formulir::orderBy('urutan')->get()->mapWithKeys(fn ($f) => ["formulir:{$f->id}" => $f->nama])->all() : [],
            'Bawaan' => $sistem,
            'Lainnya' => ['url' => 'Tautan sendiri', 'induk' => 'Hanya judul (punya submenu)'],
        ]);
    }

    /** @return array<int,array{label:string,url:?string,baru:bool,anak:array}> */
    public static function ambil(string $lokasi): array
    {
        return (function () use ($lokasi) {
            $item = array_values((array) atur($lokasi, []));
            $halaman = Halaman::terbit()->get()->keyBy('id');
            $tipe = TipeKonten::all()->keyBy('id');
            $formulir = modul('formulir') ? Formulir::where('aktif', true)->get()->keyBy('id') : collect();
            $susun = function (array $i) use (&$susun, $halaman, $tipe, $formulir): ?array {
                [$jenis, $id] = array_pad(explode(':', (string) ($i['tujuan'] ?? ''), 2), 2, null);
                $anak = array_values(array_filter(array_map($susun, array_values((array) ($i['anak'] ?? [])))));
                $url = match ($jenis) {
                    'halaman' => $halaman->get($id)?->url(),
                    'tipe' => $tipe->get($id)?->url(),
                    'formulir' => $formulir->get($id)?->url(),
                    'sistem' => modul(['keranjang' => 'toko', 'cek-status' => 'formulir'][$id] ?? (string) $id) ? "/{$id}" : null,
                    'url' => tautan_aman($i['url'] ?? ''),
                    default => null,
                };

                return $url === null && ! $anak ? null : ['label' => (string) ($i['label'] ?? ''), 'url' => $url, 'baru' => (bool) ($i['baru'] ?? false), 'anak' => $anak];
            };

            return array_values(array_filter(array_map($susun, $item)));
        })();
    }
}
