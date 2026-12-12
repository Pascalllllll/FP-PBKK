<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

abstract class ModelPerpustakaan extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['diarsipkan_pada_utc' => 'immutable_datetime'];
    }
}
