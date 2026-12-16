<?php

use App\Domain\Catalog\Exceptions\CategoryStillHasChildren;
use App\Domain\Catalog\Exceptions\CategoryStillHasProducts;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/login');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(fn (CategoryStillHasProducts $e) => response()->json([
            'message' => $e->getMessage(),
        ], 409));

        $exceptions->render(fn (CategoryStillHasChildren $e) => response()->json([
            'message' => $e->getMessage(),
        ], 409));

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Sesi Anda telah berakhir atau belum login. Silakan login kembali.',
                ], 401);
            }
        });

        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Data yang dikirim tidak valid. Periksa kembali isian Anda.',
                    'errors' => $e->errors(),
                ], $e->status);
            }
        });

        $exceptions->render(function (QueryException $e, Request $request) {
            if ($request->is('api/*') && ($e->errorInfo[1] ?? null) === 1451) {
                return response()->json([
                    'message' => 'Data tidak dapat dihapus karena masih digunakan oleh data lain.',
                ], 409);
            }
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $status = $e->getStatusCode();
            $retryAfter = $e->getHeaders()['Retry-After'] ?? 60;

            $message = match (true) {
                $status === 403 => 'Anda tidak memiliki akses ke data ini.',
                $status === 404 => 'Data tidak ditemukan.',
                $status === 405 => 'Metode permintaan tidak diizinkan.',
                $status === 429 => "Terlalu banyak percobaan. Coba lagi dalam {$retryAfter} detik.",
                $status >= 500 => 'Terjadi kesalahan pada server. Silakan coba lagi.',
                default => $e->getMessage() ?: 'Permintaan tidak dapat diproses.',
            };

            return response()->json(['message' => $message], $status, $e->getHeaders());
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*') && ! $e instanceof HttpResponseException && ! config('app.debug')) {
                return response()->json([
                    'message' => 'Terjadi kesalahan pada server. Silakan coba lagi.',
                ], 500);
            }
        });
    })->create();
