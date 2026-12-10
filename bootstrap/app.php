<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->redirectUsersTo('/');
        $middleware->alias(['admin' => EnsureAdmin::class, 'active' => EnsureActiveUser::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Pesan bawaan framework (bahasa Inggris) diganti teks Indonesia untuk respons JSON.
        $exceptions->render(fn (AuthenticationException $e, Request $request) => $request->expectsJson()
            ? response()->json(['message' => 'Silakan login terlebih dahulu.'], 401) : null);
        $exceptions->render(function (HttpException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }
            $defaults = [
                403 => ['This action is unauthorized.', 'Anda tidak punya akses.'],
                404 => [null, 'Data tidak ditemukan.'],
                419 => ['CSRF token mismatch.', 'Sesi habis, muat ulang halaman.'],
                429 => ['Too Many Attempts.', 'Terlalu banyak percobaan, coba lagi nanti.'],
            ];
            [$english, $indonesian] = $defaults[$e->getStatusCode()] ?? [false, null];
            if ($indonesian && ($english === null || $e->getMessage() === $english || $e->getMessage() === '')) {
                return response()->json(['message' => $indonesian], $e->getStatusCode(), $e->getHeaders());
            }

            return null;
        });
    })->create();
