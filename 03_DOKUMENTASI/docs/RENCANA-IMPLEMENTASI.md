# Rencana implementasi backend Ruang Pustaka

Tanggal 12 Desember 2026. Acuan meliputi [PRD versi 1.0](../PRD-Ruang-Pustaka.md), [audit baseline](AUDIT-PRD.md), [ERD implementasi](ERD.md), dan kebutuhan tambahan pengguna dalam percakapan. Dokumen ini mempertahankan rencana dan kriteria penerimaannya. Backend, migrasi dan integrasi frontend tahap 0–6 telah diterapkan; hasil tahap 7 dan dependensi eksternal dicatat pada [status](STATUS-IMPLEMENTASI.md) serta [verifikasi](VERIFIKASI.md).

## 1. Hasil yang harus dicapai

1. Role Admin dan Petugas tersimpan di database dan mengendalikan setiap aksi server.
2. Login memverifikasi password hash, menerbitkan JWT, dan mendukung pencabutan akses.
3. Admin dan petugas mendapat dashboard sesuai tugasnya, dengan data aktual.
4. Admin dapat membuka audit dari database dan melihat ringkasan log pada dashboard.
5. CRUD kategori, judul, eksemplar, anggota, dan staf menyimpan perubahan yang terlihat dari sesi lain dan setelah aplikasi dimulai ulang.
6. Validasi server, constraint database, pengarsipan, sirkulasi atomik, serta idempotensi memenuhi aturan PRD.
7. Katalog, dashboard, laporan, dan CSV konsisten terhadap data transaksi yang sama.
8. UAT, backup/restore, pengukuran kinerja, dan bukti demonstrasi backend/database tersedia.

## 2. Keputusan rancangan

| Area | Keputusan awal | Alasan dan konsekuensi |
|---|---|---|
| Stack | Laravel 13, PHP 8.3+, Blade, Vite, SQLite | Mengikuti proyek saat ini dan kebutuhan migrasi SQLite. Uji konkurensi memakai file SQLite dan koneksi terpisah. |
| Backend | Route tipis, controller, Form Request, model Eloquent, policy/middleware, service untuk transaksi lintas model | Memperlihatkan tanggung jawab backend dan memungkinkan pengujian aturan bisnis. |
| Identitas | Perluas `users`, tambahkan `roles` dengan Admin/Petugas dan `sesi_jwt` | Menjaga integrasi Laravel serta relasi staf yang eksplisit pada ERD. |
| JWT | Library `firebase/php-jwt`, HS256 dengan secret terpisah dari APP_KEY, minimal 256 bit acak | Versi stabil yang kompatibel dipilih dan dikunci saat implementasi melalui Composer. Validasi claim dan pencabutan diintegrasikan dengan guard Laravel. |
| Browser | JWT di cookie HttpOnly, host-only, SameSite=Lax, Secure di HTTPS | Sesuai alur form Blade. Proteksi CSRF, session pesan formulir, dan redirect tetap digunakan. |
| Durasi akses | 120 menit secara default, dapat dikonfigurasi | Setelah habis pengguna login kembali. Logout mencabut sesi saat ini. Reset sandi/nonaktif mencabut semua sesi akun. |
| Role terbaru | Dibaca dari database pada setiap request terautentikasi | Perubahan izin dan status akun langsung memengaruhi request berikutnya. |
| Dashboard | `/staf` memilih view admin atau petugas | Admin mendapat ringkasan audit dan akses pengaturan. Petugas mendapat fokus layanan dan tindak lanjut. |
| CRUD penghapusan | Pengarsipan untuk entitas domain dan penonaktifan untuk staf | Mempertahankan histori dan identitas unik sesuai PRD. |
| Waktu | Timestamp UTC, tanggal bisnis Asia/Jakarta | Jatuh tempo dan masa berlaku inklusif mengikuti kalender perpustakaan. |
| Deployment | Subdomain seperti `pbkk.namakamu.me`, pilihan awal VPS Oracle Always Free | Mendukung SQLite persisten. Nama domain contoh perlu diganti dengan domain yang berhasil diklaim. Ketersediaan promo diverifikasi kembali saat provisioning. |

Keputusan ini menjadi dasar pengerjaan yang dapat direview. Nilai masa berlaku JWT, nama tabel, pemilihan cookie, dashboard terpisah, dan library JWT merupakan keputusan desain untuk memenuhi checklist pengguna. [Library JWT](https://github.com/googleapis/php-jwt), [Composer library JWT](https://github.com/googleapis/php-jwt/blob/main/composer.json), [Autentikasi Laravel](https://laravel.com/php/docs/13.x/authentication), [Proteksi CSRF](https://laravel.com/php/docs/13.x/csrf).

## 3. Tahap 0 — Fondasi dan pengamanan data pengembangan

1. Catat branch, status kerja, hasil test, route, schema, dan versi dependensi sebagai baseline.
2. Cadangkan SQLite pengembangan yang sudah ada sebelum menjalankan migrasi tambahan. Gunakan database pengujian terpisah untuk pengujian destruktif.
3. Tetapkan nama fisik tabel seperti ERD dan konvensi serialisasi UTC/date WIB. Buat pemetaan atribut logis staf ke `users.name` dan `users.password`.
4. Susun factory serta seeder dataset acuan PRD dan fixture untuk boundary date, data arsip, blokir, dan data nol awal.
5. Tetapkan matriks izin sebagai sumber untuk policy server, navigasi, dan pengujian akses.

Hasil tahap ini adalah baseline yang bisa dibandingkan, strategi migrasi data yang jelas, dan fixture penerimaan. Dependensi tahap ini berlaku bagi seluruh tahap berikutnya.

## 4. Tahap 1 — Schema, model, dan constraint

1. Buat migrasi tambahan berurutan untuk `roles`, perluasan `users`, `sesi_jwt`, `kategori`, `judul`, `eksemplar`, `anggota`, `pinjaman`, `kebijakan_sirkulasi`, `audit`, dan `permintaan_sirkulasi`.
2. Perluasan `users` dilakukan bertahap. Tambahkan atribut baru, backfill identitas pengguna lama yang unik dan role Petugas, kemudian terapkan NOT NULL/unique/FK. Role admin awal ditetapkan secara eksplisit melalui bootstrap. Email bawaan menjadi opsional. Uji database baru dan database yang telah memiliki user/session.
3. Terapkan PK, FK pembatasan penghapusan, unique normalisasi, check nilai status, check metadata pengembalian, singleton kebijakan, dan partial unique index pinjaman aktif.
4. Tambahkan indeks query sesuai ERD. Aktifkan foreign key SQLite dan verifikasi konfigurasi transaksi write serta busy timeout.
5. Buat model Eloquent dengan relasi kategori→judul→eksemplar→pinjaman, anggota→pinjaman, dua staf pelaksana, role, sesi JWT, kebijakan, dan audit. Terapkan casts dan fillable sesuai atribut yang diizinkan.
6. Seed role dan kebijakan awal 3 eksemplar/7 hari. Bootstrap admin menggunakan kredensial yang diberikan melalui konfigurasi/command dan password hash. Seeder demo terpisah menyediakan akun serta dataset yang terdokumentasi.
7. Uji migrasi dari kosong, upgrade schema lama, relasi, duplikasi, nullability, dan pembacaan histori arsip.

Kondisi selesai adalah schema nyata sesuai ERD dan invariant database menolak data tidak valid. Dasar PRD bagian 7 dan 10, AUTH-01, CAT-01–04, ANG-01–02, SIR-03–04.

## 5. Tahap 2 — Authentication JWT, role, dan authorization

1. Tambahkan library JWT yang kompatibel dan konfigurasi secret/issuer/audience/TTL melalui environment. Periksa dependency resolution dan security advisory saat implementasi.
2. Ganti login demo dengan query username ternormalisasi, pemeriksaan akun aktif, dan verifikasi hash password. Pertahankan throttle login dan pesan kegagalan yang sesuai.
3. Implementasikan guard JWT yang memasang user Laravel dari hasil verifikasi. Middleware staf memakai guard tersebut. Hapus ketergantungan identitas pada `akun_demo` setelah semua pemanggil beralih.
4. Login membuat sesi JWT dan token dengan claim sesuai ERD. Cegah penerbitan token yang lolos bersamaan dengan nonaktif/reset sandi melalui transaksi akun.
5. Logout mencabut `jti` sesi saat ini, membersihkan cookie, dan meregenerasi state CSRF. Nonaktif/reset mencabut semua sesi. Token kadaluwarsa, palsu, salah issuer/audience, atau dicabut ditolak oleh server.
6. Implementasikan policy atau middleware Admin/Petugas untuk setiap route. POST/PUT/PATCH mendapat pemeriksaan izin yang sama dengan halaman GET. Mutasi sensitif memeriksa ulang izin di dalam transaksi.
7. Kelola staf melalui controller admin. Buat akun, reset sandi, aktif/nonaktif, dan bila disediakan perubahan role. Semua perubahan dicatat dalam audit tanpa password atau token. Serialisasi operasi untuk melindungi admin aktif terakhir, termasuk ketika dua admin bertindak bersamaan.
8. Uji password salah, role palsu dari form, JWT yang dimodifikasi, token kedaluwarsa/dicabut, seluruh sesi setelah reset/nonaktif, logout, CSRF, serta akses URL langsung oleh role yang salah.

Kondisi selesai adalah login nyata dan izin server yang dapat dibuktikan dengan dua akun serta request langsung. Dasar AUTH-01–02, PRD bagian 4/11, dan checklist JWT pengguna.

## 6. Tahap 3 — CRUD koleksi dan anggota

1. Pindahkan handler koleksi/anggota dari closure ke controller dengan Form Request. Pertahankan kontrak route, filter, dialog, dan error bag yang dipakai Blade.
2. Kategori mendukung tambah, baca, ubah, dan arsip. Normalisasi trim/kapitalisasi dengan unique database. Arsip ditolak selama masih memiliki judul aktif.
3. Judul mendukung atribut wajib/opsional sesuai CAT-02, kategori aktif, ISBN kosong, peringatan ISBN duplikat, dan penyimpanan setelah konfirmasi eksplisit. Kategori arsip menolak judul aktif baru.
4. Eksemplar mendukung kode teks unik dan tetap, judul aktif, lokasi rak wajib, serta perubahan kondisi yang diizinkan. Kode unik tetap berlaku pada data arsip. Eksemplar dipinjam menolak kondisi langsung dan arsip. Judul diarsipkan setelah seluruh eksemplarnya diarsipkan.
5. Anggota mendukung nomor teks unik/tetap, nama, masa berlaku, kontak opsional, pencarian sebagian nama/nomor, dan detail histori. Implementasikan blokir/buka blokir dengan alasan dan arsip setelah semua pinjaman ditutup.
6. Semua aksi arsip dibatasi admin dan memiliki konfirmasi. Perubahan administratif menulis audit dalam transaksi yang sama. Tanggal berlaku inklusif dan prioritas status mengikuti PRD.
7. Uji persistensi melalui request baru, sesi petugas kedua, dan proses aplikasi baru. Uji nol awal, duplikasi setelah arsip, validasi server lewat request langsung, dan hubungan historis setelah arsip.

Kondisi selesai adalah CRUD berfungsi end-to-end dari form sampai database. Dasar CAT-01–04, ANG-01–02, UAT-01–03/07/10.

## 7. Tahap 4 — Kebijakan dan sirkulasi atomik

1. Simpan perubahan durasi/batas oleh admin ke singleton kebijakan. Catat audit dan terapkan nilai baru hanya pada checkout berikutnya.
2. Implementasikan service checkout. Dalam transaksi write SQLite, baca ulang akun, anggota, kebijakan, dan eksemplar. Validasi arsip/blokir/kedaluwarsa, keterlambatan aktif, jumlah pinjaman, judul/kategori aktif, serta status salinan.
3. Simpan pinjaman, pelaksana dan timestamp UTC, jatuh tempo lokal, status eksemplar, dan hasil idempotensi secara atomik. Setelah berhasil, pertahankan anggota terpilih dan arahkan fokus kembali ke kode eksemplar.
4. Implementasikan check-in. Cari pinjaman aktif dengan kode eksemplar, lalu simpan waktu/petugas/kondisi/catatan dan status salinan dalam transaksi yang sama. Anggota nonaktif tetap dapat mengembalikan. Rusak memerlukan catatan.
5. Implementasikan UUID permintaan yang bertahan saat retry, pemeriksaan fingerprint payload, hasil awal persisten, dan penolakan identitas yang digunakan ulang dengan isi berbeda. Retry valid tidak menghasilkan efek ganda.
6. Tangani konflik unique/lock/busy melalui rollback, retry terbatas transaksi penuh, dan respons yang menyertakan status terbaru. Simpan respons sukses hanya setelah commit berhasil. Dua petugas dengan UUID berbeda tetap dilindungi transaksi dan constraint.
7. Uji batas anggota, persaingan eksemplar, blokir bersamaan checkout, pengarsipan bersamaan transaksi, kegagalan setelah insert sebelum status berubah, pengembalian ganda, retry jaringan, dan perubahan kebijakan.

Kondisi selesai adalah pinjaman dan status selalu konsisten pada kegagalan atau konkurensi. Dasar SIR-01–04, PRD bagian 7/10, UAT-03–11/14.

## 8. Tahap 5 — Katalog dan dashboard per role

1. Ganti akses `DataContoh` pada katalog dengan query database. Tampilkan judul aktif yang memiliki minimal satu eksemplar belum diarsipkan. Ketersediaan hanya menghitung Tersedia.
2. Terapkan pencarian judul/penulis tanpa membedakan kapitalisasi, ISBN tanpa spasi/hubung, filter kategori+tersedia, pengurutan dengan ID sebagai pembeda akhir, serta paginasi 20. Perubahan filter kembali ke halaman pertama.
3. Detail publik memuat metadata koleksi dan rak yang memiliki salinan tersedia. Batasi atribut keluaran publik sesuai OPAC-02.
4. Controller dashboard membaca role dari akun. Dashboard Petugas menampilkan indikator LAP-01, tindakan pinjam/kembali, daftar terlambat, dan jatuh tempo. Dashboard Admin menampilkan indikator LAP-01, ringkasan audit terbaru, serta navigasi kebijakan/staf/audit.
5. Statistik menggunakan query yang sama definisinya dengan laporan. Navigasi dan tombol mengikuti policy. Admin tetap dapat menjalankan layanan petugas.
6. Uji dua tampilan dashboard, akses langsung, data sebelum/sesudah transaksi, keterpisahan data publik, kondisi kosong, dan waktu berjalan.

Kondisi selesai adalah role berbeda mendapat tampilan yang sesuai dan angka berubah setelah commit transaksi. Dasar OPAC-01–02, LAP-01, PRD bagian 4/8, checklist dashboard, UAT-01/13/15.

## 9. Tahap 6 — Laporan, CSV, dan tampilan audit

1. Bangun query laporan sirkulasi, terlambat aktif, dan judul terpopuler. Pinjam dihitung berdasarkan waktu pinjam, kembali berdasarkan waktu kembali, dan popularitas dikelompokkan per judul termasuk arsip.
2. Rentang tanggal inklusif WIB diterjemahkan ke interval UTC awal hari pertama sampai sebelum awal hari setelah tanggal akhir. Default adalah bulan kalender berjalan. Tanggal bernilai nol tetap ditampilkan di rekap.
3. Gunakan seluruh hasil filter untuk CSV, dengan urutan/kolom sesuai layar, UTF-8, perlindungan formula, serta kode/nomor teks lengkap. Tampilkan panduan impor kolom sebagai teks untuk mempertahankan nol awal.
4. Catat ekspor laporan berisi anggota dengan aktor, waktu, tipe/filter dan jumlah baris sesuai kebutuhan. Simpan metadata minimum dan batasi informasi kontak dalam log.
5. Hubungkan daftar audit ke tabel `audit` dengan filter jenis/aktor/objek/periode dan paginasi stabil. Tampilkan waktu WIB, aktor, tindakan, objek, ringkasan dan alasan/perubahan yang relevan. Batasi endpoint kepada admin.
6. Hubungkan ringkasan audit terbaru pada dashboard admin ke halaman audit lengkap. Catatan tercipta dari aksi aktual, termasuk kebijakan, akun, blokir/buka blokir, kondisi, arsip, dan ekspor.
7. Verifikasi layar dan CSV terhadap dataset PRD lintas November–Desember, histori arsip, tied ranking, nol awal, formula spreadsheet, serta izin akses audit.

Kondisi selesai adalah laporan dan CSV cocok dengan dataset serta admin dapat menelusuri perubahan aktual. Dasar LAP-02, AUD-01, PRD bagian 9/10, UAT-12/13, checklist penampilan audit.

## 10. Tahap 7 — UAT, operasional, dan deployment

1. Jalankan semua skenario berikut menggunakan test feature/integrasi dan pengujian manual UI yang relevan. Konkurensi memakai proses/koneksi database terpisah.

| UAT | Bukti penerimaan |
|---|---|
| UAT-01 | Satu judul, tiga salinan, checkout satu menghasilkan dua tersedia dan histori kode tepat. |
| UAT-02 | Kategori ternormalisasi duplikat dan kode eksemplar arsip duplikat ditolak. |
| UAT-03 | Pinjaman keempat ditolak saat batas tiga. |
| UAT-04 | Dua checkout anggota dengan satu slot tersisa menghasilkan satu sukses. |
| UAT-05 | Dua petugas meminjam eksemplar sama menghasilkan tepat satu pinjaman aktif. |
| UAT-06 | Respons hilang sesudah commit lalu retry mengembalikan hasil awal. |
| UAT-07 | Anggota blokir/kedaluwarsa/terlambat ditolak checkout dan tetap dapat check-in. |
| UAT-08 | Kembali pada jatuh tempo tepat waktu, lewat tengah malam WIB terlambat satu hari. |
| UAT-09 | Kembali rusak menyimpan catatan, status Rusak, dan retry tidak menambah pengembalian. |
| UAT-10 | Arsip saat dipinjam ditolak, arsip sesudah kembali berhasil, histori tetap terbaca. |
| UAT-11 | Kebijakan baru memengaruhi pinjaman baru dan mempertahankan jatuh tempo lama. |
| UAT-12 | Pinjam November/kembali Desember masuk periode kejadian yang tepat dan CSV sesuai. |
| UAT-13 | Petugas ditolak mengakses pengaturan admin, anonim ditolak laporan/detail anggota. |
| UAT-14 | Kegagalan di tengah checkout membatalkan pinjaman, status, dan hasil idempotensi bersama. |
| UAT-15 | Kapitalisasi, ISBN tanpa hubung, dan filter kategori+tersedia menghasilkan data tepat. |

2. Tambahkan pengujian checklist JWT yang belum tercakup UAT PRD, yaitu signature/claim palsu, expiry, pencabutan, perubahan role, CSRF, serta dashboard/log audit per role.
3. Uji validasi seluruh route tulis dan constraint database melalui jalur normal serta input langsung. Pastikan aksi gagal tidak menampilkan sukses atau meninggalkan perubahan parsial.
4. Jalankan uji keyboard, fokus pemindai, label/status teks, ponsel, loading, kosong, gagal, berhasil, dan konfirmasi arsip/kebijakan pada UI.
5. Siapkan log kegagalan dengan request ID, timestamp dan tipe aksi, tanpa password/token atau kontak. Cocokkan request ID UI dengan log operasional ketika transaksi gagal.
6. Siapkan backup SQLite harian yang konsisten melalui mekanisme backup SQLite, salinan off-server, dan satu pemulihan pada lingkungan terpisah. Verifikasi schema, row count, relasi, transaksi, serta waktu pemulihan. Target PRD RPO 24 jam dan RTO 4 jam.
7. Buat dataset kinerja 10.000 judul, 20.000 eksemplar, 50.000 pinjaman historis dan 10 sesi staf. Ukur P95 pencarian/transaksi pada staging dengan target ≤2 detik. Catat mesin, konfigurasi SQLite, sampel, beban, error dan hasil. Perbaiki indeks/query berdasarkan hasil.
8. Ukur minimal 20 layanan pinjam dan 20 kembali pada simulasi meja layanan. Target median ≤30 detik untuk pinjam dan ≤15 detik untuk kembali. Catat perangkat dan kondisi pilot.
9. Lengkapi README dengan setup database, seed akun, arsitektur backend, role/JWT, ERD, test, backup/restore, dan cara demo. Selaraskan dokumentasi dengan schema serta route aktual setelah implementasi selesai.
10. Pada deployment, verifikasi kembali eligibility domain Student Pack dan resource VPS gratis. Pakai Namecheap `.me` bila klaim berhasil, dengan A record subdomain ke VPS. Pilih resource Oracle berlabel Always Free, pasang PHP-FPM/web server, build Vite, storage persisten SQLite, dan HTTPS. Aktifkan backup dan periksa `/up`, login, CRUD, laporan, serta audit dari browser.
11. Jika Oracle tidak tersedia, evaluasi Heroku Student Pack dengan PostgreSQL. Perpindahan database menjadi langkah deployment tersendiri yang memerlukan migrasi, penyesuaian konkurensi, dan pengulangan pengujian. Azure telah dikecualikan oleh pengguna.
12. Catat keputusan institusi mengenai jenis layanan, jam operasional, retensi identitas/audit/ekspor, perangkat barcode, dan penanganan kehilangan sebelum pilot data sungguhan. Kebijakan layanan memperoleh persetujuan pemilik sesuai syarat rilis PRD.

Kondisi selesai adalah seluruh UAT lulus, bukti kinerja/pemulihan tersedia, serta aplikasi dapat didemokan melalui domain HTTPS dengan database persisten. Ketersediaan promo hosting dan keputusan institusi adalah dependensi eksternal yang diverifikasi pada tahap ini.

## 11. Pemetaan seluruh kebutuhan fungsional

| ID | Tahap utama | Bukti utama |
|---|---|---|
| AUTH-01 | 1–2 | Hash, sesi JWT, staf aktif/nonaktif, reset dan pencabutan sesi, admin terakhir. |
| AUTH-02 | 2 | Matriks izin diterapkan pada request GET dan mutasi. |
| CAT-01 | 1, 3 | Normalisasi kategori, unique constraint, CRUD dan arsip terkendali. |
| CAT-02 | 3 | Metadata wajib/opsional, kategori aktif, konfirmasi ISBN duplikat. |
| CAT-03 | 1, 3 | Kode teks tetap/unik, lokasi, relasi judul dan banyak salinan. |
| CAT-04 | 3–4 | State machine kondisi/arsip dan histori terpelihara. |
| ANG-01 | 1, 3 | CRUD anggota, identitas teks, pencarian dan histori. |
| ANG-02 | 3–4 | Blokir/alasan, masa berlaku, arsip dan check-in anggota nonaktif. |
| SIR-01 | 4 | Checkout atomik, validasi ulang, aktor dan jatuh tempo. |
| SIR-02 | 4 | Check-in atomik dengan kondisi dan catatan. |
| SIR-03 | 1, 4 | Partial unique index, koordinasi transaksi, idempotensi persisten. |
| SIR-04 | 1, 4 | Kebijakan persisten dan jatuh tempo historis tetap. |
| OPAC-01 | 5 | Query pencarian, ISBN, filter gabungan dan pagination. |
| OPAC-02 | 5 | Ketersediaan/rak aktual dengan atribut publik terbatas. |
| LAP-01 | 5 | Statistik database konsisten pada dua dashboard role. |
| LAP-02 | 6 | Periode WIB, agregasi, CSV seluruh hasil dan dataset acuan. |
| AUD-01 | 1–6 | Mutasi menulis audit, aktor pinjam/kembali, halaman audit admin. |

## 12. Roadmap P1 dan rilis lanjutan

Permintaan memenuhi PRD diterapkan sesuai tahapan rilis dalam bagian 5. Rilis MVP terlebih dahulu mencakup seluruh kriteria penerimaan dan checklist tambahan. Fitur setelah pilot mempunyai kebutuhan schema dan kebijakan berikut.

| Tahap PRD | Fitur | Rencana dan keputusan sebelum implementasi |
|---|---|---|
| P1 | Perpanjangan | Sepakati batas/kelayakan. Tambahkan histori perpanjangan dengan jatuh tempo sebelum/sesudah, aktor dan waktu. Uji konflik dan laporan. |
| P1 | Reservasi antrean | Sepakati tingkat judul/eksemplar, prioritas dan kedaluwarsa. Tambahkan reservasi serta aturan alokasi salinan. |
| P1 | Portal anggota | Sepakati identitas login dan lingkup akses sendiri. Tambahkan relasi identitas anggota dan aturan otorisasi portal. |
| P1 | Pengingat jatuh tempo | Sepakati kanal dan izin kontak. Tambahkan job terjadwal dan pencatatan pengiriman yang mencegah pesan ganda. |
| P1 | Kehilangan saat dipinjam | Sepakati penyelesaian tanggungan. Tambahkan event penyelesaian dan perubahan status pinjaman yang dapat diaudit. |
| P1 | Impor CSV | Sepakati format, aturan duplikasi dan preview. Tambahkan batch impor, laporan validasi, serta transaksi/retry yang konsisten. |
| Lanjutan | Denda dan pembayaran | Sepakati tarif, ledger, pembayaran, pembatalan dan rekonsiliasi sebelum schema keuangan dibuat. |
| Lanjutan | Banyak cabang | Tambahkan cabang, lokasi stok, kebijakan cabang, transfer dan cakupan izin. |
| Lanjutan | Buku digital | Sepakati hak akses, penyimpanan berkas, distribusi dan metadata digital. |
| Lanjutan | MARC | Sepakati mapping bibliografi, format impor/ekspor dan pengenal eksternal. |

ERD versi 3 mendefinisikan schema implementasi MVP dan checklist penilaian yang sudah jelas. ERD P1/lanjutan disusun ketika kebijakannya ditetapkan sesuai PRD.

## 13. Kriteria selesai dan bukti penilaian

- Migrasi dan seed dapat membentuk aplikasi dari database kosong, dengan akun admin/petugas yang dapat login menggunakan password benar.
- Inspeksi schema memperlihatkan FK, unique/check constraint, dan tabel sesuai ERD.
- JWT yang valid memberi akses sesuai role. Token dicabut/nonaktif/kedaluwarsa ditolak server.
- Dashboard admin/petugas, CRUD, validasi, laporan, dan audit memakai data aktual dari database.
- Perubahan bertahan lintas request, sesi, dan restart. Histori tetap ada sesudah arsip.
- UAT-01 sampai UAT-15 serta pengujian tambahan checklist JWT/dashboard/audit lulus.
- Hasil dataset laporan, performa staging, simulasi layanan, dan backup/restore terdokumentasi.
- Demo mencakup browser dua role, satu permintaan terlarang, satu validasi gagal, checkout/check-in, perubahan database, CSV, serta audit atas aksi tersebut.
- Catatan keputusan pilot dan status domain/hosting dapat diperiksa saat rilis.

Urutan implementasi adalah tahap 0 → 1 → 2 → 3 → 4 → 5 → 6 → 7. Audit dan test terkait ditambahkan bersama fitur masing-masing agar penyimpangan diketahui sebelum integrasi akhir.

## 14. Integrasi origin yang disetujui

Pengguna menyetujui struktur folder dan UI origin dengan backend/schema lokal tetap dipertahankan. Implementasi integrasi dilakukan pada branch `codex/integrasi-origin-backend`; commit origin `a102934` dan implementasi lokal `4828745` menjadi kedua induk merge.

1. Pindahkan seluruh aplikasi, termasuk controller, Form Request, service, command, migrasi, test, fixture dan script baru, ke `01_SOURCE_CODE/aplikasi-web/`. Selesaikan konflik lokasi secara eksplisit dan pertahankan penghapusan login/data demo lama.
2. Pertahankan pembaruan tabel mobile dan header dari origin. Gabungkan dengan dashboard per role, validasi dan filter audit database lokal.
3. Cadangkan serta pindahkan `.env`, SQLite dan storage privat yang tidak ikut Git; perbarui path bila diperlukan dan bersihkan cache setelah pemindahan.
4. Gunakan `02_DATABASE/` untuk SQL dan ERD fisik yang sesuai migrasi. Pertahankan direktori pengumpulan `03_DOKUMENTASI/`, `04_LAPORAN/`, `05_VIDEO_DEMO/` dari origin. PRD dan dokumen teknis berada pada `03_DOKUMENTASI/`.
5. Pisahkan izin blokir dan arsip dalam use case; jelaskan validasi ulang, idempotensi dan commit/rollback pada activity diagram. Sertakan source diagram agar pembaruan dapat direproduksi.
6. Sesuaikan README, link dokumen, web root Caddy, cron dan langkah deployment dengan direktori baru. Lengkapi status dan bukti verifikasi yang sebelumnya belum tersedia.
7. Jalankan kembali suite backend, build frontend, verifikasi ekspor/import SQL, restore drill, benchmark terisolasi dan pemeriksaan browser mobile dari direktori baru. Pastikan tidak ada secret atau database runtime yang masuk commit.

Integrasi repository dapat dinyatakan selesai setelah butir ini terbukti pada [verifikasi](VERIFIKASI.md). Syarat rilis publik/pilot pada tahap 7 tetap dicatat terpisah karena domain/VPS dan perangkat/keputusan institusi belum tersedia. Laporan akhir dan video perkuliahan berada di direktori pengumpulan sebagai tempat tujuan; tidak dinyatakan telah dibuat oleh integrasi ini.
