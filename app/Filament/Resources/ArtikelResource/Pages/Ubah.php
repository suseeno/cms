<?php

namespace App\Filament\Resources\ArtikelResource\Pages;

use App\Filament\Resources\ArtikelResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class Ubah extends EditRecord
{
    protected static string $resource = ArtikelResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\Action::make('lihat')->label('Lihat')->color('gray')->url(fn () => $this->record->url(), true), Actions\DeleteAction::make()];
    }
}
