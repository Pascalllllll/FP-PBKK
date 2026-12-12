<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pinjaman extends ModelPerpustakaan
{
    protected $table = 'pinjaman';

    public function setJatuhTempoAttribute(mixed $value): void
    {
        $this->attributes['jatuh_tempo'] = CarbonImmutable::parse($value)->toDateString();
    }

    protected function casts(): array
    {
        return ['dipinjam_pada_utc' => 'immutable_datetime', 'dikembalikan_pada_utc' => 'immutable_datetime', 'jatuh_tempo' => 'immutable_date'];
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class);
    }

    public function eksemplar(): BelongsTo
    {
        return $this->belongsTo(Eksemplar::class);
    }

    public function petugasPinjam(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_pinjam_id');
    }

    public function petugasKembali(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_kembali_id');
    }
}
