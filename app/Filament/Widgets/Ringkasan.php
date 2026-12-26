<?php

namespace App\Filament\Widgets;

use App\Models\Artikel;
use App\Models\Formulir;
use App\Models\Halaman;
use App\Models\Pesanan;
use App\Models\PesanMasuk;
use App\Models\Produk;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class Ringkasan extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $s = [];
        if ((modul('toko') || modul('kasir')) && auth()->user()->berperan('admin')) {
            $hari = Pesanan::terjual()->where('created_at', '>=', today());
            $s[] = Stat::make('Penjualan hari ini', rupiah((clone $hari)->sum('total')))->description((clone $hari)->count().' transaksi');
            $s[] = Stat::make('Menunggu pembayaran', Pesanan::where('status', 'menunggu')->count())->url('/admin/pesanan');
            $s[] = Stat::make('Stok menipis', Produk::where('aktif', true)->where('lacak_stok', true)->whereColumn('stok', '<=', 'stok_minimum')->count())->url('/admin/produk');
        }
        if (modul('formulir') && auth()->user()->berperan('admin', 'petugas')) {
            foreach (Formulir::orderBy('urutan')->limit(3)->withCount(['kiriman', 'kiriman as belum' => fn ($q) => $q->where('dibaca', false)])->get() as $f) {
                $s[] = Stat::make($f->nama, $f->kiriman_count)->description($f->belum ? $f->belum.' belum dibaca' : 'Semua sudah dibaca')->url('/admin/kiriman?formulir='.$f->id);
            }
        }
        if (modul('situs') && auth()->user()->berperan('admin', 'editor')) {
            $s[] = Stat::make('Halaman terbit', Halaman::terbit()->count())->url('/admin/halaman');
            $s[] = Stat::make('Pesan belum dibaca', PesanMasuk::where('dibaca', false)->count())->url('/admin/pesan');
        }
        if (modul('blog') && auth()->user()->berperan('admin', 'editor')) {
            $s[] = Stat::make('Artikel terbit', Artikel::terbit()->count())->url('/admin/artikel');
        }

        return $s;
    }
}
