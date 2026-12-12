<?php

use App\Models\User;
use App\Services\DatabaseBackup;
use App\Services\MutasiPerpustakaan;
use App\Services\SirkulasiService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (DB::getDriverName() !== 'sqlite') {
    throw new RuntimeException('Drill ini memerlukan SQLite.');
}
$backup = app(DatabaseBackup::class);
$snapshot = $backup->create(config('backup.directory'));
$suffix = gmdate('Ymd\THis\Z').'-'.bin2hex(random_bytes(4));
$target = storage_path('app/private/restore-drill-'.$suffix.'.sqlite');
$started = microtime(true);
$restored = $backup->restore($snapshot['path'], $target);
$restoreSeconds = microtime(true) - $started;
$sourceDatabase = config('database.connections.sqlite.database');
// Every operation below uses the restored file, never the source connection.
DB::purge('sqlite');
config(['database.connections.sqlite.database' => $target]);
try {
    $actor = User::where('aktif', true)->whereHas('role', fn ($query) => $query->where('kode', 'admin'))->firstOrFail();
    $mutations = app(MutasiPerpustakaan::class);
    $category = $mutations->kategori($actor, ['nama' => 'Drill '.substr($suffix, -8)]);
    $title = $mutations->judul($actor, ['judul' => 'Buku pemulihan', 'penulis' => 'Uji operasional', 'kategori' => $category->nama]);
    $code = 'RESTORE-'.substr($suffix, -8);
    $copy = $mutations->eksemplar($actor, $title->slug, ['kode' => $code, 'lokasi' => 'Rak uji pemulihan']);
    $member = $mutations->anggota($actor, ['nomor' => $code, 'nama' => 'Anggota uji pemulihan', 'berlaku_sampai' => '2099-12-31']);
    $circulation = app(SirkulasiService::class);
    $checkout = $circulation->pinjam($actor, ['anggota' => $member->nomor, 'eksemplar' => $code, 'id_permintaan' => (string) Str::uuid()]);
    $checkin = $circulation->kembali($actor, ['eksemplar' => $code, 'kondisi' => 'normal', 'id_permintaan' => (string) Str::uuid()]);
    $available = $copy->fresh()->status === 'tersedia';
    if (! $checkout['berhasil'] || ! $checkin['berhasil'] || ! $available) {
        throw new RuntimeException('Transaksi pada hasil pemulihan gagal.');
    }
} finally {
    DB::purge('sqlite');
    config(['database.connections.sqlite.database' => $sourceDatabase]);
}
$result = [
    'backup' => $snapshot['path'], 'restore' => $target,
    'restore_seconds' => round($restoreSeconds, 3),
    'total_verification_seconds' => round(microtime(true) - $started, 3),
    'schema_equal' => $snapshot['schema_hash'] === $restored['schema_hash'],
    'row_counts_equal' => $snapshot['tables'] === $restored['tables'],
    'integrity' => $restored['integrity'], 'foreign_key_violations' => $restored['foreign_key_violations'],
    'restored_application_checks' => ['checkout' => $checkout['berhasil'], 'checkin' => $checkin['berhasil'], 'copy_available' => $available],
];
$json = json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).PHP_EOL;
file_put_contents(storage_path('app/private/restore-drill-'.$suffix.'.json'), $json);
echo $json;
