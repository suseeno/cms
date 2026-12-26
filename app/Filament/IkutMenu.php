<?php

namespace App\Filament;

use App\Support\MenuAdmin;
use Illuminate\Database\Eloquent\Model;

/** Dipakai resource dan halaman panel: nama dan urutan ikut Penyusun Menu, akses ikut modul dan peran. */
trait IkutMenu
{
    public static function getNavigationLabel(): string
    {
        return MenuAdmin::butir(static::KUNCI)['label'];
    }

    public static function getNavigationSort(): ?int
    {
        return MenuAdmin::butir(static::KUNCI)['urutan'];
    }

    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        return MenuAdmin::butir(static::KUNCI)['tampil'];
    }

    public static function boleh(): bool
    {
        $modul = static::MODUL;

        return (! $modul || collect($modul)->contains(fn ($m) => modul($m))) && (bool) auth()->user()?->berperan(...static::PERAN);
    }

    public static function canAccess(array $parameters = []): bool
    {
        return static::boleh();
    }
}
