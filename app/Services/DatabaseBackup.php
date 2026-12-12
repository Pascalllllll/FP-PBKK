<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use RuntimeException;

class DatabaseBackup
{
    public function inspect(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException('Berkas database tidak ditemukan.');
        }
        $pdo = new PDO('sqlite:'.$path, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('PRAGMA query_only = ON');
        if ($pdo->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
            throw new RuntimeException('Pemeriksaan integritas SQLite gagal.');
        }
        if ($pdo->query('PRAGMA foreign_key_check')->fetchAll() !== []) {
            throw new RuntimeException('Database memiliki referensi foreign key yang tidak valid.');
        }
        $schema = $pdo->query("SELECT type,name,sql FROM sqlite_master WHERE name NOT LIKE 'sqlite_%' ORDER BY type,name")->fetchAll(PDO::FETCH_ASSOC);
        $counts = [];
        foreach ($schema as $table) {
            if ($table['type'] !== 'table') {
                continue;
            }
            $name = str_replace('"', '""', $table['name']);
            $counts[$table['name']] = (int) $pdo->query('SELECT count(*) FROM "'.$name.'"')->fetchColumn();
        }

        return ['integrity' => 'ok', 'foreign_key_violations' => 0, 'schema_hash' => hash('sha256', json_encode($schema, JSON_THROW_ON_ERROR)), 'tables' => $counts];
    }

    public function create(string $directory): array
    {
        if (DB::getDriverName() !== 'sqlite' || DB::transactionLevel() !== 0) {
            throw new RuntimeException('Backup ini memerlukan SQLite di luar transaksi aplikasi.');
        }
        File::ensureDirectoryExists($directory, 0750);
        $name = 'pustaka-'.gmdate('Ymd\THis\Z').'-'.bin2hex(random_bytes(4)).'.sqlite';
        $path = rtrim($directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$name;
        // VACUUM INTO produces one consistent snapshot, including committed WAL data.
        DB::statement('VACUUM INTO '.DB::getPdo()->quote($path));
        chmod($path, 0600);
        $metadata = $this->inspect($path);

        return ['path' => $path, 'sha256' => hash_file('sha256', $path), ...$metadata];
    }

    public function restore(string $source, string $target): array
    {
        $expected = $this->inspect($source);
        if (file_exists($target)) {
            throw new RuntimeException('Tujuan pemulihan sudah ada. Pilih berkas baru untuk verifikasi pemulihan.');
        }
        File::ensureDirectoryExists(dirname($target), 0750);
        $temporary = tempnam(dirname($target), '.pustaka-restore-');
        try {
            if (! copy($source, $temporary)) {
                throw new RuntimeException('Penyalinan cadangan gagal.');
            }
            chmod($temporary, 0600);
            $actual = $this->inspect($temporary);
            if ($expected !== $actual || hash_file('sha256', $source) !== hash_file('sha256', $temporary)) {
                throw new RuntimeException('Hasil pemulihan berbeda dari cadangan.');
            }
            if (! link($temporary, $target)) {
                throw new RuntimeException('Berkas tujuan pemulihan tidak dapat dibuat.');
            }

            return ['path' => $target, ...$actual];
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }
}
