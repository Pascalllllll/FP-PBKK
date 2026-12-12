# Ruang Pustaka

Sistem informasi perpustakaan untuk Final Project PBKK. Backend Laravel 13 dan SQLite persisten terintegrasi dengan frontend Blade/Vite. Login JWT, role Admin/Petugas, CRUD, sirkulasi atomik, laporan CSV, dan audit menggunakan database aktual.

## Struktur pengumpulan

| Direktori | Isi |
|---|---|
| `01_SOURCE_CODE/aplikasi-web/` | Aplikasi Laravel, migrasi, seeder, test, script operasional, dan template deployment |
| `02_DATABASE/` | Schema SQLite `database.sql`, ERD PNG/SVG dan sumber diagram |
| `03_DOKUMENTASI/` | PRD, use case, activity diagram, rencana, status dan hasil verifikasi |
| `04_LAPORAN/` | Tempat laporan akhir perkuliahan |
| `05_VIDEO_DEMO/` | Tempat video demo |

## Menjalankan aplikasi

Kebutuhan: PHP 8.3+ dengan driver SQLite, Composer 2, Node 22.12+ dan npm.

```bash
cd 01_SOURCE_CODE/aplikasi-web
composer setup
php artisan serve --host=127.0.0.1 --port=8000
```

Buka `http://127.0.0.1:8000`. Akun demo lokal: `admin` (Admin), `rina.wulandari` (Petugas), kata sandi keduanya `PustakaDemo2026!`. Akun `dewi.anggraini` nonaktif. Produksi tidak membuat akun demo secara otomatis.

Petunjuk lengkap setup, PHP SQLite, Vite, arsitektur backend, autentikasi, demo dan pengujian ada di [README aplikasi](01_SOURCE_CODE/aplikasi-web/README.md).

## Dokumen dan bukti backend

- [PRD](03_DOKUMENTASI/PRD-Ruang-Pustaka.md)
- [ERD implementasi dan constraint](03_DOKUMENTASI/docs/ERD.md) · [ERD gambar](02_DATABASE/ERD.png)
- [Schema SQL](02_DATABASE/database.sql)
- [Use case](03_DOKUMENTASI/UseCase.png) · [Activity diagram](03_DOKUMENTASI/ActivityDiagram.png)
- [Rencana implementasi](03_DOKUMENTASI/docs/RENCANA-IMPLEMENTASI.md)
- [Status implementasi](03_DOKUMENTASI/docs/STATUS-IMPLEMENTASI.md) · [Verifikasi PRD/UAT](03_DOKUMENTASI/docs/VERIFIKASI.md)
- [Deployment subdomain, backup dan restore](03_DOKUMENTASI/docs/DEPLOYMENT.md)

Struktur direktori dan perbaikan tampilan mobile mengikuti origin; implementasi backend/schema mempertahankan hasil pengembangan lokal. Rincian integrasi dan batas verifikasi dicatat pada dokumen status. Laporan akhir dan video demo merupakan artefak perkuliahan yang belum disediakan pada repository ini.
