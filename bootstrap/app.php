<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->redirectUsersTo('/admin/projects');
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        if (isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL'])) {
            $exceptions->reportable(function (\Throwable $e) {
                $frames = array_slice(explode("\n", $e->getTraceAsString()), 0, 8);
                error_log(sprintf(
                    "[EXCEPTION] %s: %s at %s:%d\n%s",
                    get_class($e),
                    $e->getMessage(),
                    $e->getFile(),
                    $e->getLine(),
                    implode("\n", $frames)
                ));

                return false;
            });
        }
    })->create();

// Allow overriding storage path via env (e.g. /tmp on Vercel)
// Do NOT override bootstrapPath — it would break providers.php loading
if ($storagePath = $_ENV['APP_STORAGE'] ?? null) {
    $app->useStoragePath($storagePath);
}

return $app;
