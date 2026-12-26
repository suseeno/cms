<?php

namespace App\Support;

use App\Models\MutasiStok;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Satu pintu untuk semua penjualan, baik dari toko online maupun kasir. Harga dan stok selalu dihitung di server. */
class Penjualan
{
    /**
     * @param  array<int,int>  $keranjang  id produk => jumlah
     */
    public static function buat(string $sumber, array $keranjang, array $data): Pesanan
    {
        if (! $keranjang) {
            static::tolak('Keranjang masih kosong.');
        }

        return DB::transaction(function () use ($sumber, $keranjang, $data) {
            // Dikunci berurutan supaya dua transaksi bersamaan tidak menjual stok yang sama.
            $produk = Produk::whereKey(array_keys($keranjang))->where('aktif', true)
                ->when($sumber === 'online', fn ($q) => $q->where('tampil_toko', true))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $item = [];
            foreach ($keranjang as $id => $jumlah) {
                $p = $produk[$id] ?? static::tolak('Ada produk yang sudah tidak dijual. Muat ulang halaman lalu coba lagi.');
                if ($jumlah < 1) {
                    static::tolak("Jumlah {$p->nama} tidak valid.");
                }
                if ($p->lacak_stok && $p->stok < $jumlah) {
                    static::tolak("Stok {$p->nama} tersisa ".max(0, $p->stok).'.');
                }
                $item[] = ['produk_id' => $p->id, 'nama' => $p->nama, 'harga' => $p->harga, 'harga_modal' => $p->harga_modal, 'jumlah' => $jumlah, 'subtotal' => $p->harga * $jumlah];
            }

            $hitung = static::hitung(array_sum(array_column($item, 'subtotal')), $data['diskon'] ?? 0, $data['ongkir'] ?? 0);
            if (isset($data['total_layar']) && (int) $data['total_layar'] !== $hitung['total']) {
                static::tolak('Harga atau pajak berubah. Muat ulang halaman lalu coba lagi.');
            }
            unset($data['total_layar'], $data['diskon'], $data['ongkir']);

            if ($sumber === 'kasir') {
                $dibayar = $data['metode'] === 'tunai' ? (int) ($data['dibayar'] ?? 0) : $hitung['total'];
                if ($dibayar < $hitung['total']) {
                    static::tolak('Uang yang diterima masih kurang.');
                }
                $data['dibayar'] = $dibayar;
                $data['kembalian'] = $dibayar - $hitung['total'];
            }

            $pesanan = Pesanan::create([...$data, ...$hitung, 'sumber' => $sumber, 'token' => Str::random(40), 'status' => $sumber === 'kasir' ? 'selesai' : 'menunggu']);
            $pesanan->update(['nomor' => ($sumber === 'kasir' ? 'KSR' : 'INV').now()->format('ymd').'-'.str_pad($pesanan->id, 5, '0', STR_PAD_LEFT)]);
            $pesanan->item()->createMany($item);

            foreach ($item as $i) {
                static::mutasi($produk[$i['produk_id']], -$i['jumlah'], 'Penjualan '.$pesanan->nomor, $pesanan->id);
            }

            return $pesanan;
        }, 3);
    }

    public static function hitung(int $subtotal, int $diskon = 0, int $ongkir = 0): array
    {
        $diskon = max(0, min($diskon, $subtotal));
        $pajak = (int) round(($subtotal - $diskon) * (float) atur('pajak', 0) / 100);

        return ['subtotal' => $subtotal, 'diskon' => $diskon, 'pajak' => $pajak, 'ongkir' => $ongkir, 'total' => $subtotal - $diskon + $pajak + $ongkir];
    }

    /** Pesanan yang dibatalkan mengembalikan stoknya dan tidak bisa dihidupkan lagi. */
    public static function ubahStatus(Pesanan $pesanan, string $status): void
    {
        abort_unless(array_key_exists($status, config('cms.status')), 422);
        DB::transaction(function () use ($pesanan, $status) {
            $kini = Pesanan::whereKey($pesanan->id)->lockForUpdate()->firstOrFail();
            if ($kini->status === 'batal') {
                static::tolak('Pesanan ini sudah dibatalkan.');
            }
            if ($status === 'batal') {
                foreach ($kini->item()->orderBy('produk_id')->get() as $i) {
                    if ($p = Produk::whereKey($i->produk_id)->lockForUpdate()->first()) {
                        static::mutasi($p, $i->jumlah, 'Pembatalan '.$kini->nomor, $kini->id);
                    }
                }
            }
            $kini->update(['status' => $status]);
        }, 3);
        $pesanan->refresh();
    }

    public static function sesuaikanStok(Produk $produk, int $selisih, string $keterangan): void
    {
        DB::transaction(function () use ($produk, $selisih, $keterangan) {
            $p = Produk::whereKey($produk->id)->lockForUpdate()->firstOrFail();
            if ($p->stok + $selisih < 0) {
                static::tolak('Stok tidak boleh kurang dari nol.');
            }
            static::mutasi($p, $selisih, $keterangan, null, true);
        });
        $produk->refresh();
    }

    private static function mutasi(Produk $p, int $jumlah, string $ket, ?int $pesanan = null, bool $paksa = false): void
    {
        if (! $p->lacak_stok && ! $paksa) {
            return;
        }
        $p->stok += $jumlah;
        $p->save();
        MutasiStok::create(['produk_id' => $p->id, 'pesanan_id' => $pesanan, 'user_id' => auth()->id(), 'jumlah' => $jumlah, 'stok_akhir' => $p->stok, 'keterangan' => $ket]);
    }

    private static function tolak(string $pesan): never
    {
        throw ValidationException::withMessages(['keranjang' => $pesan]);
    }
}
