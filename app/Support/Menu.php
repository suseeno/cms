<?php

namespace App\Support;

use App\Models\Halaman;
use App\Models\TipeKonten;

/** Menu website yang disusun sendiri dari panel admin. */
class Menu
{
    /** Pilihan tujuan untuk penyusun menu. */
    public static function tujuan(): array
    {
        $sistem = array_filter(['sistem:blog' => modul('blog') ? 'Blog' : null, 'sistem:toko' => modul('toko') ? 'Toko' : null, 'sistem:keranjang' => modul('toko') ? 'Keranjang' : null]);

        return array_filter([
            'Halaman' => Halaman::orderBy('judul')->get()->mapWithKeys(fn ($h) => ["halaman:{$h->id}" => $h->judul])->all(),
            'Tipe konten' => TipeKonten::orderBy('urutan')->get()->mapWithKeys(fn ($t) => ["tipe:{$t->id}" => $t->nama])->all(),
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
            $susun = function (array $i) use (&$susun, $halaman, $tipe): ?array {
                [$jenis, $id] = array_pad(explode(':', (string) ($i['tujuan'] ?? ''), 2), 2, null);
                $anak = array_values(array_filter(array_map($susun, array_values((array) ($i['anak'] ?? [])))));
                $url = match ($jenis) {
                    'halaman' => $halaman->get($id)?->url(),
                    'tipe' => $tipe->get($id)?->url(),
                    'sistem' => modul($id === 'keranjang' ? 'toko' : (string) $id) ? "/{$id}" : null,
                    'url' => tautan_aman($i['url'] ?? ''),
                    default => null,
                };

                return $url === null && ! $anak ? null : ['label' => (string) ($i['label'] ?? ''), 'url' => $url, 'baru' => (bool) ($i['baru'] ?? false), 'anak' => $anak];
            };

            return array_values(array_filter(array_map($susun, $item)));
        })();
    }
}
