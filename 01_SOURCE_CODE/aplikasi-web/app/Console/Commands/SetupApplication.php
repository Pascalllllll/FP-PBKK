<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class SetupApplication extends Command
{
    protected $signature = 'app:setup';

    protected $description = 'Menyiapkan key, database, migrasi dan seed lokal secara idempoten';

    public function handle(): int
    {
        if (! is_file(app()->environmentFilePath())) {
            $this->error('Salin .env.example menjadi .env atau jalankan composer setup.');

            return self::FAILURE;
        }
        if (! config('app.key') && $this->call('key:generate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }
        if ($this->call('app:jwt-key') !== self::SUCCESS) {
            return self::FAILURE;
        }
        $connection = config('database.default');
        $path = config('database.connections.'.$connection.'.database');
        if ($connection === 'sqlite' && $path !== ':memory:' && ! is_file($path)) {
            File::ensureDirectoryExists(dirname($path));
            touch($path);
        }
        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }
        if (app()->environment('local') && $this->call('db:seed', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }
        $this->info('Fondasi aplikasi tersedia. Kredensial demo lokal dijelaskan di README.');

        return self::SUCCESS;
    }
}
