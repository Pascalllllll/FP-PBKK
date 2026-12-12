<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\Eksemplar;
use App\Models\Judul;
use App\Models\Kategori;
use App\Models\KebijakanSirkulasi;
use App\Models\Role;
use App\Models\User;
use App\Support\Normalisasi;
use App\Support\Waktu;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class MutasiPerpustakaan
{
    public function __construct(private AuditService $audit) {}

    public function jalankan(User $actor, bool $admin, Closure $action): mixed
    {
        try {
            return Transaksi::jalankan(function () use ($actor, $admin, $action) {
                $fresh = User::with('role')->lockForUpdate()->findOrFail($actor->id);
                abort_unless($fresh->aktif && (! $admin || $fresh->isAdmin()), 403);
                if ($jti = request()->attributes->get('jwt_jti')) {
                    abort_unless($fresh->sesiJwt()->whereKey($jti)->whereNull('dicabut_pada_utc')->where('kedaluwarsa_pada_utc', '>', Waktu::sekarang())->exists(), 403);
                }

                return $action($fresh);
            });
        } catch (ValidationException $exception) {
            $exception->errorBag(request()->attributes->get('validation_error_bag', 'default'));

            throw $exception;
        }
    }

    private function pastikan(bool $valid, string $field, string $message): void
    {
        if (! $valid) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    public function kategori(User $actor, array $data, ?string $id = null): Kategori
    {
        return $this->jalankan($actor, false, function ($staff) use ($data, $id) {
            $category = $id ? Kategori::findOrFail($id) : new Kategori;
            $this->pastikan($category->diarsipkan_pada_utc === null, 'nama', 'Kategori sudah diarsipkan.');
            $this->pastikan(! Kategori::where('nama_normal', Normalisasi::kategori($data['nama']))->when($id, fn ($q) => $q->whereKeyNot($id))->exists(), 'nama', 'Nama kategori sudah dipakai, termasuk di arsip.');
            $before = $this->audit->snapshot($category);
            $category->fill(['nama' => $data['nama']])->save();
            $this->audit->catat($staff, 'koleksi', 'Simpan kategori', $category, $before);

            return $category;
        });
    }

    public function judul(User $actor, array $data, ?string $slug = null): Judul
    {
        return $this->jalankan($actor, false, function ($staff) use ($data, $slug) {
            $title = $slug ? Judul::where('slug', $slug)->firstOrFail() : new Judul;
            $this->pastikan($title->diarsipkan_pada_utc === null, 'judul', 'Judul sudah diarsipkan.');
            $category = Kategori::where('nama', $data['kategori'])->whereNull('diarsipkan_pada_utc')->first();
            $this->pastikan($category !== null, 'kategori', 'Pilih kategori aktif.');
            $duplicate = Judul::where('isbn_normal', Normalisasi::isbn($data['isbn'] ?? null))
                ->when($title->exists, fn ($q) => $q->whereKeyNot($title->id))->exists();
            $this->pastikan(empty($data['isbn']) || ! $duplicate || ($data['konfirmasi_isbn'] ?? false), 'isbn', 'ISBN sudah dipakai. Konfirmasikan pemisahan rekaman terlebih dahulu.');
            $before = $this->audit->snapshot($title);
            $title->fill([...Arr::only($data, ['judul', 'penulis', 'isbn', 'edisi', 'penerbit', 'tahun', 'deskripsi']), 'kategori_id' => $category->id])->save();
            $this->audit->catat($staff, 'koleksi', 'Simpan judul', $title, $before);

            return $title;
        });
    }

    public function eksemplar(User $actor, string $slug, array $data): Eksemplar
    {
        return $this->jalankan($actor, false, function ($staff) use ($slug, $data) {
            $title = Judul::where('slug', $slug)->firstOrFail();
            $this->pastikan($title->diarsipkan_pada_utc === null, 'kode', 'Judul induk sudah diarsipkan.');
            $this->pastikan(! Eksemplar::where('kode_normal', Normalisasi::identitas($data['kode']))->exists(), 'kode', 'Kode sudah dipakai, termasuk oleh eksemplar arsip.');
            $copy = Eksemplar::create(['judul_id' => $title->id, 'kode' => $data['kode'], 'lokasi_rak' => $data['lokasi'], 'status' => 'tersedia']);
            $this->audit->catat($staff, 'koleksi', 'Tambah eksemplar', $copy);

            return $copy;
        });
    }

    public function kondisi(User $actor, string $code, array $data): Eksemplar
    {
        return $this->jalankan($actor, false, function ($staff) use ($code, $data) {
            $copy = Eksemplar::where('kode_normal', Normalisasi::identitas($code))->lockForUpdate()->firstOrFail();
            $this->pastikan(! $copy->pinjamanAktif()->exists() && ! in_array($copy->status, ['dipinjam', 'diarsipkan']), 'status_baru', 'Eksemplar sedang dipinjam atau sudah diarsipkan.');
            $allowed = $copy->status === 'tersedia' ? ['rusak', 'hilang'] : ['tersedia'];
            $this->pastikan(in_array($data['status_baru'], $allowed), 'status_baru', 'Perubahan kondisi tidak diizinkan.');
            $before = $this->audit->snapshot($copy);
            $copy->fill(['status' => $data['status_baru'], 'catatan_kondisi' => $data['alasan']]);
            if ($data['status_baru'] === 'tersedia') {
                $this->pastikan(trim($data['lokasi'] ?? '') !== '', 'lokasi', 'Lokasi rak wajib diisi.');
                $copy->lokasi_rak = $data['lokasi'];
            }
            $copy->save();
            $this->audit->catat($staff, 'kondisi', 'Ubah kondisi eksemplar', $copy, $before, $data['alasan']);

            return $copy;
        });
    }

    public function anggota(User $actor, array $data, ?string $number = null): Anggota
    {
        return $this->jalankan($actor, false, function ($staff) use ($data, $number) {
            $member = $number ? Anggota::where('nomor_normal', Normalisasi::identitas($number))->lockForUpdate()->firstOrFail() : new Anggota;
            $this->pastikan($member->diarsipkan_pada_utc === null, 'nama', 'Anggota sudah diarsipkan.');
            $before = $this->audit->snapshot($member);
            if (! $member->exists) {
                $this->pastikan(! Anggota::where('nomor_normal', Normalisasi::identitas($data['nomor']))->exists(), 'nomor', 'Nomor anggota sudah dipakai.');
                $member->nomor = $data['nomor'];
            }
            $member->fill(Arr::only($data, ['nama', 'email', 'telepon', 'berlaku_sampai']))->save();
            $this->audit->catat($staff, 'anggota', 'Simpan anggota', $member, $before);

            return $member;
        });
    }

    public function blokir(User $actor, string $number, string $reason): Anggota
    {
        return $this->jalankan($actor, false, function ($staff) use ($number, $reason) {
            $member = Anggota::where('nomor_normal', Normalisasi::identitas($number))->lockForUpdate()->firstOrFail();
            $this->pastikan($member->diarsipkan_pada_utc === null, 'alasan', 'Anggota sudah diarsipkan.');
            $before = $this->audit->snapshot($member);
            $blocked = $member->diblokir_pada_utc !== null;
            $member->update(['diblokir_pada_utc' => $blocked ? null : Waktu::sekarang(), 'alasan_blokir' => $blocked ? null : $reason]);
            $this->audit->catat($staff, 'blokir', $blocked ? 'Buka blokir anggota' : 'Blokir anggota', $member, $before, $reason);

            return $member;
        });
    }

    public function arsip(User $actor, Model $object, string $reason): void
    {
        $this->jalankan($actor, true, function ($staff) use ($object, $reason) {
            $object = $object->newQuery()->whereKey($object->getKey())->lockForUpdate()->firstOrFail();
            $this->pastikan($object->diarsipkan_pada_utc === null, 'alasan', 'Data sudah diarsipkan.');
            if ($object instanceof Kategori) {
                $this->pastikan(! $object->judul()->whereNull('diarsipkan_pada_utc')->exists(), 'alasan', 'Pindahkan seluruh judul aktif ke kategori lain dahulu.');
            }
            if ($object instanceof Judul) {
                $this->pastikan(! $object->eksemplar()->whereNull('diarsipkan_pada_utc')->exists(), 'alasan', 'Arsipkan seluruh eksemplar terlebih dahulu.');
            }
            if ($object instanceof Anggota || $object instanceof Eksemplar) {
                $this->pastikan(! $object->pinjaman()->whereNull('dikembalikan_pada_utc')->exists(), 'alasan', 'Masih ada pinjaman aktif.');
            }
            $before = $this->audit->snapshot($object);
            $object->fill(['diarsipkan_pada_utc' => Waktu::sekarang(), 'alasan_arsip' => $reason]);
            if ($object instanceof Eksemplar) {
                $object->status = 'diarsipkan';
            }
            $object->save();
            $this->audit->catat($staff, 'arsip', 'Arsipkan data', $object, $before, $reason);
        });
    }

    public function kebijakan(User $actor, array $data): void
    {
        $this->jalankan($actor, true, function ($staff) use ($data) {
            $policy = KebijakanSirkulasi::findOrFail(1);
            $before = $this->audit->snapshot($policy);
            $policy->update(['durasi_hari' => $data['lama_pinjam'], 'batas_pinjaman_aktif' => $data['batas_pinjaman'], 'diubah_oleh_id' => $staff->id, 'diubah_pada_utc' => Waktu::sekarang()]);
            $this->audit->catat($staff, 'kebijakan', 'Ubah kebijakan sirkulasi', $policy, $before);
        });
    }

    public function staf(User $actor, array $data): User
    {
        return $this->jalankan($actor, true, function ($admin) use ($data) {
            $this->pastikan(! User::where('nama_pengguna_normal', Normalisasi::identitas($data['nama_pengguna']))->exists(), 'nama_pengguna', 'Nama pengguna sudah dipakai.');
            $staff = User::create(['name' => $data['nama'], 'nama_pengguna' => $data['nama_pengguna'],
                'password' => $data['kata_sandi'], 'role_id' => Role::where('nama', $data['peran'])->firstOrFail()->id, 'aktif' => true]);
            $this->audit->catat($admin, 'akun', 'Buat akun staf', $staff);

            return $staff;
        });
    }

    public function sandi(User $actor, string $username, string $password): void
    {
        $this->jalankan($actor, true, function ($admin) use ($username, $password) {
            $staff = User::where('nama_pengguna_normal', Normalisasi::identitas($username))->lockForUpdate()->firstOrFail();
            $staff->update(['password' => $password]);
            $staff->sesiJwt()->whereNull('dicabut_pada_utc')->update(['dicabut_pada_utc' => Waktu::sekarang()]);
            $this->audit->catat($admin, 'akun', 'Reset kata sandi dan cabut seluruh sesi', $staff);
        });
    }

    public function statusStaf(User $actor, string $username): void
    {
        $this->jalankan($actor, true, function ($admin) use ($username) {
            $staff = User::with('role')->where('nama_pengguna_normal', Normalisasi::identitas($username))->lockForUpdate()->firstOrFail();
            $otherAdmin = User::where('aktif', true)->whereHas('role', fn ($q) => $q->where('kode', 'admin'))->whereKeyNot($staff->id)->exists();
            $this->pastikan(! $staff->aktif || ! $staff->isAdmin() || $otherAdmin, 'nama_pengguna', 'Admin aktif terakhir tidak dapat dinonaktifkan.');
            $before = $this->audit->snapshot($staff);
            $staff->update(['aktif' => ! $staff->aktif]);
            if (! $staff->aktif) {
                $staff->sesiJwt()->whereNull('dicabut_pada_utc')->update(['dicabut_pada_utc' => Waktu::sekarang()]);
            }
            $this->audit->catat($admin, 'akun', 'Ubah status akun staf', $staff, $before);
        });
    }
}
