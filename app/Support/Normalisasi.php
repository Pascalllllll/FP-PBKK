<?php

namespace App\Support;

use Illuminate\Support\Str;

class Normalisasi
{
    public static function identitas(string $value): string
    {
        return Str::lower(trim($value));
    }

    public static function kategori(string $value): string
    {
        return Str::lower(Str::squish($value));
    }

    public static function isbn(?string $value): ?string
    {
        return $value ? Str::upper(preg_replace('/[\s-]+/u', '', $value)) : null;
    }
}
