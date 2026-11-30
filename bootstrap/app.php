<?php

use App\Http\Middleware\EnsureNotAdmin;
use App\Http\Middleware\IsAdmin;
use App\Http\Middleware\ShareWishlistState;
use App\Http\Middleware\TrustProxies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('web')->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => IsAdmin::class,
            'not.admin' => EnsureNotAdmin::class,
            'permission' => PermissionMiddleware::class,
            'role' => RoleMiddleware::class,
        ]);
        $middleware->web(append: [
            ShareWishlistState::class,
        ]);
        // SSLCommerz callbacks come from the external gateway (cross-site
        // browser POST/IPN). Each handler re-verifies val_id server-side,
        // so CSRF tokens cannot be present and are exempted here.
        $middleware->validateCsrfTokens(except: [
            'payment/sslcommerz/ipn',
            'payment/sslcommerz/success/*',
            'payment/sslcommerz/fail/*',
            'payment/sslcommerz/cancel/*',
        ]);
        $middleware->trustProxies(at: TrustProxies::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
