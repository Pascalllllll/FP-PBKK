<?php

namespace App\Http\Middleware;

use App\Services\Transaksi;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class ThrottleLogin
{
    public function handle(Request $request, Closure $next)
    {
        // Persist the attempt before password validation, including failed logins.
        $wait = Transaksi::jalankan(function () use ($request) {
            $key = 'pustaka-login:'.hash('sha256', $request->ip());
            if (RateLimiter::tooManyAttempts($key, 10)) {
                return max(1, RateLimiter::availableIn($key));
            }
            RateLimiter::hit($key, 60);

            return 0;
        });
        abort_if($wait > 0, 429, 'Terlalu banyak percobaan masuk.', ['Retry-After' => (string) $wait]);

        return $next($request);
    }
}
