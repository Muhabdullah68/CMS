<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // A Cloudflare tunnel (cloudflared) connects to this server from localhost and forwards
        // X-Forwarded-Proto/-Host. Trusting that hop makes url()/asset() emit https behind the
        // tunnel; it is a no-op for unproxied local/adb-reverse traffic.
        $middleware->trustProxies(at: '127.0.0.1');
        $middleware->append(\App\Http\Middleware\SecureHeaders::class);
        $middleware->append(\App\Http\Middleware\SqlInjectionMitigation::class);
        $middleware->validateCsrfTokens(except: [
            'admin/logout',
            'admin/login',
            'login',
            'logout',
            'api/*', // Exclude all API routes from CSRF protection
        ]);
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'permission' => \App\Http\Middleware\PermissionMiddleware::class,
            'admin.access' => \App\Http\Middleware\AdminAccessMiddleware::class,
            'password.renewal' => \App\Http\Middleware\CheckPasswordRenewal::class,
            'manual.auth' => \App\Http\Middleware\ManualTokenAuth::class, // Custom auth bypass
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
