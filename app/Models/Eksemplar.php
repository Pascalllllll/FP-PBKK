<?php

namespace App\Models;

use App\Support\Normalisasi;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Eksemplar extends ModelPerpustakaan
{
    protected $table = 'eksemplar';

    protected static function booted(): void
    {
        static::creating(function (self $eksemplar) {
            $eksemplar->kode = trim($eksemplar->kode);
            $eksemplar->kode_normal = Normalisasi::identitas($eksemplar->kode);
        });
    }

    public function judul(): BelongsTo
    {
        return $this->belongsTo(Judul::class);
    }

    public function pinjaman(): HasMany
    {
        return $this->hasMany(Pinjaman::class);
    }

    public function pinjamanAktif(): HasOne
    {
        return $this->hasOne(Pinjaman::class)->whereNull('dikembalikan_pada_utc');
    }
}
