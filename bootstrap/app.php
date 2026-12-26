<?php

use App\Http\Middleware\ButuhModul;
use App\Http\Middleware\PastikanTerpasang;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// Pemasangan pertama: buat .env beserta kunci enkripsinya supaya tidak perlu terminal.
$env = dirname(__DIR__).'/.env';
if (! is_file($env) && is_file("$env.example")) {
    @file_put_contents($env, preg_replace('/^APP_KEY=$/m', 'APP_KEY=base64:'.base64_encode(random_bytes(32)), file_get_contents("$env.example")), LOCK_EX);
    @chmod($env, 0600);
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(PastikanTerpasang::class);
        $middleware->alias(['modul' => ButuhModul::class]);
        $middleware->redirectGuestsTo('/admin/login');
    })
    ->withExceptions(fn (Exceptions $exceptions) => null)->create();
