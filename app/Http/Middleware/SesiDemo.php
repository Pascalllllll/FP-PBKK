<?php

namespace App\Http\Middleware;

use App\Support\DataContoh;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SesiDemo
{
    public function handle(Request $request, Closure $next, ?string $peran = null): Response
    {
        $akun = DataContoh::akun($request->session()->get('akun_demo'));

        if (! $akun || ! $akun->aktif) {
            $request->session()->forget('akun_demo');

            return redirect()->guest(route('masuk'));
        }

        abort_if($peran !== null && $akun->peran !== $peran, 403);

        return $next($request);
    }
}
