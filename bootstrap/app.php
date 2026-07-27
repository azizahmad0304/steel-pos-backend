<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

use Illuminate\Http\JsonResponse;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->prepend(\App\Http\Middleware\CorsMiddleware::class);
        $middleware->prepend(\App\Http\Middleware\EnsureBearerToken::class);
        $middleware->statefulApi();
        $middleware->validateCsrfTokens(except: [
            'api/*',
        ]);
        $middleware->redirectGuestsTo(function () {
            return new JsonResponse(['success' => false, 'message' => 'Unauthenticated.'], 401);
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();