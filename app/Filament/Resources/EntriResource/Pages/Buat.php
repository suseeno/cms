<?php

namespace App\Filament\Resources\EntriResource\Pages;

use App\Filament\Resources\EntriResource;
use App\Models\TipeKonten;
use Filament\Resources\Pages\CreateRecord;
use Livewire\Attributes\Locked;

class Buat extends CreateRecord
{
    protected static string $resource = EntriResource::class;

    protected static bool $canCreateAnother = false;

    #[Locked]
    public int $tipe = 0;

    public function mount(): void
    {
        $this->tipe = TipeKonten::findOrFail((int) request()->query('tipe'))->id;
        parent::mount();
    }

    public function getTitle(): string
    {
        return 'Tambah '.TipeKonten::find($this->tipe)?->nama;
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [...$data, 'tipe_konten_id' => $this->tipe];
    }

    protected function getRedirectUrl(): string
    {
        return EntriResource::getUrl('index', ['tipe' => $this->tipe]);
    }
}
