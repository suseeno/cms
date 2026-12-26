<?php

namespace App\Http\Middleware;

use App\Support\Pemasang;
use Closure;
use Illuminate\Http\Request;

class PastikanTerpasang
{
    public function handle(Request $request, Closure $next)
    {
        if (Pemasang::terpasang()) {
            return $request->is('pasang') ? redirect('/') : $next($request);
        }

        return $request->is('pasang', 'up') ? $next($request) : redirect('/pasang');
    }
}
