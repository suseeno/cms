<?php

namespace App\Support;

use Filament\Navigation\NavigationItem;

/** Nama, urutan, dan tampil-tidaknya menu di panel admin, semuanya diatur dari Penyusun Menu. */
class MenuAdmin
{
    public const BAWAAN = [
        'halaman' => 'Halaman', 'entri' => 'Isi tipe konten', 'artikel' => 'Artikel', 'kategori' => 'Kategori', 'pesan' => 'Pesan masuk', 'kiriman' => 'Data formulir',
        'pesanan' => 'Pesanan', 'produk' => 'Produk', 'laporan' => 'Laporan', 'shift' => 'Shift kasir',
        'jenis' => 'Jenis website', 'tipe' => 'Tipe konten', 'formulir' => 'Pembuat formulir', 'menu' => 'Penyusun menu', 'pengguna' => 'Pengguna', 'pengaturan' => 'Pengaturan',
    ];

    /** @return array{label:string,tampil:bool,urutan:int} */
    public static function butir(string $kunci): array
    {
        foreach (array_values((array) atur('menu_admin', [])) as $n => $i) {
            if (($i['kunci'] ?? null) === $kunci) {
                // Dua menu ini selalu tampil supaya pengaturan tidak pernah terkunci.
                return ['label' => ($i['label'] ?? '') ?: self::BAWAAN[$kunci], 'tampil' => ($i['tampil'] ?? true) || in_array($kunci, ['menu', 'pengaturan'], true), 'urutan' => $n];
            }
        }

        return ['label' => self::BAWAAN[$kunci], 'tampil' => true, 'urutan' => 100 + array_search($kunci, array_keys(self::BAWAAN), true)];
    }

    /** Isi awal penyusun menu admin: susunan tersimpan ditambah menu baru yang belum ada di sana. */
    public static function semua(): array
    {
        $isi = array_values((array) atur('menu_admin', []));
        $ada = array_column($isi, 'kunci');
        foreach (self::BAWAAN as $k => $l) {
            if (! in_array($k, $ada, true)) {
                $isi[] = ['kunci' => $k, 'label' => $l, 'url' => null, 'tampil' => true];
            }
        }

        return $isi;
    }

    public static function tautan(): array
    {
        return [
            NavigationItem::make('Buka layar kasir')->url('/kasir', true)->icon('heroicon-o-calculator')->group('Penjualan')->sort(-1)->visible(fn () => modul('kasir') && auth()->user()?->berperan('admin')),
            NavigationItem::make('Lihat website')->url('/', true)->icon('heroicon-o-arrow-top-right-on-square')->sort(-1)->visible(fn () => modul('situs')),
        ];
    }
}
