<?php

namespace App\Console\Commands;

use App\Models\KebijakanSirkulasi;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use App\Services\Transaksi;
use App\Support\Normalisasi;
use App\Support\Waktu;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'app:admin {nama_pengguna} {--nama=Admin perpustakaan}';

    protected $description = 'Membuat akun admin dan kebijakan awal, password melalui prompt atau ADMIN_PASSWORD';

    public function handle(): int
    {
        $password = getenv('ADMIN_PASSWORD') ?: $this->secret('Kata sandi admin');
        $data = ['username' => $this->argument('nama_pengguna'), 'name' => $this->option('nama'), 'password' => $password];
        $validator = Validator::make($data, [
            'username' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9._]+$/'],
            'name' => ['required', 'string', 'max:120'], 'password' => ['required', 'string', 'min:8'],
        ]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        return Transaksi::jalankan(function () use ($data) {
            if (User::where('nama_pengguna_normal', Normalisasi::identitas($data['username']))->exists()) {
                $this->error('Nama pengguna sudah dipakai.');

                return self::FAILURE;
            }
            $user = User::create([
                'nama_pengguna' => $data['username'], 'name' => $data['name'], 'password' => $data['password'],
                'role_id' => Role::where('kode', 'admin')->firstOrFail()->id, 'aktif' => true,
            ]);
            KebijakanSirkulasi::firstOrCreate(['id' => 1], [
                'durasi_hari' => 7, 'batas_pinjaman_aktif' => 3, 'diubah_oleh_id' => $user->id, 'diubah_pada_utc' => Waktu::sekarang(),
            ]);
            app(AuditService::class)->catat($user, 'akun', 'Buat akun admin melalui bootstrap', $user);
            $this->info('Akun admin dan kebijakan awal tersedia.');

            return self::SUCCESS;
        });
    }
}
