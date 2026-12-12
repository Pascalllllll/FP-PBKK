<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackup;
use Illuminate\Console\Command;

class RestoreDatabase extends Command
{
    protected $signature = 'app:restore {berkas : Cadangan SQLite} {--database= : Berkas SQLite tujuan yang baru}';

    protected $description = 'Memulihkan cadangan ke database terpisah dan memverifikasi integritas serta jumlah baris';

    public function handle(DatabaseBackup $backup): int
    {
        if (! $target = $this->option('database')) {
            $this->error('Isi --database dengan lokasi database pemulihan yang baru.');

            return self::FAILURE;
        }
        $result = $backup->restore($this->argument('berkas'), $target);
        $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
