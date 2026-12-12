<?php

namespace App\Models;

use App\Support\Normalisasi;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Kategori extends ModelPerpustakaan
{
    protected $table = 'kategori';

    protected static function booted(): void
    {
        static::saving(function (self $kategori) {
            $kategori->nama = Str::squish($kategori->nama);
            $kategori->nama_normal = Normalisasi::kategori($kategori->nama);
        });
    }

    public function judul(): HasMany
    {
        return $this->hasMany(Judul::class);
    }
}
