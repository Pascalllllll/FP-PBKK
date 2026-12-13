<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Services\JwtAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class AuthController extends Controller
{
    public function form(Request $request, JwtAuth $auth)
    {
        return $auth->user($request) ? redirect()->route('staf.dashboard') : view('auth.masuk');
    }

    public function login(LoginRequest $request, JwtAuth $auth)
    {
        $token = $auth->login($request->validated('nama_pengguna'), $request->validated('kata_sandi'));
        $request->session()->regenerate();

        return redirect()->intended(route('staf.dashboard'))->withCookie($auth->cookie($token));
    }

    public function logout(Request $request, JwtAuth $auth)
    {
        $auth->logout($request);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $login = $request->attributes->get('pbkk_proxy') ? 'beranda' : 'masuk';

        return redirect()->route($login)->with('keluar', true)
            ->withCookie(Cookie::forget(config('jwt.cookie'), config('session.path')));
    }
}
