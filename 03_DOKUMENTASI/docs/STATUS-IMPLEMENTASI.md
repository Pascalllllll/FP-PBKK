# Status implementasi Ruang Pustaka

## Baseline

Implementasi dimulai dari branch main dengan dua test bawaan lulus. Database awal hanya memiliki tabel infrastruktur Laravel. Salinan SQLite sebelum migrasi disimpan pada storage/app/private/backups yang diabaikan Git.

## Hasil integrasi origin

Tanggal 12 Desember 2026. Branch `codex/integrasi-origin-backend` menggabungkan implementasi lokal `4828745` dan origin `a102934` melalui merge `019155f`. Struktur pengumpulan dan perbaikan UI mobile berasal dari origin; backend/schema persisten tetap menggunakan implementasi lokal.

- Aplikasi lengkap berada di `01_SOURCE_CODE/aplikasi-web/`, termasuk command, Form Request, service, model, migrasi, test, fixture dan script operasional.
- JWT, pencabutan sesi, role/authorization, CRUD, validasi, dashboard per role, audit, laporan/CSV dan sirkulasi atomik terhubung ke SQLite.
- `DataContoh` dan `SesiDemo` tidak dikembalikan ke runtime. Seeder demo tetap terpisah dan produksi tidak menanam akun demo otomatis.
- Pembaruan tabel bertumpuk/header dari origin dipertahankan dan diperiksa bersama data database pada layar ponsel.
- `.env`, database lokal dan storage privat dipertahankan di lokasi aplikasi baru. Key serta jumlah baris database diperiksa terhadap backup sebelum integrasi; runtime/secret tidak masuk Git. Cache lama dibersihkan sesudah pemindahan.
- `02_DATABASE/database.sql` dan `schema.json` diturunkan dari migrasi kosong dan diverifikasi melalui import; tidak berisi data pribadi atau sesi lokal.
- ERD fisik, use case dan activity tersedia dalam PNG/SVG dengan source DOT dan generator. Use case membatasi arsip ke Admin; activity menjelaskan validasi ulang, idempotensi dan transaksi.
- README, path deployment/Caddy/cron, rencana dan bukti pengujian diselaraskan dengan lokasi baru.

## Verifikasi lokal

Suite aplikasi: 51 test dan 339 assertion lulus setelah pemindahan dan pembersihan cache. Build Vite berhasil. Composer validate/platform dan Pint lulus. SQL cocok dengan migrasi dan dapat diimpor. Restore terpisah lolos integritas/FK/schema/jumlah baris serta transaksi aplikasi. Benchmark HTTP lokal dengan 10 sesi memenuhi sasaran P95. Pemeriksaan browser membuktikan dashboard kedua role, audit/filter, 403 dan tabel mobile. Rincian, command serta hasil agregat ada di [VERIFIKASI.md](VERIFIKASI.md).

Setup dan suite test juga lulus pada checkout temporer bersih tanpa runtime/dependency/key/database dari checkout lama. Ini memverifikasi jalur instalasi baru setelah perubahan struktur direktori.

## Status tahap rencana

| Tahap | Status |
|---|---|
| 0–1: fondasi, schema, model, constraint | Terimplementasi dan diuji lokal |
| 2: JWT, role, authorization | Terimplementasi dan diuji lokal |
| 3–4: CRUD, kebijakan, sirkulasi atomik | Terimplementasi dan diuji lokal |
| 5–6: katalog, dashboard, laporan, CSV, audit | Terintegrasi frontend dan diuji lokal |
| 7: pengujian otomatis, log, backup/restore, benchmark | Bukti lokal tersedia; pemeriksaan server/pilot tetap terpisah |
| 14: integrasi struktur/UI origin dan artefak | Selesai pada branch integrasi, dengan hasil verifikasi terlampir |

## Dependensi rilis di luar integrasi repository

Domain dan VPS belum tersedia menurut pemilik. Deployment HTTPS publik, cron/off-server backup nyata, pengukuran staging VPS, minimal 20 pengukuran layanan tiap alur serta persetujuan kebijakan/retensi institusi belum dijalankan. [Runbook deployment](DEPLOYMENT.md) tersedia untuk langkah berikutnya. P1/lanjutan mengikuti kebijakan sesudah pilot sebagaimana PRD, bukan diklaim selesai sebagai MVP.

Direktori `04_LAPORAN/` dan `05_VIDEO_DEMO/` dipertahankan sebagai tempat artefak perkuliahan; PDF laporan akhir dan video belum disediakan. Integrasi ini tidak mengubah `main`, melakukan push, membuat PR, atau memprovisikan layanan eksternal.
