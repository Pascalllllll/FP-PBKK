<?php

namespace App\Models;

class PermintaanSirkulasi extends ModelPerpustakaan
{
    protected $table = 'permintaan_sirkulasi';

    protected $guarded = [];

    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['hasil' => 'array', 'http_status' => 'integer', 'created_at' => 'immutable_datetime'];
    }
}
