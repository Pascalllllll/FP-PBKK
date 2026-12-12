<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class JwtKey extends Command
{
    protected $signature = 'app:jwt-key';

    protected $description = 'Membuat JWT_SECRET pada .env jika belum tersedia';

    public function handle(): int
    {
        $path = app()->environmentFilePath();
        if (! is_file($path)) {
            $this->error('Salin .env.example menjadi .env terlebih dahulu.');

            return self::FAILURE;
        }
        $contents = file_get_contents($path);
        if (preg_match('/^JWT_SECRET=(.+)$/m', $contents, $match) && strlen(trim($match[1], '"\' ')) >= 32) {
            $this->info('JWT_SECRET sudah tersedia.');

            return self::SUCCESS;
        }
        $entry = 'JWT_SECRET='.bin2hex(random_bytes(32));
        $updated = preg_match('/^JWT_SECRET=.*$/m', $contents)
            ? preg_replace('/^JWT_SECRET=.*$/m', $entry, $contents)
            : rtrim($contents).PHP_EOL.$entry.PHP_EOL;
        file_put_contents($path, $updated, LOCK_EX);
        $this->info('JWT_SECRET dibuat. Muat ulang cache konfigurasi jika digunakan.');

        return self::SUCCESS;
    }
}
