# Verifikasi implementasi dan integrasi Ruang Pustaka

Pemeriksaan 12 Desember 2026 pada branch `codex/integrasi-origin-backend`. Acuan: [PRD](../PRD-Ruang-Pustaka.md), [rencana](RENCANA-IMPLEMENTASI.md), [ERD](ERD.md). Semua command aplikasi di bawah dijalankan dari `01_SOURCE_CODE/aplikasi-web/`, kecuali yang disebut dari root repository.

## 1. Integrasi branch dan data lokal

Merge `019155f` memiliki induk lokal `4828745` dan origin `a102934`. Struktur aplikasi/direktori pengumpulan serta perubahan mobile origin dipertahankan; controller, Form Request, service, model, migrasi, test dan fixture backend lokal semuanya berada dalam satu root Laravel baru. Konflik README ditangani dengan indeks pengumpulan di root dan panduan aplikasi tersendiri. Tidak ada runtime `DataContoh`/`SesiDemo`.

[Pemeriksaan integrasi](../hasil-uji/integrasi.json) membandingkan 92 file backend dengan commit lokal sebelum merge: isinya identik byte demi byte setelah pemindahan. CSS sama dengan origin, keempat tampilan tabel mobile dipertahankan, kedua histori commit menjadi leluhur branch integrasi, dan `main` tetap menunjuk `4828745`.

Snapshot SQLite konsisten dan salinan `.env` dibuat sebelum pemindahan. Setelah dipindahkan, hash `.env` sama dan jumlah baris seluruh tabel sama dengan snapshot sebelum integrasi. Database, kredensial, vendor, node_modules, storage privat dan hasil build tetap diabaikan Git. Login pengujian sesudahnya memang menambah sesi serta waktu terakhir masuk, tanpa mengganti data koleksi/anggota.

Cache view lama sempat menyebabkan satu respons 500 pada pemeriksaan pertama setelah lokasi berubah. `php artisan optimize:clear` membersihkan referensi lokasi lama; suite berikutnya lulus. Langkah pembersihan cache dicantumkan pada README aplikasi untuk migrasi checkout lama.

## 2. Suite backend dan pemetaan kebutuhan

`php artisan test`: **51 test, 339 assertion lulus**, termasuk enam pengujian konkurensi memakai dua proses dan satu file SQLite yang sama. Test memakai database terpisah dari SQLite pengembangan.

Lokasi test: [tests/Feature](../../01_SOURCE_CODE/aplikasi-web/tests/Feature/). Tabel berikut merujuk nama kelas pada direktori tersebut.

| Kebutuhan | Bukti implementasi/pengujian |
|---|---|
| AUTH-01 | `JwtAuthenticationTest`, `CrudPersistenceTest`, `ConcurrencyTest`: password hash, akun aktif, logout/revoke, reset/nonaktif, perlindungan admin terakhir bersamaan |
| AUTH-02 | `JwtAuthenticationTest`, `CatalogDashboardReportTest`: izin GET/mutasi Admin, role/status terbaru, anonim ditolak |
| CAT-01 | `CrudPersistenceTest`, `DatabaseSchemaTest`: kategori ternormalisasi unik, ubah dan arsip setelah reklasifikasi |
| CAT-02 | `CrudPersistenceTest`: metadata tersimpan, kategori aktif, ISBN opsional dan konfirmasi duplikat |
| CAT-03 | `CrudPersistenceTest`, `DatabaseSchemaTest`: satu judul banyak eksemplar, kode teks/nol awal/unik dan identitas tetap |
| CAT-04 | `CrudPersistenceTest`, `SirkulasiTest`, `ConcurrencyTest`: perubahan kondisi, larangan arsip saat dipinjam, arsip judul dan histori |
| ANG-01 | `CrudPersistenceTest`: pendaftaran, pembaruan dan detail anggota; query pencarian database pada controller/read adapter |
| ANG-02 | `CrudPersistenceTest`, `SirkulasiTest`, `ConcurrencyTest`: blokir/buka blokir beralasan, masa berlaku inklusif, penolakan checkout dan penerimaan check-in |
| SIR-01 | `SirkulasiTest`: pelaksana, waktu UTC, jatuh tempo WIB, validasi ulang, stok dan anggota terpilih |
| SIR-02 | `SirkulasiTest`: penutupan pinjaman, petugas kembali, kondisi/catatan dan stok |
| SIR-03 | `SirkulasiTest`, `DatabaseSchemaTest`, `ConcurrencyTest`: UUID persisten, fingerprint, replay, partial unique, batas/eksemplar/retry bersamaan |
| SIR-04 | `CrudPersistenceTest`, `SirkulasiTest`: singleton kebijakan, pinjaman lama tidak berubah |
| OPAC-01 | `CatalogDashboardReportTest`: kapitalisasi, ISBN, filter gabungan dan pagination database 20 baris |
| OPAC-02 | `CatalogDashboardReportTest`, `SirkulasiTest`: proyeksi publik terbatas, ketersediaan/rak, judul arsip/tanpa salinan publik tidak ditampilkan |
| LAP-01 | `CatalogDashboardReportTest`, `SirkulasiTest`: dashboard berdasarkan role, statistik aktual dan jatuh tempo besok |
| LAP-02 | `CatalogDashboardReportTest`: dataset acuan November–Desember, default bulan kalender, CSV/layar, nol awal/BOM/formula dan audit ekspor |
| AUD-01 | `CrudPersistenceTest`, `CatalogDashboardReportTest`: perubahan administratif tersimpan tanpa sandi/hash, tampilan/filter audit Admin, pelaksana sirkulasi pada pinjaman |

Pengujian tambahan mencakup signature/audience JWT palsu, expiry, penolakan session demo lama, throttle login gagal ke-11, CSRF 419, upgrade akun/session lama, unique/FK/CHECK/trigger, dan logging request ID tanpa isi exception yang sensitif.

## 3. Pemetaan UAT PRD

| UAT | Bukti otomatis |
|---|---|
| 01 | `SirkulasiTest::test_checkout_persists_actor_due_date_and_availability`: tiga salinan menjadi dua tersedia, kode/aktor histori tepat |
| 02 | `CrudPersistenceTest` dan `DatabaseSchemaTest`: normalisasi kategori serta kode arsip tetap unik |
| 03 | `SirkulasiTest::test_fourth_loan_and_already_borrowed_copy_are_rejected` |
| 04 | `ConcurrencyTest::test_two_copies_cannot_exceed_the_last_member_slot` |
| 05 | `ConcurrencyTest::test_two_staff_cannot_borrow_the_same_copy` |
| 06 | `SirkulasiTest::test_retries_replay_original_result_and_reject_changed_payload` dan retry simultan pada `ConcurrencyTest` |
| 07 | Test masa berlaku/terlambat dan anggota diblokir pada `SirkulasiTest`; check-in tetap tersedia tanpa menguji kelayakan checkout anggota |
| 08 | `SirkulasiTest::test_return_on_due_date_is_on_time_and_next_day_is_one_day_late` |
| 09 | `SirkulasiTest::test_damaged_return_requires_note_is_idempotent_and_changes_catalog` |
| 10 | `SirkulasiTest::test_policy_changes_only_affect_new_loans_and_archive_preserves_history`: arsip setelah kembali, semua salinan dan judul, histori tetap terbaca |
| 11 | Test kebijakan yang sama membuktikan jatuh tempo lama/tanggal pinjaman baru |
| 12 | `CatalogDashboardReportTest::test_prd_reference_dataset_matches_monthly_reports_and_csv` |
| 13 | `JwtAuthenticationTest` dan `CatalogDashboardReportTest`: URL langsung serta mutasi terlarang ditolak |
| 14 | `SirkulasiTest::test_failure_between_loan_and_copy_update_rolls_back_everything` |
| 15 | `CatalogDashboardReportTest::test_catalog_normalizes_search_combines_filters_and_hides_private_data` |

Tambahan konkurensi: checkout bersamaan blokir anggota, checkout bersamaan arsip eksemplar, dua admin menonaktifkan satu sama lain, dan retry UUID identik. Ini memeriksa serialisasi aturan pada database file, bukan sekadar dua panggilan berurutan pada koneksi memory.

## 4. Build, SQL dan diagram

Instalasi bersih dari merge `019155f` juga diuji pada checkout temporer tanpa `.env`, database, vendor, node_modules atau build. `composer setup` berhasil menghasilkan key, migrasi, seed dan manifest Vite; suite test kemudian lulus dengan konfigurasi testing/database terpisah. Seed menghasilkan 2 role, 3 staf, 19 judul, 36 eksemplar, 12 anggota dan 29 pinjaman. Bukti agregat ada di [clean-setup.json](../hasil-uji/clean-setup.json). Ini membuktikan aplikasi tidak bergantung pada file runtime yang dipindahkan dari checkout lama.

- `npm run build` aplikasi berhasil; `public/build/manifest.json`, CSS/JS serta font tersedia pada lokasi baru.
- `composer validate --strict`, `composer check-platform-reqs --lock`, dan `vendor/bin/pint --test` lulus. `composer audit --locked` dan audit dependency generator diagram tidak melaporkan kerentanan.
- `python3 scripts/export-schema.py --check` memverifikasi SQL terhadap migrasi baru. Import menghasilkan schema (termasuk indeks/trigger) yang sama, integritas `ok`, nol pelanggaran FK, nol akun dan tepat dua role.
- `02_DATABASE/ERD.png`/`.svg` berasal dari metadata schema aktual; semua tabel/kolom/FK domain tercantum. Mermaid menjelaskan entitas logis dan pemetaan fisiknya.
- Use case memisahkan blokir Petugas dari arsip Admin. Activity diagram menampilkan validasi ulang setelah konfirmasi, replay/konflik UUID, commit atomik dan rollback. Ketiga gambar diperiksa secara visual setelah render.
- Generator, DOT, dependency lock dan command reproduksi ada di [diagram-src](../diagram-src/README.md). [Panduan SQL](../../02_DATABASE/README.md) menjelaskan ekspor dan import ke database kosong.

## 5. Pemeriksaan browser

Browser lokal mengakses aplikasi yang dijalankan dari root Laravel baru, memakai asset build terbaru:

1. Katalog menampilkan data persisten termasuk koleksi uji yang dibuat sebelum pemindahan.
2. Login Admin membuka Dashboard Admin beserta audit terbaru; login Rina membuka Dashboard Petugas tanpa audit administratif.
3. Filter objek `judul` pada audit hanya menampilkan catatan judul yang cocok dari database.
4. URL audit langsung sebagai Petugas menampilkan halaman 403; logout mengakhiri sesi.
5. Pada viewport 390×844, audit, laporan terlambat, riwayat koleksi dan anggota menampilkan tabel bertumpuk dari origin dengan label kolom. Lebar konten audit/koleksi/laporan mengikuti area layar tanpa gulir horizontal. Header dan navigasi mobile tetap berfungsi.
6. Pergantian tema dan navigasi tidak menghasilkan console error pada pemeriksaan akhir.

Bukti tampilan memakai data demo: [audit mobile](../Screenshot/audit-mobile.jpg) dan [laporan mobile](../Screenshot/laporan-mobile.jpg). Alur keyboard pinjam/kembali, validasi form, pembuatan judul/eksemplar dan perubahan audit juga telah diperiksa pada sesi implementasi sebelum integrasi; suite backend diulang setelah pemindahan. Pengujian ini tidak menggantikan uji pemindai fisik/pilot institusi.

## 6. Kinerja HTTP lokal

Perintah `python3 scripts/benchmark.py` membuat database dan server terpisah; hasil agregat tersimpan di [benchmark-lokal.json](../hasil-uji/benchmark-lokal.json). Mesin: Linux x86_64, 2 CPU terpapar pada VM Intel i7-12700, RAM terlapor 16.323.956 KiB, PHP 8.3.6, SQLite WAL/busy timeout 5.000 ms. Beban: 10 sesi login staf, 10 worker HTTP, 10.000 judul, 20.000 eksemplar dan 50.000 histori sebelum pengujian.

| Alur | Sampel | Median | P95 | Maksimum |
|---|---:|---:|---:|---:|
| Pencarian katalog | 200 | 74,10 ms | 287,63 ms | 1.706,88 ms |
| Checkout | 200 | 52,99 ms | 363,61 ms | 875,20 ms |
| Check-in | 200 | 45,43 ms | 463,84 ms | 2.212,96 ms |

Sasaran **P95 ≤2 detik terpenuhi secara lokal**, dengan semua respons transaksi yang diukur berhasil. Maksimum check-in melampaui dua detik; target PRD adalah persentil ke-95. Hasil ini belum merupakan pengukuran VPS staging atau durasi pelayanan manusia. Script berhenti gagal apabila login/transaksi/HTTP gagal atau P95 melewati target.

## 7. Pemulihan dan operasional

`php scripts/restore-drill.php` membuat snapshot konsisten, restore ke file baru, membandingkan schema/jumlah baris dan menjalankan CRUD serta checkout/check-in hanya pada hasil restore. Hasil [restore-lokal.json](../hasil-uji/restore-lokal.json): integritas `ok`, nol pelanggaran FK, schema/jumlah baris sama, transaksi berhasil dan salinan kembali Tersedia. Penyalinan/pemeriksaan restore memerlukan 0,015 detik; keseluruhan validasi aplikasi 0,175 detik pada mesin lokal.

Durasi tersebut belum mencakup pemulihan VPS dari nol atau unduh backup off-server, sehingga belum membuktikan RTO operasional. Jadwal Laravel menyediakan backup 01.00 WIB; cron dan tujuan SSH off-server belum diaktifkan karena server belum tersedia. Script off-server sudah disiapkan dan diperiksa sintaksnya, tetapi transfer remote belum diuji pada tujuan nyata.

`OperationsTest` membuktikan request ID HTTP unik, korelasi UI 500 dengan log aman, CSRF serta restore yang menolak menimpa target yang ada. Bootstrap produksi pada SQLite terpisah juga pernah diverifikasi: satu admin, kebijakan dan audit awal dibuat, data demo tidak masuk, username duplikat ditolak, `.env` kerja tidak berubah.

## 8. Yang masih menunggu rilis/pilot

| Persyaratan | Status dan bukti yang diperlukan |
|---|---|
| Domain/subdomain dan VPS | Pemilik menyatakan belum tersedia; perlu provisioning serta DNS nyata |
| HTTPS publik dan smoke test server | Belum dijalankan; template/runbook siap |
| Backup harian off-server, RPO 24 jam | Perlu cron berjalan, transfer berhasil dan umur backup dipantau |
| RTO ≤4 jam di lingkungan operasional | Perlu drill dari backup off-server termasuk unduh/start layanan |
| P95 staging VPS | Ulangi beban pada lingkungan staging dan catat spesifikasi/hasil |
| Median layanan pinjam ≤30 detik/kembali ≤15 detik | Minimal 20 pengukuran per alur dengan petugas dan perangkat pilot |
| Kebijakan/retensi institusi | Persetujuan pemilik sebelum data anggota sungguhan |
| Laporan PDF/video final | Direktori pengumpulan tersedia; isi artefak perkuliahan belum diberikan |

Integrasi repository, penyelarasan artefak dan verifikasi lokal tidak bergantung pada tersedianya layanan publik. Syarat rilis PRD tetap dipertahankan sebagai pekerjaan eksternal yang belum dibuktikan, bukan dinyatakan lulus melalui benchmark atau dokumentasi lokal.
