<?php

namespace App\Filament\Resources\EntriResource\Pages;

use App\Filament\Resources\EntriResource;
use App\Models\TipeKonten;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Livewire\Attributes\Locked;

class Daftar extends ListRecords
{
    protected static string $resource = EntriResource::class;

    #[Locked]
    public int $tipe = 0;

    public function mount(): void
    {
        $this->tipe = TipeKonten::findOrFail((int) request()->query('tipe'))->id;
        parent::mount();
    }

    public function getTitle(): string
    {
        return TipeKonten::find($this->tipe)?->nama ?? 'Isi';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Tambah')->url(EntriResource::getUrl('create', ['tipe' => $this->tipe]))];
    }
}
