<?php

namespace App\Models;

use App\Support\Normalisasi;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Judul extends ModelPerpustakaan
{
    protected $table = 'judul';

    protected static function booted(): void
    {
        static::saving(function (self $judul) {
            $judul->isbn_normal = Normalisasi::isbn($judul->isbn);
            $judul->teks_pencarian = Str::lower(Str::ascii(implode(' ', [$judul->judul, $judul->penulis, $judul->penerbit, $judul->isbn])));
            $judul->slug ??= Str::slug($judul->judul).'-'.Str::lower(Str::random(8));
        });
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }

    public function eksemplar(): HasMany
    {
        return $this->hasMany(Eksemplar::class);
    }
}
