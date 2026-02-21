<?php

use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureLoginIsRecent;
use App\Http\Middleware\EnsureSessionIsFresh;
use App\Http\Middleware\EnsureUserIsApproved;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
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
        $middleware->append(ContentSecurityPolicy::class);
        // Users without access get a message instead of the generic error of Filament.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: EnsureUserIsApproved::class);
        $middleware->alias([
            'approved' => EnsureUserIsApproved::class,
            'login.recent' => EnsureLoginIsRecent::class,
            'session.fresh' => EnsureSessionIsFresh::class,
        ]);
        $middleware->validateCsrfTokens(except: ['webhooks/*']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
