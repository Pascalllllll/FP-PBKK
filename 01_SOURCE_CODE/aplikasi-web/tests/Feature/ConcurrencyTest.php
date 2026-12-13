<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PDO;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ConcurrencyTest extends TestCase
{
    public function test_two_staff_cannot_borrow_the_same_copy(): void
    {
        $this->race('copy', 'C-1', 'C-1', 1);
    }

    public function test_two_copies_cannot_exceed_the_last_member_slot(): void
    {
        $this->race('member', 'C-3', 'C-4', 3);
    }

    public function test_simultaneous_identical_retries_replay_one_committed_loan(): void
    {
        $this->race('retry', 'C-1', 'C-1', 1);
    }

    public function test_checkout_and_archival_are_serialized(): void
    {
        $this->race('archive', 'C-1', 'C-1', null);
    }

    public function test_checkout_and_member_block_are_serialized(): void
    {
        $this->race('block', 'C-1', 'C-1', null);
    }

    public function test_two_admins_cannot_deactivate_each_other(): void
    {
        $this->race('admin', 'rina.wulandari', 'admin', 0);
    }

    private function race(string $scenario, string $firstCode, string $secondCode, ?int $expected): void
    {
        $directory = sys_get_temp_dir().'/pustaka-concurrency-'.bin2hex(random_bytes(8));
        mkdir($directory);
        $environment = ['APP_ENV' => 'testing', 'DB_URL' => '', 'DATABASE_URL' => '',
            'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'BCRYPT_ROUNDS' => '4'];
        $root = dirname(__DIR__, 2);
        $workers = [];
        $postgres = config('database.default') === 'pgsql' ? DB::connection() : null;
        $schema = null;
        try {
            if ($postgres) {
                $name = 'pustaka_concurrency_'.bin2hex(random_bytes(8));
                $postgres->statement("CREATE SCHEMA $name");
                $schema = $name;
                $environment += [
                    'DB_CONNECTION' => 'pgsql', 'DB_SEARCH_PATH' => $schema,
                    'DB_DATABASE' => $postgres->getDatabaseName(), 'DB_HOST' => $postgres->getConfig('host'),
                    'DB_PORT' => (string) $postgres->getConfig('port'), 'DB_USERNAME' => $postgres->getConfig('username'),
                    'DB_PASSWORD' => $postgres->getConfig('password'), 'DB_SSLMODE' => $postgres->getConfig('sslmode'),
                ];
            } else {
                $database = $directory.'/database.sqlite';
                touch($database);
                $environment += ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $database];
            }

            foreach ([['artisan', 'migrate', '--force'], ['artisan', 'db:seed', '--class=DemoSeeder', '--force'], ['tests/Fixtures/checkout-worker.php', 'prepare', $scenario]] as $arguments) {
                (new Process([PHP_BINARY, ...$arguments], $root, $environment))->mustRun();
            }
            $retryId = (string) Str::uuid();
            foreach (['admin', $scenario === 'retry' ? 'admin' : 'rina.wulandari'] as $index => $username) {
                $code = $index === 0 ? $firstCode : $secondCode;
                $mode = $scenario === 'admin' ? 'deactivate' : ($index === 1 && in_array($scenario, ['archive', 'block']) ? $scenario : 'checkout');
                if ($mode === 'archive') {
                    $username = 'admin';
                }
                $workers[] = $worker = new Process([PHP_BINARY, 'tests/Fixtures/checkout-worker.php', $mode, $directory.'/go', $username, $code, $scenario === 'retry' ? $retryId : (string) Str::uuid(), (string) $index], $root, $environment);
                $worker->setTimeout(15)->start();
            }
            $deadline = microtime(true) + 8;
            while (! is_file($directory.'/go-0') || ! is_file($directory.'/go-1')) {
                foreach ($workers as $worker) {
                    if (! $worker->isRunning()) {
                        $this->fail('Worker berhenti sebelum barrier: '.$worker->getErrorOutput().$worker->getOutput());
                    }
                }
                if (microtime(true) > $deadline) {
                    $this->fail('Dua worker belum siap melakukan transaksi.');
                }
                usleep(10000);
            }
            touch($directory.'/go');
            $results = [];
            foreach ($workers as $worker) {
                $worker->wait();
                $this->assertTrue($worker->isSuccessful(), $worker->getErrorOutput());
                $this->assertJson(trim($worker->getOutput()), $worker->getOutput());
                $results[] = json_decode(trim($worker->getOutput()), true, flags: JSON_THROW_ON_ERROR);
            }
            $successes = count(array_filter($results, fn ($result) => $result['berhasil']));
            $this->assertSame($scenario === 'retry' ? 2 : ($scenario === 'block' ? ($results[0]['berhasil'] ? 2 : 1) : 1), $successes);
            $pdo = $postgres ? $postgres->getPdo() : new PDO('sqlite:'.$database);
            if ($schema) {
                $pdo->exec("SET search_path TO $schema");
            }
            $count = $pdo->query("SELECT COUNT(*) FROM pinjaman JOIN anggota ON anggota.id=pinjaman.anggota_id WHERE anggota.nomor='concurrent' AND dikembalikan_pada_utc IS NULL")->fetchColumn();
            $this->assertSame($expected ?? ($results[0]['berhasil'] ? 1 : 0), (int) $count);
            if ($scenario === 'retry') {
                $this->assertSame(1, (int) $pdo->query('SELECT COUNT(*) FROM permintaan_sirkulasi')->fetchColumn());
            }
            if ($scenario === 'admin') {
                $this->assertSame(1, (int) $pdo->query("SELECT COUNT(*) FROM users JOIN roles ON roles.id=users.role_id WHERE roles.kode='admin' AND users.aktif")->fetchColumn());
            }
            if ($scenario === 'block') {
                $this->assertNotNull($pdo->query("SELECT diblokir_pada_utc FROM anggota WHERE nomor='concurrent'")->fetchColumn());
            }
            if ($scenario === 'archive') {
                $status = $pdo->query("SELECT status FROM eksemplar WHERE kode='C-1'")->fetchColumn();
                $this->assertSame($results[0]['berhasil'] ? 'dipinjam' : 'diarsipkan', $status);
            }
            $duplicates = $pdo->query('SELECT COUNT(*) FROM (SELECT eksemplar_id FROM pinjaman WHERE dikembalikan_pada_utc IS NULL GROUP BY eksemplar_id HAVING COUNT(*)>1) AS peminjaman_ganda')->fetchColumn();
            $this->assertSame(0, (int) $duplicates);
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop();
                }
            }
            unset($pdo);
            if ($schema) {
                $postgres->statement("DROP SCHEMA $schema CASCADE");
                $postgres->disconnect();
            }
            foreach (glob($directory.'/*') as $file) {
                unlink($file);
            }
            rmdir($directory);
        }
    }
}
