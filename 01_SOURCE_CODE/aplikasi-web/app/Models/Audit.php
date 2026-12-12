<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Audit extends ModelPerpustakaan
{
    protected $table = 'audit';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['sebelum' => 'array', 'sesudah' => 'array', 'terjadi_pada_utc' => 'immutable_datetime'];
    }

    public function aktor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aktor_id');
    }
}
