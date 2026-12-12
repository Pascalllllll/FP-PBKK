<?php

namespace App\Http\Controllers;

use App\Support\DataPerpustakaan;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\Rule;

class PerpustakaanController extends Controller
{
    protected function halaman(Collection $item, Request $request, int $perHalaman): LengthAwarePaginator
    {
        $terakhir = max(1, (int) ceil($item->count() / $perHalaman));
        $sekarang = min(max(1, (int) $request->query('halaman', 1)), $terakhir);

        return new LengthAwarePaginator($item->forPage($sekarang, $perHalaman)->values(), $item->count(), $perHalaman, $sekarang, [
            'path' => $request->url(),
            'pageName' => 'halaman',
            'query' => Arr::except($request->query(), 'halaman'),
        ]);
    }

    protected function rentang(Request $request): array
    {
        $hariIni = DataPerpustakaan::hariIni();
        $bawaan = [
            'dari' => $hariIni->startOfMonth(),
            'sampai' => $hariIni->startOfDay(),
        ];
        $galat = new MessageBag;
        $baca = function (string $kunci) use ($request, $hariIni, $galat, $bawaan): CarbonImmutable {
            $nilai = $request->query($kunci);
            if ($nilai === null || $nilai === '') {
                return $bawaan[$kunci];
            }
            if (! is_string($nilai) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $nilai, $bagian) || ! checkdate((int) $bagian[2], (int) $bagian[3], (int) $bagian[1])) {
                $galat->add($kunci, 'Tanggal belum lengkap atau tidak valid.');

                return $bawaan[$kunci];
            }
            $tanggal = DataPerpustakaan::tanggal($nilai);
            if ($tanggal->gt($hariIni)) {
                $galat->add($kunci, 'Tanggal tidak boleh melewati hari ini.');

                return $bawaan[$kunci];
            }

            return $tanggal;
        };
        $dari = $baca('dari');
        $sampai = $baca('sampai');
        if ($galat->isEmpty() && $dari->gt($sampai)) {
            $galat->add('sampai', 'Tanggal akhir harus sama dengan atau setelah tanggal awal.');
        }
        if ($galat->isEmpty() && $dari->diffInDays($sampai) > 365) {
            $galat->add('sampai', 'Rentang paling panjang satu tahun.');
        }

        return $galat->isEmpty() ? [$dari, $sampai, $galat] : [$bawaan['dari'], $bawaan['sampai'], $galat];
    }

    protected function sudahDiproses(Request $request): bool
    {
        return in_array((string) $request->input('id_permintaan'), $request->session()->get('permintaan_selesai', []), true);
    }

    protected function tandaiDiproses(Request $request): void
    {
        $selesai = $request->session()->get('permintaan_selesai', []);
        $request->session()->put('permintaan_selesai', array_slice([...$selesai, (string) $request->input('id_permintaan')], -50));
    }

    protected function hambatanTeks(Fluent $anggota): string
    {
        $batas = DataPerpustakaan::kebijakan()->batas_pinjaman;

        return match (DataPerpustakaan::hambatanPinjam($anggota)) {
            'diarsipkan' => "{$anggota->nama} sudah diarsipkan dan tidak bisa meminjam lagi.",
            'diblokir' => "{$anggota->nama} sedang diblokir. Buka blokir di halaman anggota bila masalahnya sudah selesai.",
            'kedaluwarsa' => "Keanggotaan {$anggota->nama} berakhir ".$anggota->berlaku_sampai->translatedFormat('j F Y').'. Perpanjang dulu di halaman anggota.',
            'terlambat' => "{$anggota->nama} masih memegang {$anggota->terlambat_sekarang->count()} buku yang lewat jatuh tempo. Catat pengembaliannya dulu.",
            'batas' => "{$anggota->nama} sudah meminjam {$anggota->pinjaman_aktif->count()} dari {$batas} eksemplar. Tunggu sampai ada yang dikembalikan.",
            default => '',
        };
    }

    protected function statusEksemplarTeks(Fluent $eksemplar): string
    {
        return match ($eksemplar->status) {
            'dipinjam' => "Eksemplar {$eksemplar->kode} sudah dipinjam. Pilih eksemplar lain.",
            'rusak' => "Eksemplar {$eksemplar->kode} sedang rusak. Pilih eksemplar lain.",
            'hilang' => "Eksemplar {$eksemplar->kode} tercatat hilang. Pilih eksemplar lain.",
            'diarsipkan' => "Eksemplar {$eksemplar->kode} sudah diarsipkan. Pilih eksemplar lain.",
            default => '',
        };
    }

    protected function csv(string $berkas, array $kepala, Collection $baris)
    {
        return response()->streamDownload(function () use ($kepala, $baris) {
            $keluaran = fopen('php://output', 'w');
            fwrite($keluaran, '﻿');
            foreach ($baris->prepend($kepala) as $kolom) {
                fputcsv($keluaran, array_map(fn ($nilai) => is_string($nilai) && preg_match('/^[=+\-@\t\r]/', $nilai) ? "'".$nilai : $nilai, $kolom), escape: '');
            }
            fclose($keluaran);
        }, $berkas, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function aturanJudul()
    {
        return [
            'judul' => ['required', 'string', 'max:200'],
            'penulis' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(DataPerpustakaan::kategoriAktif()->all())],
            'isbn' => ['nullable', 'string', 'max:20', 'regex:/^[0-9Xx\s-]+$/'],
            'edisi' => ['nullable', 'string', 'max:60'],
            'penerbit' => ['nullable', 'string', 'max:150'],
            'tahun' => ['nullable', 'integer', 'between:1500,'.DataPerpustakaan::hariIni()->year],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function aturanAnggota()
    {
        return [
            'nama' => ['required', 'string', 'max:120'],
            'berlaku_sampai' => ['required', 'date_format:Y-m-d'],
            'email' => ['nullable', 'email', 'max:120'],
            'telepon' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s-]+$/'],
        ];
    }
}
