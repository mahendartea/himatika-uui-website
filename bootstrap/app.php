<?php

use App\Http\Middleware\DivisionMiddleware;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\KominfoMiddleware;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Trusted proxy dikonfigurasi di AppServiceProvider::boot() supaya
        // tetap benar saat konfigurasi di-cache (config:cache).

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            SecurityHeadersMiddleware::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'password.changed' => EnsurePasswordChanged::class,
            'kominfo' => KominfoMiddleware::class,
            'division' => DivisionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->respond(function (Response$response, \Throwable $exception, Request$request) {
            $status =$response->getStatusCode();

            if (
                in_array($status, [403, 404, 419, 429]) ||
                (! app()->hasDebugModeEnabled() && in_array($status, [500, 503]))
            ) {
                return Inertia::render('Error', [
                    'status' => $status,
                    'meta' => [
                        'title' => 'Error '.$status.' | HIMATIKA UUI',
                        'description' => 'Halaman tidak dapat ditampilkan.',
                        'url' => $request->url(),
                        'noindex' => true,
                    ],
                ])
                    ->toResponse($request)
                    ->setStatusCode($status);
            }

            return $response;
        });
    })->create();