<?php

namespace Tests\Feature;

use App\Services\DatabaseBackup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use PDO;
use RuntimeException;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bootstrap_creates_the_initial_policy_without_demo_data(): void
    {
        $this->artisan('app:admin', ['nama_pengguna' => 'admin.uji', '--nama' => 'Admin Uji'])
            ->expectsQuestion('Kata sandi admin', 'Pustaka-Uji-12345')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['nama_pengguna' => 'admin.uji']);
        $this->assertDatabaseHas('kebijakan_sirkulasi', ['id' => 1, 'durasi_hari' => 7, 'batas_pinjaman_aktif' => 3]);
        $this->assertDatabaseCount('judul', 0);
        $this->assertDatabaseCount('audit', 1);
    }

    public function test_restore_checks_schema_and_row_counts_without_overwriting_source(): void
    {
        $directory = sys_get_temp_dir().'/pustaka-restore-'.bin2hex(random_bytes(8));
        mkdir($directory);
        $source = $directory.'/snapshot.sqlite';
        $target = $directory.'/restored.sqlite';
        $pdo = new PDO('sqlite:'.$source);
        $pdo->exec('PRAGMA foreign_keys=ON');
        $pdo->exec('CREATE TABLE kategori (id INTEGER PRIMARY KEY, nama TEXT NOT NULL)');
        $pdo->exec('CREATE TABLE judul (id INTEGER PRIMARY KEY, kategori_id INTEGER REFERENCES kategori(id))');
        $pdo->exec("INSERT INTO kategori VALUES (1,'Sejarah')");
        $pdo->exec('INSERT INTO judul VALUES (1,1)');
        try {
            $expected = app(DatabaseBackup::class)->inspect($source);
            $result = app(DatabaseBackup::class)->restore($source, $target);
            $this->assertSame($expected['schema_hash'], $result['schema_hash']);
            $this->assertSame(['judul' => 1, 'kategori' => 1], $result['tables']);
            $this->assertSame(hash_file('sha256', $source), hash_file('sha256', $target));
            $pdo->exec("INSERT INTO kategori VALUES (2,'Sastra')");
            $this->assertSame(1, app(DatabaseBackup::class)->inspect($target)['tables']['kategori']);
            $this->expectException(RuntimeException::class);
            app(DatabaseBackup::class)->restore($source, $target);
        } finally {
            unset($pdo);
            foreach (glob($directory.'/*') as $file) {
                unlink($file);
            }
            rmdir($directory);
        }
    }

    public function test_http_requests_receive_unique_trace_ids(): void
    {
        $first = $this->get('/')->assertOk()->assertHeader('X-Request-ID')->headers->get('X-Request-ID');
        $second = $this->get('/')->assertOk()->assertHeader('X-Request-ID')->headers->get('X-Request-ID');
        $this->assertNotSame($first, $second);
        $this->assertTrue(Str::isUuid($first));
    }

    public function test_error_logging_and_error_page_share_a_safe_trace_id(): void
    {
        config(['app.debug' => false]);
        Log::spy();
        Route::get('/trace-test', function () {
            throw new RuntimeException('secret@example.test raw-password');
        })->name('trace.test');
        $response = $this->get('/trace-test')->assertStatus(500)->assertSee('Nomor penelusuran');
        $id = $response->headers->get('X-Request-ID');
        $response->assertSee($id);
        Log::shouldHaveReceived('error')->withArgs(function ($message, $context) use ($id) {
            $encoded = json_encode($context);

            return $context['request_id'] === $id && $context['aksi'] === 'trace.test'
                && ! str_contains($encoded, 'secret@example.test') && ! str_contains($encoded, 'raw-password');
        })->once();
    }

    public function test_real_web_requests_require_csrf_tokens(): void
    {
        $this->app['env'] = 'local';
        $this->post('/masuk', ['nama_pengguna' => 'admin', 'kata_sandi' => 'arbitrary'])->assertStatus(419);
    }
}
