<?php

use App\Http\Middleware\EnsureGymAccess;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'gym.access' => EnsureGymAccess::class,
            'role' => EnsureUserHasRole::class,
        ]);

        // Hosting that passes requests on through its own proxy tells the real domain in these headers.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO);

        $middleware->trimStrings(except: ['smtp_password', 'vendor_auth_api_key']);
        $middleware->validateCsrfTokens(except: ['iclock/*']);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['access_token', 'vendor_auth_api_key', 'smtp_password', 'auth_key', 'token', 'app_secret', 'login_password', 'login_password_confirmation', 'owner_password', 'owner_password_confirmation', 'admin_token']);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
