<?php

use App\Models\Anggota;
use App\Models\Eksemplar;
use App\Models\Judul;
use App\Models\Kategori;
use App\Models\Role;
use App\Models\User;
use App\Services\MutasiPerpustakaan;
use App\Services\SirkulasiService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if ($argv[1] === 'prepare') {
    $category = Kategori::create(['nama' => 'Konkurensi']);
    $title = Judul::create(['kategori_id' => $category->id, 'judul' => 'Buku Konkurensi', 'penulis' => 'Uji']);
    Anggota::create(['nomor' => 'concurrent', 'nama' => 'Anggota Konkurensi', 'berlaku_sampai' => '2099-12-31']);
    foreach (['C-1', 'C-2', 'C-3', 'C-4'] as $code) {
        Eksemplar::create(['judul_id' => $title->id, 'kode' => $code, 'lokasi_rak' => 'Rak C', 'status' => 'tersedia']);
    }
    if (($argv[2] ?? '') === 'member') {
        $actor = User::where('nama_pengguna', 'admin')->firstOrFail();
        foreach (['C-1', 'C-2'] as $code) {
            app(SirkulasiService::class)->pinjam($actor, [
                'anggota' => 'concurrent', 'eksemplar' => $code, 'id_permintaan' => (string) Str::uuid(),
            ]);
        }
    }
    if (($argv[2] ?? '') === 'admin') {
        User::where('nama_pengguna', 'rina.wulandari')->update(['role_id' => Role::where('kode', 'admin')->value('id')]);
    }
    exit(0);
}

[$script, $mode, $barrier, $username, $code, $requestId] = $argv;
touch($barrier.'-'.($argv[6] ?? $username));
$deadline = microtime(true) + 8;
while (! is_file($barrier)) {
    if (microtime(true) > $deadline) {
        throw new RuntimeException('Barrier pengujian tidak dibuka.');
    }
    usleep(10000);
}
$actor = User::where('nama_pengguna', $username)->firstOrFail();
try {
    $mutations = app(MutasiPerpustakaan::class);
    $result = match ($mode) {
        'block' => (function () use ($mutations, $actor) {
            $mutations->blokir($actor, 'concurrent', 'Uji bersamaan');

            return ['berhasil' => true, 'status' => 200];
        })(),
        'archive' => (function () use ($mutations, $actor, $code) {
            $mutations->arsip($actor, Eksemplar::where('kode', $code)->firstOrFail(), 'Uji bersamaan');

            return ['berhasil' => true, 'status' => 200];
        })(),
        'deactivate' => (function () use ($mutations, $actor, $code) {
            $mutations->statusStaf($actor, $code);

            return ['berhasil' => true, 'status' => 200];
        })(),
        default => app(SirkulasiService::class)->pinjam($actor, [
            'anggota' => 'concurrent', 'eksemplar' => $code, 'id_permintaan' => $requestId,
        ]),
    };
} catch (ValidationException|HttpException $exception) {
    $result = ['berhasil' => false, 'status' => $exception instanceof ValidationException ? 422 : $exception->getStatusCode()];
}
echo json_encode(['berhasil' => $result['berhasil'], 'status' => $result['status']], JSON_THROW_ON_ERROR), PHP_EOL;
