<?php

namespace Tests\Feature;

use Illuminate\Support\Str;
use PDO;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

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

    private function race(string $scenario, string $firstCode, string $secondCode, int $expected): void
    {
        $directory = sys_get_temp_dir().'/pustaka-concurrency-'.bin2hex(random_bytes(8));
        mkdir($directory);
        $database = $directory.'/database.sqlite';
        touch($database);
        $environment = ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $database,
            'DB_URL' => '', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'BCRYPT_ROUNDS' => '4'];
        $root = dirname(__DIR__, 2);
        $workers = [];
        try {
            foreach ([['artisan', 'migrate', '--force'], ['artisan', 'db:seed', '--class=DemoSeeder', '--force'], ['tests/Fixtures/checkout-worker.php', 'prepare', $scenario]] as $arguments) {
                (new Process([PHP_BINARY, ...$arguments], $root, $environment))->mustRun();
            }
            foreach (['admin' => $firstCode, 'rina.wulandari' => $secondCode] as $username => $code) {
                $workers[] = $worker = new Process([PHP_BINARY, 'tests/Fixtures/checkout-worker.php', 'checkout', $directory.'/go', $username, $code, (string) Str::uuid()], $root, $environment);
                $worker->setTimeout(15)->start();
            }
            $deadline = microtime(true) + 8;
            while (! is_file($directory.'/go-admin') || ! is_file($directory.'/go-rina.wulandari')) {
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
            $this->assertSame(1, count(array_filter($results, fn ($result) => $result['berhasil'])));
            $pdo = new PDO('sqlite:'.$database);
            $count = $pdo->query("SELECT COUNT(*) FROM pinjaman JOIN anggota ON anggota.id=pinjaman.anggota_id WHERE anggota.nomor='concurrent' AND dikembalikan_pada_utc IS NULL")->fetchColumn();
            $this->assertSame($expected, (int) $count);
            $duplicates = $pdo->query('SELECT COUNT(*) FROM (SELECT eksemplar_id FROM pinjaman WHERE dikembalikan_pada_utc IS NULL GROUP BY eksemplar_id HAVING COUNT(*)>1)')->fetchColumn();
            $this->assertSame(0, (int) $duplicates);
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop();
                }
            }
            unset($pdo);
            foreach (glob($directory.'/*') as $file) {
                unlink($file);
            }
            rmdir($directory);
        }
    }
}
