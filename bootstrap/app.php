<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\AuthStudent;
use App\Http\Middleware\EnsureAdminRole;
use App\Http\Middleware\EnsureTwoFactorIsConfigured;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddSecurityHeaders::class,
        ]);
        $middleware->alias([
            'student' => AuthStudent::class,
            'admin.role' => EnsureAdminRole::class,
            'admin.2fa' => EnsureTwoFactorIsConfigured::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
