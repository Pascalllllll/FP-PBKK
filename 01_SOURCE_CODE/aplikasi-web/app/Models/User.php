<?php

namespace App\Models;

use App\Support\Normalisasi;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'nama_pengguna', 'role_id', 'aktif'];

    protected static function booted(): void
    {
        static::saving(function (self $user) {
            $user->nama_pengguna = trim($user->nama_pengguna);
            $user->nama_pengguna_normal = Normalisasi::identitas($user->nama_pengguna);
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'aktif' => 'boolean',
            'terakhir_masuk_utc' => 'immutable_datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function sesiJwt(): HasMany
    {
        return $this->hasMany(SesiJwt::class, 'akun_staf_id');
    }

    public function getNamaAttribute(): string
    {
        return $this->name;
    }

    public function getPeranAttribute(): string
    {
        return $this->role->nama;
    }

    public function getTerakhirMasukAttribute(): mixed
    {
        return $this->terakhir_masuk_utc?->setTimezone('Asia/Jakarta');
    }

    public function isAdmin(): bool
    {
        return $this->role->kode === 'admin';
    }
}
