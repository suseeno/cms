<?php

namespace App\Filament\Pages;

use App\Filament\IkutMenu;
use Filament\Pages\Page;
use App\Support\HitungLaporan;
use Livewire\Attributes\Url;

class Laporan extends Page
{
    use IkutMenu;

    const KUNCI = 'laporan';

    const MODUL = ['toko', 'kasir'];

    const PERAN = ['admin'];

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan';

    protected static ?string $slug = 'laporan';

    protected static ?string $title = 'Laporan penjualan';

    protected string $view = 'panel.laporan';

    #[Url]
    public string $dari = '';

    #[Url]
    public string $sampai = '';

    public function mount(): void
    {
        $this->dari = $this->dari ?: now()->startOfMonth()->toDateString();
        $this->sampai = $this->sampai ?: now()->toDateString();
    }

    protected function getViewData(): array
    {
        return HitungLaporan::untuk($this->dari, $this->sampai);
    }
}
