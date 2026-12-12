<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SesiJwt;
use App\Models\User;
use App\Services\JwtAuth;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JwtAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role = 'admin'): User
    {
        return User::factory()->create(['role_id' => Role::where('kode', $role)->value('id')]);
    }

    public function test_login_checks_password_and_issues_a_revocable_jwt(): void
    {
        $user = $this->account();
        $this->post('/masuk', ['nama_pengguna' => $user->nama_pengguna, 'kata_sandi' => 'wrong'])->assertSessionHasErrors('nama_pengguna');
        $this->assertSame(0, SesiJwt::count());
        $response = $this->post('/masuk', ['nama_pengguna' => $user->nama_pengguna, 'kata_sandi' => 'password']);
        $response->assertRedirect(route('staf.dashboard'))->assertCookie(config('jwt.cookie'));
        $this->assertSame(1, SesiJwt::count());
        $session = SesiJwt::first();
        $this->assertSame($user->id, $session->akun_staf_id);
        $this->assertNotNull($user->fresh()->terakhir_masuk_utc);
    }

    public function test_inactive_account_cannot_login(): void
    {
        $user = $this->account();
        $user->update(['aktif' => false]);
        $this->post('/masuk', ['nama_pengguna' => $user->nama_pengguna, 'kata_sandi' => 'password'])->assertSessionHasErrors('nama_pengguna');
        $this->assertSame(0, SesiJwt::count());
    }

    public function test_petugas_is_forbidden_from_admin_get_and_mutation(): void
    {
        $user = $this->account('petugas');
        $token = app(JwtAuth::class)->login($user->nama_pengguna, 'password');
        $this->withCookie(config('jwt.cookie'), $token)->get('/staf/pengaturan/kebijakan')->assertForbidden();
        $this->post('/staf/pengaturan/kebijakan', ['batas_pinjaman' => 2, 'lama_pinjam' => 5])->assertForbidden();
    }

    public function test_logout_revokes_the_presented_token(): void
    {
        $user = $this->account();
        $token = app(JwtAuth::class)->login($user->nama_pengguna, 'password');
        $this->withCookie(config('jwt.cookie'), $token)->post('/keluar')->assertRedirect(route('masuk'));
        $this->assertNotNull(SesiJwt::first()->dicabut_pada_utc);
        $this->get('/staf')->assertRedirect(route('masuk'));
    }

    public function test_account_status_and_role_are_reloaded_for_every_request(): void
    {
        $user = $this->account();
        $token = app(JwtAuth::class)->login($user->nama_pengguna, 'password');
        $user->update(['role_id' => Role::where('kode', 'petugas')->value('id')]);
        $this->withCookie(config('jwt.cookie'), $token)->get('/staf/pengaturan/audit')->assertForbidden();
        $user->update(['aktif' => false]);
        $this->get('/staf')->assertRedirect(route('masuk'));
    }

    public function test_forged_or_wrong_audience_tokens_are_rejected(): void
    {
        $user = $this->account();
        $token = app(JwtAuth::class)->login($user->nama_pengguna, 'password');
        $claims = (array) JWT::decode($token, new Key(config('jwt.secret'), 'HS256'));
        $claims['aud'] = 'different-application';
        $invalid = JWT::encode($claims, config('jwt.secret'), 'HS256');
        $this->withCookie(config('jwt.cookie'), $invalid)->get('/staf')->assertRedirect(route('masuk'));
        $this->withCookie(config('jwt.cookie'), $token.'modified')->get('/staf')->assertRedirect(route('masuk'));
    }

    public function test_expired_jwt_cannot_be_used(): void
    {
        $user = $this->account();
        $token = app(JwtAuth::class)->login($user->nama_pengguna, 'password');
        $this->travel(121)->minutes();
        $this->withCookie(config('jwt.cookie'), $token)->get('/staf')->assertRedirect(route('masuk'));
    }

    public function test_old_demo_session_does_not_grant_access(): void
    {
        $this->withSession(['akun_demo' => 'admin'])->get('/staf')->assertRedirect(route('masuk'));
        $this->get('/staf/laporan/sirkulasi')->assertRedirect(route('masuk'));
    }

    public function test_failed_logins_are_still_rate_limited_after_validation_rollback(): void
    {
        foreach (range(1, 10) as $attempt) {
            $this->post('/masuk', ['nama_pengguna' => 'does.not.exist', 'kata_sandi' => 'wrong'])->assertSessionHasErrors('nama_pengguna');
        }
        $this->post('/masuk', ['nama_pengguna' => 'does.not.exist', 'kata_sandi' => 'wrong'])->assertStatus(429)->assertHeader('Retry-After');
    }
}
