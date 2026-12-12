<?php

namespace App\Models;

use App\Support\Normalisasi;
use App\Support\Waktu;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Anggota extends ModelPerpustakaan
{
    protected $table = 'anggota';

    public function setBerlakuSampaiAttribute(mixed $value): void
    {
        $this->attributes['berlaku_sampai'] = CarbonImmutable::parse($value)->toDateString();
    }

    protected function casts(): array
    {
        return [...parent::casts(), 'berlaku_sampai' => 'immutable_date', 'diblokir_pada_utc' => 'immutable_datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $anggota) {
            $anggota->nama_pencarian = Str::lower(Str::ascii($anggota->nama));
        });
        static::creating(function (self $anggota) {
            $anggota->nomor = trim($anggota->nomor);
            $anggota->nomor_normal = Normalisasi::identitas($anggota->nomor);
        });
    }

    public function pinjaman(): HasMany
    {
        return $this->hasMany(Pinjaman::class);
    }

    public function getStatusAttribute(): string
    {
        return match (true) {
            $this->diarsipkan_pada_utc !== null => 'diarsipkan',
            $this->diblokir_pada_utc !== null => 'diblokir',
            $this->berlaku_sampai->toDateString() < Waktu::hariIni()->toDateString() => 'kedaluwarsa',
            default => 'aktif',
        };
    }
}
