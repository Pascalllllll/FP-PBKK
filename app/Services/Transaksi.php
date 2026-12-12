<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\DB;

class Transaksi
{
    public static function jalankan(Closure $action): mixed
    {
        return DB::transaction(function () use ($action) {
            // PHP 8.3 PDO starts DEFERRED transactions. Acquire SQLite's writer
            // lock before any business reads, while retaining PDO commit/rollback.
            if (DB::getDriverName() === 'sqlite' && version_compare(PHP_VERSION, '8.4.0', '<')) {
                DB::statement('UPDATE roles SET kode = kode WHERE id = 1');
            }

            return $action();
        }, 5);
    }
}
