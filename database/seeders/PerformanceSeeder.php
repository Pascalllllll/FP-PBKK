<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Support\Waktu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PerformanceSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('judul')->exists() || DB::table('users')->exists()) {
            throw new \RuntimeException('Dataset kinerja memerlukan database baru.');
        }
        DB::transaction(function () {
            $now = Waktu::sekarang()->format('Y-m-d H:i:s');
            $hash = Hash::make('BenchmarkOnly2026!');
            $admin = User::create(['name' => 'Admin benchmark', 'nama_pengguna' => 'bench.admin', 'password' => $hash, 'role_id' => Role::where('kode', 'admin')->value('id'), 'aktif' => true]);
            foreach (range(1, 10) as $number) {
                User::create(['name' => 'Petugas benchmark '.$number, 'nama_pengguna' => 'bench.'.$number, 'password' => $hash, 'role_id' => Role::where('kode', 'petugas')->value('id'), 'aktif' => true]);
            }
            DB::table('kebijakan_sirkulasi')->insert(['id' => 1, 'durasi_hari' => 7, 'batas_pinjaman_aktif' => 3, 'diubah_oleh_id' => $admin->id, 'diubah_pada_utc' => $now]);
            foreach (range(1, 10) as $id) {
                DB::table('kategori')->insert(['id' => $id, 'nama' => 'Kategori '.$id, 'nama_normal' => 'kategori '.$id, 'created_at' => $now, 'updated_at' => $now]);
            }
            for ($start = 1; $start <= 10000; $start += 500) {
                $titles = [];
                $members = [];
                foreach (range($start, $start + 499) as $id) {
                    $title = 'Buku '.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
                    $number = 'M'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
                    $titles[] = ['id' => $id, 'kategori_id' => ($id % 10) + 1, 'slug' => 'buku-'.$id, 'judul' => $title, 'penulis' => 'Penulis '.$id,
                        'teks_pencarian' => strtolower($title.' Penulis '.$id), 'created_at' => $now, 'updated_at' => $now];
                    $members[] = ['id' => $id, 'nomor' => $number, 'nomor_normal' => strtolower($number), 'nama' => 'Anggota '.$id,
                        'nama_pencarian' => 'anggota '.$id, 'berlaku_sampai' => '2099-12-31', 'created_at' => $now, 'updated_at' => $now];
                }
                DB::table('judul')->insert($titles);
                DB::table('anggota')->insert($members);
            }
            for ($start = 1; $start <= 20000; $start += 500) {
                $copies = [];
                foreach (range($start, $start + 499) as $id) {
                    $code = 'C'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
                    $copies[] = ['id' => $id, 'judul_id' => (int) ceil($id / 2), 'kode' => $code, 'kode_normal' => strtolower($code),
                        'lokasi_rak' => 'Rak '.($id % 20), 'status' => 'tersedia', 'created_at' => $now, 'updated_at' => $now];
                }
                DB::table('eksemplar')->insert($copies);
            }
            $base = Waktu::sekarang()->subDays(120)->startOfDay();
            for ($start = 0; $start < 50000; $start += 500) {
                $loans = [];
                foreach (range($start, $start + 499) as $index) {
                    $copyId = ($index % 20000) + 1;
                    $borrowed = $base->addDays(intdiv($index, 20000) * 10);
                    $loans[] = ['anggota_id' => (int) ceil($copyId / 2), 'eksemplar_id' => $copyId,
                        'petugas_pinjam_id' => $admin->id, 'petugas_kembali_id' => $admin->id,
                        'dipinjam_pada_utc' => $borrowed->format('Y-m-d H:i:s'), 'jatuh_tempo' => $borrowed->setTimezone('Asia/Jakarta')->addDays(7)->toDateString(),
                        'dikembalikan_pada_utc' => $borrowed->addDays(2)->format('Y-m-d H:i:s'), 'kondisi_kembali' => 'normal', 'created_at' => $now, 'updated_at' => $now];
                }
                DB::table('pinjaman')->insert($loans);
            }
            foreach (range(1, 10) as $number) {
                $value = 'BENCH'.$number;
                DB::table('anggota')->insert(['nomor' => $value, 'nomor_normal' => strtolower($value), 'nama' => 'Layanan '.$number,
                    'nama_pencarian' => 'layanan '.$number, 'berlaku_sampai' => '2099-12-31', 'created_at' => $now, 'updated_at' => $now]);
            }
        });
    }
}
