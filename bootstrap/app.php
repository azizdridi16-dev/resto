<?php

use App\Http\Middleware\EnsurePlatformAccess;
use App\Http\Middleware\EnsureDriverAccess;
use App\Http\Middleware\EnsureRestaurantAccess;
use App\Http\Middleware\EnsureUserIsActive;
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
            'auth.active' => EnsureUserIsActive::class,
            'restaurant' => EnsureRestaurantAccess::class,
            'platform' => EnsurePlatformAccess::class,
            'driver' => EnsureDriverAccess::class,
        ]);

        // Guest pages never see the admin bar; auth pages get session fixes.
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
