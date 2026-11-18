<?php

use App\Http\Middleware\AdminAuth;
use App\Http\Middleware\AdminCan;
use App\Http\Middleware\AdminGuest;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Short names for our middleware, used in routes/admin.php
        $middleware->alias([
            'admin.auth' => AdminAuth::class,
            'admin.guest' => AdminGuest::class,
            'admin.can' => AdminCan::class,
        ]);

        // Check "logged in?" and "does the role allow it?" BEFORE Laravel looks up the model of the URL.
        // Otherwise a missing record would answer 404 to a person who has no right to the page at all.
        // (Both go "before SubstituteBindings", in this order: AdminAuth first, then AdminCan.)
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: AdminAuth::class);
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: AdminCan::class);

        // No token on an /api/* route? Do not redirect anywhere, just answer 401.
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('api/*')) {
                return null;
            }

            return route('admin.login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Errors under /api/* are always JSON (401, 404, 422 ...), even without "Accept: application/json".
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
