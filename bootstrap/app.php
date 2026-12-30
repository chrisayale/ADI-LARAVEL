<?php
// bootstrap/app.php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

// Load helper functions
require_once __DIR__.'/../app/Helpers/status.php';

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Between our own programs: no session, no cookie; the controller checks the secret
        then: fn () => \Illuminate\Support\Facades\Route::post('/internal/whatsapp', \App\Http\Controllers\WhatsAppWebhookController::class),
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Register middleware aliases (these replace $routeMiddleware in Kernel.php)
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'service' => \App\Http\Middleware\ServiceMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);

        // Configure TrustProxies for Render's HTTPS proxy
        $middleware->trustProxies(at: '*');

        // Configure authentication redirects
        $middleware->redirectTo(
            guests: '/login',
            users: '/dashboard'
        );

        // Configure CSRF token validation exceptions for AJAX endpoints
        $middleware->validateCsrfTokens(except: [
            'admin/loans/find-member-qr',
            'collector/payments/find-member-qr',
        ]);

        // Add middleware to groups if needed
        $middleware->group('web', [
            \Illuminate\Cookie\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
            // TenantMiddleware must run before SubstituteBindings so that route
            // model binding ({loan}, {saving}, ...) is scoped to the current SACCO.
            \App\Http\Middleware\TenantMiddleware::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\SetLocale::class,
        ]);

        // Keep that order even after Laravel sorts middleware by priority
        // (it still runs after StartSession and Authenticate).
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: \App\Http\Middleware\TenantMiddleware::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
