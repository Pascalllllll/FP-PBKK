<?php

namespace App\Services;

use App\Models\SesiJwt;
use App\Models\User;
use App\Support\Normalisasi;
use App\Support\Waktu;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Cookie as ResponseCookie;

class JwtAuth
{
    private function secret(): string
    {
        $secret = (string) config('jwt.secret');
        if (strlen($secret) < 32) {
            throw new RuntimeException('JWT_SECRET minimal 32 byte wajib dikonfigurasi. Jalankan app:jwt-key.');
        }

        return $secret;
    }

    public function login(string $username, string $password): string
    {
        return DB::transaction(function () use ($username, $password) {
            $user = User::where('nama_pengguna_normal', Normalisasi::identitas($username))->lockForUpdate()->first();
            if (! $user || ! $user->aktif || ! Hash::check($password, $user->password)) {
                throw ValidationException::withMessages(['nama_pengguna' => 'Nama pengguna atau kata sandi salah.']);
            }
            $now = Waktu::sekarang();
            $expires = $now->addMinutes(max(1, config('jwt.ttl')));
            $jti = (string) Str::uuid();
            $token = JWT::encode([
                'sub' => (string) $user->id, 'jti' => $jti,
                'iat' => $now->timestamp, 'nbf' => $now->timestamp, 'exp' => $expires->timestamp,
                'iss' => config('jwt.issuer'), 'aud' => config('jwt.audience'),
            ], $this->secret(), 'HS256');
            SesiJwt::create([
                'jti' => $jti, 'akun_staf_id' => $user->id,
                'diterbitkan_pada_utc' => $now, 'kedaluwarsa_pada_utc' => $expires,
            ]);
            $user->forceFill(['terakhir_masuk_utc' => $now])->save();

            return $token;
        }, 3);
    }

    public function user(Request $request): ?User
    {
        $token = $request->cookie(config('jwt.cookie'));
        if (! is_string($token) || $token === '') {
            return null;
        }
        $secret = $this->secret();
        try {
            JWT::$timestamp = Waktu::sekarang()->timestamp;
            $claims = JWT::decode($token, new Key($secret, 'HS256'));
        } catch (\UnexpectedValueException|\DomainException $exception) {
            return null;
        } finally {
            JWT::$timestamp = null;
        }
        if (! is_string($claims->sub ?? null) || ! ctype_digit($claims->sub)
            || ! is_string($claims->jti ?? null) || ! Str::isUuid($claims->jti)
            || ! is_int($claims->iat ?? null) || ! is_int($claims->nbf ?? null) || ! is_int($claims->exp ?? null)
            || $claims->iat > Waktu::sekarang()->timestamp || $claims->nbf > $claims->exp
            || ($claims->iss ?? null) !== config('jwt.issuer') || ($claims->aud ?? null) !== config('jwt.audience')) {
            return null;
        }
        $session = SesiJwt::with('staf.role')->find($claims->jti);
        if (! $session || $session->dicabut_pada_utc !== null || ! $session->staf->aktif
            || (string) $session->akun_staf_id !== $claims->sub
            || $session->kedaluwarsa_pada_utc->timestamp !== $claims->exp
            || $session->diterbitkan_pada_utc->timestamp !== $claims->iat
            || $session->kedaluwarsa_pada_utc->lte(Waktu::sekarang())) {
            return null;
        }
        $request->attributes->set('jwt_jti', $session->jti);

        return $session->staf;
    }

    public function cookie(string $token): ResponseCookie
    {
        return Cookie::make(config('jwt.cookie'), $token, config('jwt.ttl'), '/', null,
            app()->isProduction() || request()->isSecure(), true, false, 'lax');
    }

    public function logout(Request $request): void
    {
        if ($jti = $request->attributes->get('jwt_jti')) {
            SesiJwt::whereKey($jti)->whereNull('dicabut_pada_utc')->update(['dicabut_pada_utc' => Waktu::sekarang()]);
        }
    }
}
