<?php

namespace Tests\Feature;

use PDO;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class SchemaUpgradeTest extends TestCase
{
    public function test_existing_users_and_sessions_survive_schema_upgrade(): void
    {
        $database = tempnam(sys_get_temp_dir(), 'pustaka-upgrade-');
        $environment = ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $database, 'DB_URL' => '', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array'];
        $root = dirname(__DIR__, 2);
        try {
            $initial = new Process([PHP_BINARY, 'artisan', 'migrate', '--force', '--path=database/migrations/0001_01_01_000000_create_users_table.php'], $root, $environment);
            $initial->mustRun();
            $pdo = new PDO('sqlite:'.$database);
            $pdo->exec("INSERT INTO users (id,name,email,password) VALUES (9,'Legacy User','legacy@example.test','existing-password-hash')");
            $pdo->exec("INSERT INTO sessions (id,user_id,payload,last_activity) VALUES ('old-session',9,'opaque-session-payload',100)");
            $upgrade = new Process([PHP_BINARY, 'artisan', 'migrate', '--force'], $root, $environment);
            $upgrade->mustRun();
            $user = $pdo->query('SELECT users.*,roles.kode FROM users JOIN roles ON users.role_id=roles.id')->fetch(PDO::FETCH_ASSOC);
            $this->assertSame('legacy-9', $user['nama_pengguna']);
            $this->assertSame('petugas', $user['kode']);
            $this->assertSame('existing-password-hash', $user['password']);
            $this->assertSame('legacy@example.test', $user['email']);
            $this->assertSame('opaque-session-payload', $pdo->query("SELECT payload FROM sessions WHERE id='old-session'")->fetchColumn());
        } finally {
            unset($pdo);
            foreach ([$database, $database.'-wal', $database.'-shm'] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
    }
}
