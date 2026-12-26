<?php

namespace App\Filament\Resources\TipeKontenResource\Pages;

use App\Filament\Resources\TipeKontenResource;
use Filament\Resources\Pages\CreateRecord;

class Buat extends CreateRecord
{
    protected static string $resource = TipeKontenResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->record]);
    }
}
