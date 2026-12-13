<?php

use App\Http\Middleware\ProxyPbkk;
use App\Http\Middleware\RequestId;
use App\Http\Middleware\Staf;
use App\Support\Waktu;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        if (getenv('DYNO', true) !== false) {
            $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_PROTO);
        }

        $middleware->prepend(RequestId::class);
        $middleware->append(ProxyPbkk::class);
        $middleware->alias(['staf' => Staf::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (Throwable $exception): void {
            Log::error('Kegagalan aplikasi', [
                'request_id' => request()->attributes->get('request_id'),
                'aksi' => request()->route()?->getName(),
                'tipe_galat' => $exception::class,
                'waktu_utc' => Waktu::sekarang()->toIso8601String(),
            ]);
        })->stop();
        $exceptions->dontFlash(['kata_sandi']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
