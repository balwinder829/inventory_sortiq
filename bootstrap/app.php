<?php

use Illuminate\Foundation\Application;
use App\Http\Middleware\SuperAdminMiddleware;
use App\Http\Middleware\CheckActiveUser;
use App\Http\Middleware\SafePermissionMiddleware;
use App\Http\Middleware\SafeRoleMiddleware;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\LogRequests;
use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(SecurityHeaders::class);
        $middleware->append(LogRequests::class);
        $middleware->web(replace: [
            ValidateCsrfToken::class => VerifyCsrfToken::class,
        ]);

        $middleware->alias([
            'superadmin' => SuperAdminMiddleware::class,
            'permission' => SafePermissionMiddleware::class,
            'role'       => SafeRoleMiddleware::class,
            'active'     => CheckActiveUser::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
