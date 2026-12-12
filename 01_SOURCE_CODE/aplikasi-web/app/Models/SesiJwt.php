<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SesiJwt extends ModelPerpustakaan
{
    protected $table = 'sesi_jwt';

    protected $primaryKey = 'jti';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['diterbitkan_pada_utc' => 'immutable_datetime', 'kedaluwarsa_pada_utc' => 'immutable_datetime', 'dicabut_pada_utc' => 'immutable_datetime'];
    }

    public function staf(): BelongsTo
    {
        return $this->belongsTo(User::class, 'akun_staf_id');
    }
}
