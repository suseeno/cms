<?php

namespace App\Filament\Resources\TipeKontenResource\Pages;

use App\Filament\Resources\TipeKontenResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class Daftar extends ListRecords
{
    protected static string $resource = TipeKontenResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
