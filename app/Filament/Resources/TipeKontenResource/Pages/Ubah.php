<?php

namespace App\Filament\Resources\TipeKontenResource\Pages;

use App\Filament\Resources\TipeKontenResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class Ubah extends EditRecord
{
    protected static string $resource = TipeKontenResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
