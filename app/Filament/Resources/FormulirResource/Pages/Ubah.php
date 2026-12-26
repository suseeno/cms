<?php

namespace App\Filament\Resources\FormulirResource\Pages;

use App\Filament\Resources\FormulirResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class Ubah extends EditRecord
{
    protected static string $resource = FormulirResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\Action::make('lihat')->label('Lihat')->color('gray')->url(fn () => $this->record->url(), true), Actions\DeleteAction::make()];
    }
}
