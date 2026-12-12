<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KebijakanSirkulasi extends ModelPerpustakaan
{
    protected $table = 'kebijakan_sirkulasi';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['durasi_hari' => 'integer', 'batas_pinjaman_aktif' => 'integer', 'diubah_pada_utc' => 'immutable_datetime'];
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh_id');
    }
}
