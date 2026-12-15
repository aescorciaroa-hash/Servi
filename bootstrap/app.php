<?php

use App\Http\Middleware\CheckRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => CheckRole::class,
        ]);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        // El dueño siempre vuelve a su panel (salvo en modo cliente)
        $middleware->web(append: [\App\Http\Middleware\KeepOwnerInPanel::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
