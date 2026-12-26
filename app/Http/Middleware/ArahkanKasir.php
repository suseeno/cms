<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Akun kasir langsung masuk ke layar kasir, bukan ke panel admin. */
class ArahkanKasir
{
    public function handle(Request $request, Closure $next)
    {
        return $request->user()?->peran === 'kasir' && ! $request->routeIs('filament.admin.auth.*') ? redirect('/kasir') : $next($request);
    }
}
