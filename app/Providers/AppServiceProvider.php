<?php

namespace App\Providers;

use App\Support\Menu;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('formulir', fn (Request $r) => Limit::perMinute(6)->by($r->ip()));
        View::composer('components.rangka', fn ($v) => $v->with(['menuUtama' => Menu::ambil('menu_utama'), 'menuKaki' => Menu::ambil('menu_kaki')]));
    }
}
