<?php

namespace App\Filament\Resources\KirimanResource\Pages;

use App\Filament\Resources\KirimanResource;
use App\Models\Formulir;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Livewire\Attributes\Locked;

class Daftar extends ListRecords
{
    protected static string $resource = KirimanResource::class;

    #[Locked]
    public int $formulir = 0;

    private ?Formulir $isi = null;

    public function mount(): void
    {
        $this->formulir = Formulir::findOrFail((int) request()->query('formulir'))->id;
        parent::mount();
    }

    public function formulirIni(): Formulir
    {
        // Tabel disiapkan sebelum mount(), jadi id-nya dibaca dari alamat pada pemuatan pertama.
        return $this->isi ??= Formulir::findOrFail($this->formulir ?: (int) request()->query('formulir'));
    }

    public function getTitle(): string
    {
        return $this->formulirIni()->nama;
    }

    public function getSubheading(): ?string
    {
        return $this->formulirIni()->tutupKarena();
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('unduh')->label('Unduh Excel (CSV)')->color('gray')->icon('heroicon-o-arrow-down-tray')->url('/kiriman-'.$this->formulirIni()->id.'.csv'),
            Action::make('buka')->label('Buka formulir')->url($this->formulirIni()->url(), true),
        ];
    }
}
