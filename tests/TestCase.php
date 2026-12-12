<?php

namespace Tests;

use App\Models\User;
use App\Services\JwtAuth;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function loginSebagai(string $username = 'admin', string $password = 'PustakaDemo2026!'): User
    {
        $token = app(JwtAuth::class)->login($username, $password);
        $this->withCookie(config('jwt.cookie'), $token);
        $this->withCredentials();

        return User::where('nama_pengguna', $username)->firstOrFail();
    }
}
