<?php

use App\Http\Middleware\ActiveAccount;
use App\Http\Middleware\ProtectWebResponse;
use App\Http\Middleware\RequireRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(prepend: [ProtectWebResponse::class]);
        $middleware->alias(['active' => ActiveAccount::class, 'role' => RequireRole::class]);
        $middleware->redirectUsersTo('/dashboard');
    })
    ->withExceptions()
    ->create();
