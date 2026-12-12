<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\Eksemplar;
use App\Models\KebijakanSirkulasi;
use App\Models\PermintaanSirkulasi;
use App\Models\Pinjaman;
use App\Models\User;
use App\Support\Normalisasi;
use App\Support\Waktu;
use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SirkulasiService
{
    public function __construct(private MutasiPerpustakaan $mutasi, private AuditService $audit) {}

    private function proses(User $actor, string $type, string $id, array $payload, Closure $action): array
    {
        $hash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));

        return $this->mutasi->jalankan($actor, false, function ($staff) use ($type, $id, $hash, $action) {
            $previous = PermintaanSirkulasi::find($id);
            if ($previous) {
                abort_unless($previous->aktor_id === $staff->id && $previous->jenis_aksi === $type && hash_equals($previous->payload_hash, $hash), 409, 'Identitas permintaan sudah dipakai untuk data berbeda. Muat ulang formulir.');

                return $previous->hasil;
            }
            $result = $action($staff);
            PermintaanSirkulasi::create([
                'id' => $id, 'aktor_id' => $staff->id, 'jenis_aksi' => $type, 'payload_hash' => $hash,
                'pinjaman_id' => $result['pinjaman_id'] ?? null, 'http_status' => $result['status'],
                'hasil' => $result, 'created_at' => Waktu::sekarang(),
            ]);

            return $result;
        });
    }

    private function gagal(string $message): array
    {
        return ['berhasil' => false, 'status' => 409, 'pesan' => [
            'judul' => $message, 'rinci' => 'Periksa status terbaru di bawah, lalu gunakan formulir baru untuk mencoba kembali.',
        ]];
    }

    public function pinjam(User $actor, array $data): array
    {
        Validator::make($data, [
            'anggota' => ['required', 'string', 'max:20'], 'eksemplar' => ['required', 'string', 'max:30'], 'id_permintaan' => ['required', 'uuid'],
        ])->validate();
        $payload = ['anggota' => Normalisasi::identitas($data['anggota']), 'eksemplar' => Normalisasi::identitas($data['eksemplar'])];

        return $this->proses($actor, 'pinjam', $data['id_permintaan'], $payload, function ($staff) use ($payload) {
            $member = Anggota::where('nomor_normal', $payload['anggota'])->lockForUpdate()->first();
            if (! $member) {
                return $this->gagal('Nomor anggota tidak ditemukan.');
            }
            if ($member->status !== 'aktif') {
                return $this->gagal('Anggota '.$member->status.'. Periksa keanggotaannya terlebih dahulu.');
            }
            $policy = KebijakanSirkulasi::findOrFail(1);
            $active = $member->pinjaman()->whereNull('dikembalikan_pada_utc');
            if ((clone $active)->where('jatuh_tempo', '<', Waktu::hariIni()->toDateString())->exists()) {
                return $this->gagal('Anggota masih memiliki pinjaman terlambat. Catat pengembaliannya terlebih dahulu.');
            }
            if ($active->count() >= $policy->batas_pinjaman_aktif) {
                return $this->gagal('Batas pinjaman aktif anggota sudah tercapai.');
            }
            $copy = Eksemplar::with('judul.kategori')->where('kode_normal', $payload['eksemplar'])->lockForUpdate()->first();
            if (! $copy) {
                return $this->gagal('Kode eksemplar tidak ditemukan.');
            }
            if ($copy->status !== 'tersedia' || $copy->pinjamanAktif()->exists()) {
                return $this->gagal("Eksemplar {$copy->kode} berstatus {$copy->status}. Pilih eksemplar lain.");
            }
            if ($copy->judul->diarsipkan_pada_utc || $copy->judul->kategori->diarsipkan_pada_utc) {
                return $this->gagal('Judul atau kategori sudah diarsipkan.');
            }
            $due = Waktu::hariIni()->addDays($policy->durasi_hari);
            $loan = Pinjaman::create([
                'anggota_id' => $member->id, 'eksemplar_id' => $copy->id, 'petugas_pinjam_id' => $staff->id,
                'dipinjam_pada_utc' => Waktu::sekarang(), 'jatuh_tempo' => $due->toDateString(),
            ]);
            $copy->update(['status' => 'dipinjam']);

            return ['berhasil' => true, 'status' => 200, 'pinjaman_id' => $loan->id, 'pesan' => [
                'judul' => "{$copy->judul->judul} ({$copy->kode}) dipinjam {$member->nama}.",
                'rinci' => 'Jatuh tempo '.$due->locale('id')->translatedFormat('l, j F Y').'. Pindai buku berikutnya untuk anggota yang sama.',
            ]];
        });
    }

    public function kembali(User $actor, array $data): array
    {
        Validator::make($data, [
            'eksemplar' => ['required', 'string', 'max:30'], 'id_permintaan' => ['required', 'uuid'],
            'kondisi' => ['required', Rule::in(['normal', 'rusak'])], 'catatan' => ['nullable', 'required_if:kondisi,rusak', 'string', 'max:500'],
        ])->validate();
        $payload = ['eksemplar' => Normalisasi::identitas($data['eksemplar']), 'kondisi' => $data['kondisi'], 'catatan' => trim($data['catatan'] ?? '') ?: null];

        return $this->proses($actor, 'kembali', $data['id_permintaan'], $payload, function ($staff) use ($payload) {
            $copy = Eksemplar::with('judul')->where('kode_normal', $payload['eksemplar'])->lockForUpdate()->first();
            $loan = $copy?->pinjamanAktif()->with('anggota')->first();
            if (! $loan) {
                return $this->gagal('Tidak ada pinjaman aktif untuk eksemplar ini. Mungkin sudah dikembalikan.');
            }
            $before = $this->audit->snapshot($copy);
            $loan->update([
                'dikembalikan_pada_utc' => Waktu::sekarang(), 'petugas_kembali_id' => $staff->id,
                'kondisi_kembali' => $payload['kondisi'], 'catatan_kembali' => $payload['catatan'],
            ]);
            $copy->update([
                'status' => $payload['kondisi'] === 'rusak' ? 'rusak' : 'tersedia',
                'catatan_kondisi' => $payload['catatan'],
            ]);
            if ($payload['kondisi'] === 'rusak') {
                $this->audit->catat($staff, 'kondisi', 'Terima pengembalian rusak', $copy, $before, $payload['catatan']);
            }
            $late = max(0, (int) Waktu::lokal($loan->jatuh_tempo->toDateString())->diffInDays(Waktu::hariIni(), false));

            return ['berhasil' => true, 'status' => 200, 'pinjaman_id' => $loan->id, 'pesan' => [
                'judul' => "{$copy->judul->judul} ({$copy->kode}) diterima dari {$loan->anggota->nama}.",
                'rinci' => 'Status eksemplar sekarang '.ucfirst($copy->status).'. '.($late > 0 ? "Dikembalikan terlambat {$late} hari." : 'Dikembalikan tepat waktu.'),
            ]];
        });
    }
}
