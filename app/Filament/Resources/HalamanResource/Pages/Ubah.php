<?php

namespace App\Filament\Resources\HalamanResource\Pages;

use App\Filament\Resources\HalamanResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class Ubah extends EditRecord
{
    protected static string $resource = HalamanResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\Action::make('lihat')->label('Lihat')->color('gray')->url(fn () => $this->record->url(), true), Actions\DeleteAction::make()];
    }
}
