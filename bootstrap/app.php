<?php

use App\Http\Middleware\EnforcePlanLimits;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureRestaurantMember;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\IdentifyGuest;
use App\Http\Middleware\SetCurrentBranch;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use SimpleSoftwareIO\QrCode\QrCodeServiceProvider;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withProviders([
        QrCodeServiceProvider::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetLocale::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'webhooks/*',
        ]);

        $middleware->encryptCookies(except: [
            'appixen_guest',
        ]);

        $middleware->alias([
            'restaurant.member' => EnsureRestaurantMember::class,
            'platform.admin' => EnsurePlatformAdmin::class,
            'role' => EnsureRole::class,
            'branch' => SetCurrentBranch::class,
            'plan-limit' => EnforcePlanLimits::class,
            'guest' => IdentifyGuest::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();