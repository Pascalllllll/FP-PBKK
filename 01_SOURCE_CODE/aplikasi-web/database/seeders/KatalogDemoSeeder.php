<?php

namespace Database\Seeders;

use App\Models\Eksemplar;
use App\Models\Judul;
use App\Models\Kategori;
use App\Support\Normalisasi;
use App\Support\Waktu;
use DomainException;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class KatalogDemoSeeder extends Seeder
{
    public function run(): void
    {
        $dataset = json_decode(file_get_contents(database_path('seeders/data/demo.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach ($dataset['judul'] as $data) {
            $category = Kategori::firstOrCreate(['nama_normal' => Normalisasi::kategori($data['kategori'])], [
                'nama' => $data['kategori'],
                'diarsipkan_pada_utc' => $data['kategori'] === 'Referensi' ? Waktu::lokal('2026-11-28')->utc() : null,
                'alasan_arsip' => $data['kategori'] === 'Referensi' ? 'Kategori contoh sudah diarsipkan.' : null,
            ]);
            $title = Judul::firstOrCreate(['slug' => $data['slug']], [
                'kategori_id' => $category->id, ...Arr::only($data, ['judul', 'penulis', 'isbn', 'edisi', 'penerbit', 'tahun', 'deskripsi']),
                'diarsipkan_pada_utc' => Waktu::lokal($data['diarsipkan_pada'] ?? null)?->utc(),
                'alasan_arsip' => isset($data['diarsipkan_pada']) ? 'Koleksi contoh sudah diarsipkan.' : null,
            ]);
            foreach ($data['eksemplar'] as $copy) {
                $archived = ($copy['status'] ?? '') === 'diarsipkan';
                $eksemplar = Eksemplar::firstOrCreate(['kode_normal' => Normalisasi::identitas($copy['kode'])], [
                    'judul_id' => $title->id, 'kode' => $copy['kode'], 'lokasi_rak' => $copy['lokasi'],
                    'status' => $copy['status'] ?? 'tersedia', 'catatan_kondisi' => $copy['catatan'] ?? null,
                    'diarsipkan_pada_utc' => $archived ? Waktu::lokal($copy['sejak'])->utc() : null,
                    'alasan_arsip' => $archived ? $copy['catatan'] : null,
                ]);
                if ($eksemplar->judul_id !== $title->id) {
                    throw new DomainException("Kode eksemplar {$copy['kode']} sudah dipakai oleh judul lain.");
                }
            }
        }
    }
}
