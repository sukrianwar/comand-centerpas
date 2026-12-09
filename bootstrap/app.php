<?php

use App\Http\Middleware\EnsureCommandCenterAccess;
use App\Http\Middleware\RestrictGuardToMemberArea;
use App\Http\Middleware\SecurityHeaders;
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
        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            'commandcenter' => EnsureCommandCenterAccess::class,
            'restrict.guard' => RestrictGuardToMemberArea::class,
        ]);

        // Proxy tepercaya diambil dari env TRUSTED_PROXIES (dipisah koma).
        // Kosong = tidak mempercayai proxy mana pun (aman untuk produksi).
        $trustedProxies = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', ''))
        )));

        $middleware->trustProxies(at: $trustedProxies ?: null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
