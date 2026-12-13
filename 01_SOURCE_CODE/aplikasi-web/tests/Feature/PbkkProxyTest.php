<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PbkkProxyTest extends TestCase
{
    use RefreshDatabase;

    private const ORIGIN = 'https://ruang-pustaka.herokuapp.com';

    private const PUBLIC_URL = 'https://arthamna-project.me/pbkk';

    protected function setUp(): void
    {
        parent::setUp();

        config(['pbkk.public_url' => self::PUBLIC_URL, 'pbkk.proxy_secret' => 'proxy-secret-for-tests']);
    }

    public function test_proxy_root_shows_login_and_generates_public_form_catalogue_and_asset_urls(): void
    {
        $this->viaWorker();

        $this->get(self::ORIGIN.'/')->assertOk()->assertViewIs('auth.masuk')
            ->assertSee('action="'.self::PUBLIC_URL.'/masuk"', false)
            ->assertSee(self::PUBLIC_URL.'/katalog')
            ->assertSee(self::PUBLIC_URL.'/build/assets/');
        $this->get(self::ORIGIN.'/katalog?q=contoh')->assertOk()->assertViewIs('katalog.index');
        $this->get(self::ORIGIN.'/staf')->assertRedirect(self::PUBLIC_URL.'/masuk');
    }

    public function test_login_and_logout_through_worker_use_the_public_prefix(): void
    {
        $this->viaWorker();
        $user = User::factory()->create();

        $response = $this->post(self::ORIGIN.'/masuk', [
            'nama_pengguna' => $user->nama_pengguna, 'kata_sandi' => 'password',
        ])->assertRedirect(self::PUBLIC_URL.'/staf');

        $token = $response->getCookie(config('jwt.cookie'));
        $this->assertSame('/pbkk', $token->getPath());
        $this->assertTrue($token->isSecure());
        $this->assertTrue(collect($response->headers->getCookies())->contains(
            fn ($cookie) => $cookie->getName() === config('session.cookie') && $cookie->getPath() === '/pbkk',
        ));

        $logout = $this->withCookie(config('jwt.cookie'), $token->getValue())
            ->post(self::ORIGIN.'/keluar')->assertRedirect(self::PUBLIC_URL);
        $this->assertSame('/pbkk', $logout->getCookie(config('jwt.cookie'), false)->getPath());
        $logout->assertCookieExpired(config('jwt.cookie'));
    }

    public function test_unverified_requests_cannot_override_the_upstream_host_and_prefix(): void
    {
        $headers = ['X-Forwarded-Host' => 'invalid.example', 'X-Forwarded-Prefix' => '/unexpected'];
        $this->get(self::ORIGIN.'/', $headers)->assertOk()->assertViewIs('katalog.index')
            ->assertDontSee('invalid.example')->assertDontSee('/unexpected');

        $this->get(self::ORIGIN.'/', $headers + ['X-PBKK-Proxy-Token' => 'invalid'])->assertForbidden();
    }

    private function viaWorker(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10']);
        $this->withHeaders(['X-PBKK-Proxy-Token' => 'proxy-secret-for-tests', 'X-PBKK-Client-IP' => '203.0.113.31']);
    }
}
