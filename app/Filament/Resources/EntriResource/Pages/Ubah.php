<?php

namespace App\Filament\Resources\EntriResource\Pages;

use App\Filament\Resources\EntriResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class Ubah extends EditRecord
{
    protected static string $resource = EntriResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\Action::make('lihat')->label('Lihat')->color('gray')->url(fn () => $this->record->url(), true), Actions\DeleteAction::make()->successRedirectUrl(EntriResource::getUrl('index', ['tipe' => $this->record->tipe_konten_id]))];
    }

    public function getTitle(): string
    {
        return $this->record->judul;
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getRedirectUrl(): ?string
    {
        return EntriResource::getUrl('index', ['tipe' => $this->record->tipe_konten_id]);
    }
}
