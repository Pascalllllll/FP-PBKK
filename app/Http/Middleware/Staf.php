<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class Staf
{
    public function handle(Request $request, Closure $next, ?string $peran = null): Response
    {
        Auth::forgetGuards();
        $user = Auth::guard('web')->user();
        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Silakan masuk kembali.'], 401);
            }

            return redirect()->guest(route('masuk'));
        }
        abort_if($peran !== null && $user->peran !== $peran, 403);

        return $next($request);
    }
}
