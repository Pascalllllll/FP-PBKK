<?php

namespace App\Support;

use Carbon\CarbonImmutable;

class Waktu
{
    public static function sekarang(): CarbonImmutable
    {
        return CarbonImmutable::now('UTC');
    }

    public static function hariIni(): CarbonImmutable
    {
        return self::sekarang()->setTimezone('Asia/Jakarta')->startOfDay();
    }

    public static function lokal(?string $value): ?CarbonImmutable
    {
        return $value ? CarbonImmutable::parse($value, 'Asia/Jakarta')->locale('id') : null;
    }
}
