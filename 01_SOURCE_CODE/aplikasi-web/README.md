# Ruang Pustaka

Aplikasi perpustakaan satu lokasi dengan backend Laravel 13, SQLite atau PostgreSQL, dan frontend Blade/Vite. Pengunjung membuka katalog; Petugas melayani koleksi, anggota, sirkulasi, dan laporan; Admin juga mengelola arsip, kebijakan, akun staf, dan audit. Acuan produk: [PRD](../../03_DOKUMENTASI/PRD-Ruang-Pustaka.md).

## Menjalankan lokal

Kebutuhan: PHP 8.3+ dengan `pdo_sqlite`, `sqlite3`, `mbstring`, XML/DOM, curl, zip dan extension standar Laravel; Composer 2; Node 22.12+ beserta npm. Versi dependensi dikunci di lockfile.

```bash
composer setup
php artisan serve --host=127.0.0.1 --port=8000
```

Buka `http://127.0.0.1:8000`, lalu `/masuk` untuk panel staf. `composer setup` memasang dependensi, membuat `.env` jika belum ada, menghasilkan APP_KEY/JWT_SECRET jika kosong, membuat SQLite, menjalankan migrasi dan seed demo lokal, serta membangun Vite. Pengulangan setup mempertahankan key dan data yang sudah ada. Untuk perubahan frontend langsung, jalankan `npm run dev` pada terminal kedua.

Seluruh command aplikasi dijalankan dari `01_SOURCE_CODE/aplikasi-web/`. Jika berpindah dari struktur lama di root, cadangkan SQLite dahulu dan pindahkan juga `.env`, database serta storage privat yang diabaikan Git. Pertahankan APP_KEY/JWT_SECRET, perbarui `DB_DATABASE` bila memakai path absolut, lalu jalankan `composer dump-autoload` dan `php artisan optimize:clear` agar cache tidak merujuk lokasi lama. Dependency dan asset dapat dipasang/dibangun ulang melalui setup.

| Akun demo lokal | Kata sandi | Role/status |
|---|---|---|
| `admin` | `PustakaDemo2026!` | Admin aktif |
| `rina.wulandari` | `PustakaDemo2026!` | Petugas aktif |
| `dewi.anggraini` | `PustakaDemo2026!` | Petugas nonaktif; login ditolak |

`DatabaseSeeder` hanya memasukkan data demo pada `local`/`testing`. Produksi memakai akun baru melalui `php artisan app:admin nama.admin --nama="Nama Admin"`, dengan kata sandi melalui prompt tersembunyi. Jangan menjalankan `DemoSeeder` pada produksi. Akun lama hasil upgrade dipertahankan sebagai `legacy-ID` dengan role Petugas; bootstrap admin dilakukan eksplisit.

Untuk menyiapkan katalog penilaian di deployment publik, jalankan `php artisan app:seed-demo-publik --admin=admin` setelah migrasi dan bootstrap admin. Perintah ini mengisi kategori, judul, dan eksemplar demo, serta menyiapkan `dewi.anggraini` sebagai Petugas nonaktif. Data katalog yang sudah ada dipertahankan. Akun demo aktif, anggota, dan pinjaman hanya diisi oleh seeder demo lokal.

### Migrasi SQLite dan pemecahan masalah

```bash
php --ini
php -m
php artisan migrate
npm ci
npm run build
```

Pada Ubuntu 24.04/PHP 8.3, aktifkan driver dengan `sudo apt install php8.3-sqlite3`. CLI membaca berkas yang ditunjukkan `php --ini`, umumnya `/etc/php/8.3/cli/php.ini` dan symlink `/etc/php/8.3/cli/conf.d/*sqlite3.ini`; PHP-FPM memakai `/etc/php/8.3/fpm/conf.d/`. Paket Ubuntu mengaktifkan keduanya. Restart `php8.3-fpm` setelah pemasangan untuk web server. Pada instalasi manual, aktifkan `extension=pdo_sqlite` dan `extension=sqlite3` di konfigurasi PHP yang benar. Verifikasi `php -m` menampilkan keduanya.

Galat `Vite manifest not found ... public/build/manifest.json` diselesaikan dengan `npm ci && npm run build`. Untuk produksi, kirim seluruh direktori `public/build`, termasuk manifest dan font. SQLite lokal berada di `database/database.sqlite`; `.env` dapat memakai `DB_DATABASE` berupa path absolut. Gunakan migrasi tambahan; `migrate:fresh` menghapus data dan hanya dipakai pada database uji terpisah.

### Migrasi PostgreSQL

Aktifkan `pdo_pgsql` untuk PHP yang menjalankan aplikasi dan Artisan. Di Ubuntu 24.04 dengan PHP 8.3, paketnya `php8.3-pgsql`. Untuk PostgreSQL lokal, buat database kosong lalu atur `DB_CONNECTION=pgsql` beserta `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`.

```bash
php --ri pdo_pgsql
php artisan config:clear
php artisan migrate
php artisan migrate:status
```

Di Heroku, pasang `DB_CONNECTION=pgsql` dan `DB_SSLMODE=require` di Config Vars. Laravel membaca `DATABASE_URL` dari add-on. `DB_URL` yang terisi diprioritaskan jika kamu perlu menetapkan koneksi sendiri. Gunakan `php artisan migrate --force` saat release, lalu `php artisan app:admin` dengan argumen nama pengguna untuk bootstrap awal. Migration membuat skema dan role. Transfer baris dari SQLite dilakukan terpisah. Jadwalkan backup PostgreSQL dengan Heroku PGBackups.

## Backend dan database

Alur penulisan adalah route → middleware JWT/role/CSRF → controller/Form Request → service transaksi → model Eloquent dan constraint database → Blade/JSON.

| Bagian | Implementasi |
|---|---|
| Route dan controller | `routes/web.php`, `app/Http/Controllers/` |
| Validasi input | `app/Http/Requests/`, pemeriksaan bisnis ulang dalam service |
| Authentication | `JwtAuth`, `Staf`, `ThrottleLogin`, `config/jwt.php` |
| CRUD dan audit | `MutasiPerpustakaan`, `AuditService` |
| Pinjam/kembali dan retry | `SirkulasiService`, `Transaksi`, `permintaan_sirkulasi` |
| Model/relasi | `app/Models/`, `database/migrations/` |
| Katalog, dashboard, laporan | `DataPerpustakaan` dan controller modul |
| Frontend | `resources/views/`, `resources/js/modul/` |

Lihat [ERD implementasi dan constraint](../../03_DOKUMENTASI/docs/ERD.md), [rencana](../../03_DOKUMENTASI/docs/RENCANA-IMPLEMENTASI.md), [status](../../03_DOKUMENTASI/docs/STATUS-IMPLEMENTASI.md), serta [bukti verifikasi PRD/UAT](../../03_DOKUMENTASI/docs/VERIFIKASI.md).

JWT HS256 memakai secret terpisah, claim identitas/waktu/issuer/audience, cookie HttpOnly host-only SameSite=Lax (Secure di produksi), dan tabel `sesi_jwt` untuk pencabutan. Role serta status akun dibaca ulang pada setiap request. Logout mencabut sesi saat ini; reset sandi/nonaktif mencabut seluruh sesi. Form tetap memakai CSRF. Admin terakhir dilindungi server, termasuk ketika dua admin bertindak bersamaan.

Database memiliki role, akun staf, sesi JWT, kategori, judul, eksemplar, anggota, pinjaman, satu kebijakan sirkulasi, audit, dan hasil permintaan sirkulasi. FK membatasi penghapusan; arsip mempertahankan histori. Partial unique index menolak dua pinjaman aktif pada satu eksemplar. Transaksi SQLite diserialkan sebelum membaca aturan bisnis, memakai WAL, busy timeout 5 detik, dan retry terbatas. Kode/nomor berbentuk teks; tanggal bisnis WIB disimpan `YYYY-MM-DD`, timestamp kejadian UTC.

`kebijakan_sirkulasi` menyimpan aturan batas/durasi (SIR-04). `permintaan_sirkulasi` menyimpan hasil awal agar retry UUID yang sama tidak menggandakan transaksi (SIR-03). `audit` menyimpan perubahan administratif untuk ditelusuri Admin (AUD-01). Pelaksana pinjam/kembali tersimpan langsung pada `pinjaman`. Ketiganya memiliki fungsi berbeda.

## Pengujian dan demo penilaian

```bash
composer test
vendor/bin/pint --test
composer validate --strict
composer check-platform-reqs --lock
composer audit --locked
npm run build
python3 scripts/benchmark.py
```

Suite memakai SQLite secara default, dengan dua proses dan file SQLite sementara untuk uji konkurensi. Benchmark membuat database sendiri di `storage/app/private/benchmarks/`, berisi 10.000 judul, 20.000 eksemplar, 50.000 histori dan 10 sesi staf. Hasil HTTP lokal tidak menggantikan pengukuran VPS atau waktu pelayanan manusia pada pilot.

Untuk mengulang suite pada PostgreSQL, arahkan URL ke **database khusus pengujian**. Suite membangun ulang tabel di database tersebut dan memakai schema sementara untuk setiap uji konkurensi. Akun database perlu izin membuat schema. Uji restore snapshot dan upgrade berkas lama tetap memakai SQLite.

```bash
DB_CONNECTION=pgsql DB_URL="${PUSTAKA_TEST_DATABASE_URL:?Isi URL database pengujian}" vendor/bin/phpunit
```

Urutan demo backend: login Admin → buat judul dan tiga eksemplar berkode nol awal → buat anggota → login Petugas dan pinjam/kembalikan → refresh katalog untuk melihat stok → buka laporan/CSV → login Admin dan telusuri audit → tunjukkan relasi pada ERD dan test konkurensi/rollback. Membuka halaman admin sebagai Petugas harus menghasilkan 403. Simpan ulang permintaan JSON dengan UUID sama untuk menunjukkan idempotensi.

## Backup, restore, dan deployment

```bash
php artisan app:backup
php artisan app:restore /path/cadangan.sqlite --database=/path/baru/pemulihan.sqlite
php artisan schedule:list
php scripts/restore-drill.php
```

Backup memakai snapshot SQLite `VACUUM INTO` yang mencakup transaksi WAL ter-commit. Restore ke berkas baru memeriksa integritas, FK, schema (termasuk indeks/trigger), hash berkas dan jumlah baris. Direktori cadangan privat tidak disajikan melalui web. Scheduler menyediakan backup harian pukul 01.00 WIB; cron server tetap harus diaktifkan. Salinan off-server dapat memakai [script SSH/rsync](scripts/backup-offsite.sh) atau disk Laravel yang sudah dikonfigurasi.

`restore-drill.php` memerlukan admin aktif pada database sumber. Script membuat snapshot, memulihkan ke file baru, lalu menjalankan CRUD dan pinjam/kembali hanya pada hasil pemulihan. JSON bukti dan database hasil drill disimpan privat; database sumber tidak menerima data uji tambahan.

[Panduan deployment](../../03_DOKUMENTASI/docs/DEPLOYMENT.md) memuat opsi domain Student Pack, subdomain Namecheap, VPS Oracle Always Free, HTTPS, build, izin SQLite, cron, backup off-server, restore dan smoke test. Template tersedia di [deploy/Caddyfile.example](deploy/Caddyfile.example).

### Cloudflare Worker untuk `/pbkk`

Atur `PBKK_PUBLIC_URL=https://arthamna-project.me/pbkk` di Heroku. Buat nilai acak dengan `openssl rand -hex 32` dan simpan sebagai `PBKK_PROXY_SECRET` di Heroku Config Vars serta di Worker **Settings → Runtime variables and secrets** dengan tipe **Secret**. Pakai nilai yang sama di kedua layanan. Set `PBKK_ORIGIN` di Worker sebagai **Text** berisi Web URL HTTPS Heroku.

Pada Worker `pbkk-proxy`, tempel isi [deploy/pbkk-worker.js](deploy/pbkk-worker.js) di **Edit code**, lalu **Deploy**. Route `arthamna-project.me/pbkk*` mengarahkan path aplikasi ke Worker. Laravel membuat URL publik berdasarkan `PBKK_PUBLIC_URL` setelah memeriksa token dari Worker, dan cookie aplikasi memakai path `/pbkk`. Aset memakai referensi relatif di dalam hasil build Vite sehingga berkas yang sama bisa disajikan lewat domain publik dan origin Heroku.

Uji `/pbkk` untuk login, `/pbkk/katalog` untuk katalog, dan `/pbkk/up` untuk health check. Login sukses mengarah ke dashboard staf kecuali ada halaman staf tujuan yang diminta sebelumnya. Logout kembali ke `/pbkk`.

Implementasi lokal dan pengujian otomatis tersedia. Deployment publik, uji staging VPS, 20 pengukuran layanan pinjam/kembali, dan persetujuan kebijakan institusi masih menunggu domain/VPS serta perangkat/pemilik pilot. P1 dan rilis lanjutan mengikuti roadmap PRD sesudah pilot.
