<?php

namespace App\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Database\Eloquent\Model;

/** Avatar dari inisial, dibuat di sini supaya nama pengguna tidak dikirim ke layanan luar. */
class AvatarLokal implements AvatarProvider
{
    public function get(Model|\Illuminate\Contracts\Auth\Authenticatable $record): string
    {
        $huruf = e(mb_strtoupper(mb_substr(trim((string) $record->name), 0, 1)) ?: '?');
        $w = atur('warna', '#1d4ed8');

        return 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="'.$w.'"/><text x="32" y="42" font-family="sans-serif" font-size="28" text-anchor="middle" fill="'.warna_teks($w).'">'.$huruf.'</text></svg>');
    }
}
