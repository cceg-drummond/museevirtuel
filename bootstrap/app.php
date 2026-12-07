<?php

use App\Http\Middleware\EnsureCoursNonVerrouille;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocaleMiddleware;
use App\Http\Middleware\ValidatePostSize;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Remplace le ValidatePostSize de Laravel par notre version 2 Go
        // pour rester synchronisé avec la config PHP-FPM et Nginx.
        $middleware->replace(
            Illuminate\Http\Middleware\ValidatePostSize::class,
            ValidatePostSize::class,
        );

        // En production, Cloudflare termine le HTTPS et joint l'app par un réseau Docker privé :
        // sans cela, Laravel générerait des liens en http:// et verrait l'IP du proxy.
        // Seules les adresses privées sont crues, car l'app n'est jamais exposée directement.
        $middleware->trustProxies(at: [
            '127.0.0.1',
            '::1',
            '10.0.0.0/8',
            '172.16.0.0/12',
            '192.168.0.0/16',
        ]);

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            SetLocaleMiddleware::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'role' => EnsureRole::class,
            'cours.accessible' => EnsureCoursNonVerrouille::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
