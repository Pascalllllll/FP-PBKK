<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class BackupDatabase extends Command
{
    protected $signature = 'app:backup {--directory= : Direktori cadangan lokal} {--disk= : Disk Laravel untuk salinan off-server}';

    protected $description = 'Membuat dan memverifikasi snapshot SQLite yang konsisten';

    public function handle(DatabaseBackup $backup): int
    {
        $result = $backup->create($this->option('directory') ?: config('backup.directory'));
        $disk = $this->option('disk') ?: config('backup.disk');
        if ($disk) {
            $stream = fopen($result['path'], 'rb');
            try {
                $key = 'ruang-pustaka/backups/'.basename($result['path']);
                if (! Storage::disk($disk)->put($key, $stream, ['visibility' => 'private'])) {
                    throw new RuntimeException('Salinan off-server gagal. Cadangan lokal tetap tersedia.');
                }
                $result['remote'] = $disk.':'.$key;
            } finally {
                fclose($stream);
            }
        }
        $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
