<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\DB;

class Transaksi
{
    public static function jalankan(Closure $action): mixed
    {
        return DB::transaction(function () use ($action) {
            $driver = DB::getDriverName();
            // PHP 8.3 PDO starts DEFERRED transactions. Acquire SQLite's writer
            // lock before any business reads, while retaining PDO commit/rollback.
            if ($driver === 'sqlite' && version_compare(PHP_VERSION, '8.4.0', '<')) {
                DB::statement('UPDATE roles SET kode = kode WHERE id = 1');
            }

            // Serialize PostgreSQL writes that share lending, retry and account rules.
            if ($driver === 'pgsql') {
                DB::statement("SELECT pg_advisory_xact_lock(hashtext('ruang-pustaka:mutasi'))");
            }

            return $action();
        }, 5);
    }
}
