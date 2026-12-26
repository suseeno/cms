<?php

namespace App\Support;

use App\Models\ItemPesanan;
use App\Models\Pesanan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class HitungLaporan
{
    /** @return array{0:CarbonImmutable,1:CarbonImmutable} */
    public static function rentang(?string $dari, ?string $sampai): array
    {
        $baca = function (?string $t, CarbonImmutable $cadangan) {
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $t) ? CarbonImmutable::parse($t) : $cadangan;
        };
        $a = $baca($dari, CarbonImmutable::now()->startOfMonth())->startOfDay();
        $b = $baca($sampai, CarbonImmutable::now())->endOfDay();

        return $a <= $b ? [$a, $b] : [$b->startOfDay(), $a->endOfDay()];
    }

    public static function untuk(?string $dari, ?string $sampai): array
    {
        $r = static::rentang($dari, $sampai);
        $p = fn () => Pesanan::terjual()->whereBetween('created_at', $r);
        $item = fn () => ItemPesanan::whereHas('pesanan', fn ($q) => $q->terjual()->whereBetween('created_at', $r));
        $j = $p()->selectRaw('count(*) n, coalesce(sum(total),0) total, coalesce(sum(subtotal),0) subtotal, coalesce(sum(diskon),0) diskon, coalesce(sum(pajak),0) pajak, coalesce(sum(ongkir),0) ongkir')->first();
        $modal = (int) $item()->sum(DB::raw('harga_modal * jumlah'));

        return [
            'jumlah' => (int) $j->n, 'total' => (int) $j->total, 'pajak' => (int) $j->pajak, 'ongkir' => (int) $j->ongkir, 'diskon' => (int) $j->diskon,
            // Pajak dan ongkir bukan pendapatan toko, jadi tidak ikut dihitung sebagai laba.
            'laba' => (int) $j->subtotal - (int) $j->diskon - $modal,
            'metode' => $p()->selectRaw('metode, sumber, count(*) n, sum(total) total')->groupBy('metode', 'sumber')->orderByDesc('total')->get(),
            'terlaris' => $item()->selectRaw('nama, sum(jumlah) jumlah, sum(subtotal) subtotal')->groupBy('nama')->orderByDesc('jumlah')->limit(10)->get(),
        ];
    }
}
