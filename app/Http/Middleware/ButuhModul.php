<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ButuhModul
{
    public function handle(Request $request, Closure $next, string ...$modul)
    {
        abort_unless(collect($modul)->contains(fn ($m) => modul($m)), 404);

        return $next($request);
    }
}
