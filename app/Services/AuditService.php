<?php

namespace App\Services;

use App\Models\Audit;
use App\Models\User;
use App\Support\Waktu;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class AuditService
{
    private const ATTRIBUTES = [
        'id', 'name', 'nama', 'nama_pengguna', 'role_id', 'aktif', 'judul', 'penulis', 'kategori_id',
        'isbn', 'edisi', 'penerbit', 'tahun', 'kode', 'lokasi_rak', 'status', 'catatan_kondisi',
        'nomor', 'berlaku_sampai', 'diblokir_pada_utc', 'alasan_blokir',
        'diarsipkan_pada_utc', 'alasan_arsip', 'durasi_hari', 'batas_pinjaman_aktif',
    ];

    public function snapshot(Model $model): array
    {
        return Arr::only($model->getAttributes(), self::ATTRIBUTES);
    }

    public function catat(User $actor, string $type, string $action, Model $object, array $before = [], ?string $reason = null): Audit
    {
        return Audit::create([
            'aktor_id' => $actor->id, 'jenis_aksi' => $type,
            'objek_tipe' => $object->getTable(), 'objek_id' => (string) $object->getKey(),
            'sebelum' => $before, 'sesudah' => $this->snapshot($object),
            'alasan' => $action.($reason ? '. '.$reason : ''),
            'request_id' => request()->attributes->get('request_id', (string) Str::uuid()),
            'terjadi_pada_utc' => Waktu::sekarang(),
        ]);
    }
}
