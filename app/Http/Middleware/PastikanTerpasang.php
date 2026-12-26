<?php

namespace App\Http\Middleware;

use App\Models\Pengaturan;
use App\Support\Pemasang;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

class PastikanTerpasang
{
    public function handle(Request $request, Closure $next)
    {
        if (Pemasang::terpasang()) {
            $this->perbarui();

            return $request->is('pasang') ? redirect('/') : $next($request);
        }

        return $request->is('pasang', 'up') ? $next($request) : redirect('/pasang');
    }

    /** Berkas versi baru cukup ditimpa; perubahan databasenya dijalankan di sini sekali saja. */
    private function perbarui(): void
    {
        if ((int) atur('versi', 1) >= config('cms.versi')) {
            return;
        }
        Cache::lock('cms.perbarui', 300)->block(60, function () {
            Pengaturan::segarkan();
            if ((int) atur('versi', 1) < config('cms.versi')) {
                Artisan::call('migrate', ['--force' => true]);
                Pengaturan::simpan(['versi' => config('cms.versi')]);
            }
        });
    }
}
