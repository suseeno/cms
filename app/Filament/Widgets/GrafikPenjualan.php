<?php

namespace App\Filament\Widgets;

use App\Models\Pesanan;
use Filament\Widgets\ChartWidget;

class GrafikPenjualan extends ChartWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Penjualan 14 hari terakhir';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '260px';

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return (modul('toko') || modul('kasir')) && (bool) auth()->user()?->berperan('admin');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $isi = Pesanan::terjual()->where('created_at', '>=', today()->subDays(13))->selectRaw('date(created_at) hari, sum(total) total')->groupBy('hari')->pluck('total', 'hari');
        $hari = collect(range(13, 0))->map(fn ($n) => today()->subDays($n));

        return ['datasets' => [['label' => 'Penjualan (Rp)', 'data' => $hari->map(fn ($h) => (int) ($isi[$h->toDateString()] ?? 0))->all()]], 'labels' => $hari->map(fn ($h) => $h->translatedFormat('j M'))->all()];
    }
}
