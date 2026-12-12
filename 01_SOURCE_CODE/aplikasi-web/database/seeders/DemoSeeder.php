<?php

namespace Database\Seeders;

use App\Models\Anggota;
use App\Models\Eksemplar;
use App\Models\Judul;
use App\Models\Kategori;
use App\Models\KebijakanSirkulasi;
use App\Models\Pinjaman;
use App\Models\Role;
use App\Models\User;
use App\Support\Waktu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $accounts = [
                ['admin', 'Admin perpustakaan', 'admin', true],
                ['rina.wulandari', 'Rina Wulandari', 'petugas', true],
                ['dewi.anggraini', 'Dewi Anggraini', 'petugas', false],
            ];
            $staff = [];
            foreach ($accounts as [$username, $name, $role, $active]) {
                $staff[$name] = User::firstOrCreate(['nama_pengguna_normal' => $username], [
                    'nama_pengguna' => $username, 'name' => $name, 'password' => 'PustakaDemo2026!',
                    'role_id' => Role::where('kode', $role)->value('id'), 'aktif' => $active,
                ]);
            }
            KebijakanSirkulasi::firstOrCreate(['id' => 1], [
                'durasi_hari' => 7, 'batas_pinjaman_aktif' => 3,
                'diubah_oleh_id' => $staff['Admin perpustakaan']->id, 'diubah_pada_utc' => Waktu::sekarang(),
            ]);
            $dataset = json_decode(file_get_contents(database_path('seeders/data/demo.json')), true, flags: JSON_THROW_ON_ERROR);
            foreach ($dataset['judul'] as $data) {
                $category = Kategori::firstOrCreate(['nama_normal' => mb_strtolower($data['kategori'])], [
                    'nama' => $data['kategori'],
                    'diarsipkan_pada_utc' => $data['kategori'] === 'Referensi' ? Waktu::lokal('2026-11-28')->utc() : null,
                    'alasan_arsip' => $data['kategori'] === 'Referensi' ? 'Kategori contoh sudah diarsipkan.' : null,
                ]);
                $title = Judul::firstOrCreate(['slug' => $data['slug']], [
                    'kategori_id' => $category->id, ...collect($data)->only(['judul', 'penulis', 'isbn', 'edisi', 'penerbit', 'tahun', 'deskripsi'])->all(),
                    'diarsipkan_pada_utc' => Waktu::lokal($data['diarsipkan_pada'] ?? null)?->utc(),
                    'alasan_arsip' => isset($data['diarsipkan_pada']) ? 'Koleksi contoh sudah diarsipkan.' : null,
                ]);
                foreach ($data['eksemplar'] as $copy) {
                    Eksemplar::firstOrCreate(['kode_normal' => mb_strtolower($copy['kode'])], [
                        'judul_id' => $title->id, 'kode' => $copy['kode'], 'lokasi_rak' => $copy['lokasi'],
                        'status' => $copy['status'] ?? 'tersedia', 'catatan_kondisi' => $copy['catatan'] ?? null,
                        'diarsipkan_pada_utc' => ($copy['status'] ?? '') === 'diarsipkan' ? Waktu::lokal($copy['sejak'])->utc() : null,
                        'alasan_arsip' => ($copy['status'] ?? '') === 'diarsipkan' ? $copy['catatan'] : null,
                    ]);
                }
            }
            foreach ($dataset['anggota'] as $data) {
                Anggota::firstOrCreate(['nomor_normal' => mb_strtolower($data['nomor'])], [
                    ...collect($data)->only(['nomor', 'nama', 'email', 'telepon', 'berlaku_sampai', 'alasan_arsip'])->all(),
                    'diblokir_pada_utc' => Waktu::lokal($data['blokir']['pada'] ?? null)?->utc(),
                    'alasan_blokir' => $data['blokir']['alasan'] ?? null,
                    'diarsipkan_pada_utc' => Waktu::lokal($data['diarsipkan_pada'] ?? null)?->utc(),
                    'created_at' => Waktu::lokal($data['terdaftar'])->utc(),
                ]);
            }
            foreach ($dataset['pinjaman'] as $data) {
                $copy = Eksemplar::where('kode', $data['kode'])->firstOrFail();
                $loan = Pinjaman::firstOrCreate([
                    'eksemplar_id' => $copy->id, 'dipinjam_pada_utc' => Waktu::lokal($data['dipinjam'])->utc(),
                ], [
                    'anggota_id' => Anggota::where('nomor', $data['anggota'])->value('id'),
                    'jatuh_tempo' => $data['jatuh_tempo'], 'petugas_pinjam_id' => $staff[$data['dilayani']]->id,
                    'dikembalikan_pada_utc' => Waktu::lokal($data['dikembalikan'] ?? null)?->utc(),
                    'petugas_kembali_id' => isset($data['diterima']) ? $staff[$data['diterima']]->id : null,
                    'kondisi_kembali' => $data['kondisi'] ?? null, 'catatan_kembali' => $data['catatan'] ?? null,
                ]);
                if ($loan->dikembalikan_pada_utc === null) {
                    $copy->update(['status' => 'dipinjam']);
                }
            }
        });
    }
}
