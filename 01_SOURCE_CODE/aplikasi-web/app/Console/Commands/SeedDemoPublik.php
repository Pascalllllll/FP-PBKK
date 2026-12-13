<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use App\Services\MutasiPerpustakaan;
use App\Support\Normalisasi;
use Database\Seeders\KatalogDemoSeeder;
use DomainException;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SeedDemoPublik extends Command
{
    private const NAMA_PENGGUNA_DEWI = 'dewi.anggraini';

    protected $signature = 'app:seed-demo-publik {--admin=admin : Nama pengguna admin pelaksana}';

    protected $description = 'Mengisi katalog demo dan menyiapkan akun uji Dewi yang nonaktif';

    public function handle(KatalogDemoSeeder $katalog, MutasiPerpustakaan $mutasi, AuditService $audit): int
    {
        $admin = User::with('role')->where('nama_pengguna_normal', Normalisasi::identitas($this->option('admin')))->first();
        if (! $admin?->aktif || ! $admin->isAdmin()) {
            $this->error('Admin pelaksana harus merupakan akun Admin aktif.');

            return self::FAILURE;
        }

        try {
            $mutasi->jalankan($admin, true, function (User $admin) use ($katalog, $mutasi, $audit) {
                $akunUji = User::with('role')->whereIn('nama_pengguna_normal', [self::NAMA_PENGGUNA_DEWI, 'dewi.anggarini'])
                    ->lockForUpdate()->get();
                foreach ($akunUji as $akun) {
                    if ($akun->role->kode !== 'petugas') {
                        throw new DomainException("Akun {$akun->nama_pengguna} sudah dipakai oleh peran selain Petugas.");
                    }
                    if ($akun->aktif) {
                        $mutasi->statusStaf($admin, $akun->nama_pengguna);
                    }
                }

                if (! $akunUji->contains('nama_pengguna_normal', self::NAMA_PENGGUNA_DEWI)) {
                    $dewi = User::create([
                        'nama_pengguna' => self::NAMA_PENGGUNA_DEWI,
                        'name' => 'Dewi Anggraini',
                        'password' => Str::random(48),
                        'role_id' => Role::where('kode', 'petugas')->firstOrFail()->id,
                        'aktif' => false,
                    ]);
                    $audit->catat($admin, 'akun', 'Buat akun uji Dewi nonaktif', $dewi);
                }

                $katalog->run();
            });
        } catch (DomainException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Katalog demo tersedia dan akun uji Dewi nonaktif.');

        return self::SUCCESS;
    }
}
