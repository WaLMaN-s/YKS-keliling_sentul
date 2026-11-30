<?php

use App\Http\Middleware\EnsureAdmin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $handleTokenMismatch = function (Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi halaman diperbarui. Silakan muat ulang.'], 419);
            }

            if ($request->hasSession()) {
                $request->session()->regenerateToken();
            }

            $fallbackUrl = route('home');
            if ($request->routeIs('booking.reschedule') && $request->route('booking_code')) {
                $fallbackUrl = route('booking.track', ['kode' => $request->route('booking_code')]);
            }

            $previous = url()->previous();
            $targetUrl = ($previous && $previous !== $request->fullUrl()) ? $previous : $fallbackUrl;

            return redirect($targetUrl)
                ->withInput($request->except(['_token', 'password']))
                ->with('warning', 'Sesi halaman diperbarui otomatis karena tab lama/berubah sesi. Silakan klik kirim ulang formulir Anda.');
        };

        $exceptions->render(function (TokenMismatchException $e, Request $request) use ($handleTokenMismatch) {
            return $handleTokenMismatch($request);
        });

        $exceptions->render(function (HttpException $e, Request $request) use ($handleTokenMismatch) {
            if ($e->getStatusCode() === 419) {
                return $handleTokenMismatch($request);
            }
        });
    })->create();
