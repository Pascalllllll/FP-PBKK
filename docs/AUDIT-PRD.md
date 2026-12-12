# Audit kesesuaian PRD Ruang Pustaka

> Audit ini merekam baseline **sebelum implementasi backend** dan dipertahankan sebagai pembanding. Temuan di bawah bukan status source code terbaru. Lihat [status implementasi](STATUS-IMPLEMENTASI.md), [ERD aktual](ERD.md), dan [verifikasi PRD/UAT](VERIFIKASI.md).

Tanggal pemeriksaan 12 Desember 2026. Acuan [PRD versi 1.0](../PRD-Ruang-Pustaka.md). Pemeriksaan mencakup source code, schema SQLite lokal secara read-only, test bawaan, dan request aplikasi melalui Laravel HTTP testing.

## Kesimpulan

MVP belum memenuhi PRD, terutama persistensi data, autentikasi, integritas transaksi, dan audit. Backend HTTP Laravel sudah menjalankan routing, validasi input, pembatasan login, middleware peran, rendering Blade, dan ekspor CSV. Data operasional perpustakaan masih dibentuk dari array dalam `App\Support\DataContoh`.

Aksi tulis mengirim pesan berhasil tanpa menyimpan data koleksi, anggota, transaksi, kebijakan, atau staf. Penilaian kelengkapan backend dan database belum dapat dinyatakan lulus. ERD implementasi domain belum tersedia pada saat audit. [ERD usulan](ERD.md) mendefinisikan target implementasi berikutnya.

## Bukti utama

| Prioritas | Temuan | Bukti source code | Dampak PRD |
|---|---|---|---|
| Kritis | Login hanya memvalidasi keberadaan input kata sandi. Nilainya tidak diverifikasi terhadap hash. | `routes/web.php`, route POST `masuk`, mulai baris 177. `DataContoh::akunStaf()` berisi akun statis. | AUTH-01 dan keamanan akses belum terpenuhi. |
| Kritis | Checkout memeriksa data contoh lalu mengirim redirect dan pesan berhasil. Pinjaman dan status eksemplar tidak ditulis. | `routes/web.php`, POST `peminjaman`, mulai baris 250. | SIR-01 dan integritas transaksi belum terpenuhi. |
| Kritis | Check-in mengirim pesan status baru tanpa menutup pinjaman atau memperbarui eksemplar. | `routes/web.php`, POST `pengembalian`, mulai baris 319. | SIR-02 belum terpenuhi. |
| Kritis | SQLite hanya berisi tabel infrastruktur Laravel. | `database/migrations/` dan pemeriksaan `sqlite_master`. | Model data PRD bagian 10 belum terimplementasi. |
| Tinggi | CRUD, blokir, arsip, kebijakan, reset sandi, dan status staf menghasilkan pesan tanpa persistensi. | Handler tulis pada `routes/web.php`. | CAT, ANG, AUTH-01, SIR-04, dan AUD-01 belum selesai. |
| Tinggi | Idempotensi hanya menyimpan 50 UUID terakhir di session, tanpa fingerprint payload dan hasil asli. | `$sudahDiproses` dan `$tandaiDiproses` pada `routes/web.php`, mulai baris 71. | UUID yang sama dengan eksemplar berbeda diterima sebagai sukses sebelumnya. Ketahanan retry dan konkurensi belum terpenuhi. |
| Tinggi | Tidak ada transaksi database, penguncian, atau unique index pinjaman aktif. | Pencarian pada `app/`, `routes/`, dan migrasi. | SIR-03, UAT-04/05/14 belum dapat dipenuhi. |
| Tinggi | Tanggal operasional selalu 10 Desember 2026 pukul 12.30 WIB. | `DataContoh::hariIni()`, baris 13. | Masa berlaku, keterlambatan, jatuh tempo, dan laporan harian tidak mengikuti waktu berjalan. |
| Tinggi | Audit dan metadata pelaksana berasal dari data contoh. Ekspor tidak menulis audit baru. | `DataContoh::audit()`, `DataContoh::pinjaman()`, GET `laporan/{jenis}.csv`. | AUD-01 dan pencatatan eksportir belum terpenuhi. |
| Sedang | Test bawaan hanya memeriksa halaman utama HTTP 200 dan nilai `true`. | `tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php`. | Kelulusan test bawaan belum membuktikan UAT PRD. |

## Schema yang benar-benar tersedia

Tabel aplikasi yang ditemukan pada SQLite lokal adalah `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, dan `migrations`. SQLite juga memiliki tabel internal `sqlite_sequence`.

Tabel `users` memiliki atribut bawaan Laravel. Belum ada atribut identitas login staf, peran, dan status aktif yang dipakai sistem. Middleware mengambil identitas dari session `akun_demo` dan mencocokkannya dengan array akun. Relasi domain kategori, judul, eksemplar, anggota, dan pinjaman belum tersimpan sebagai foreign key.

## Pemetaan kebutuhan fungsional

Status parsial berarti ada sebagian perilaku server atau perhitungan yang sesuai, dengan dependensi database atau verifikasi penerimaan yang masih kurang.

| ID | Status | Hasil pemeriksaan |
|---|---|---|
| AUTH-01 | Belum memenuhi | Akun aktif/nonaktif diperiksa dari array. Login menerima sembarang sandi. Pembuatan akun, reset sandi, penonaktifan, dan pencabutan sesi belum persisten. Guard admin terakhir ada sebagai pemeriksaan array. |
| AUTH-02 | Parsial | Middleware melindungi route staf dan admin. Akses petugas ke GET/POST kebijakan menghasilkan 403. Akses anonim ke laporan/detail anggota diarahkan ke login. Identitas login masih memakai autentikasi demo. |
| CAT-01 | Parsial | Normalisasi dan pemeriksaan duplikasi kategori contoh tersedia. Tambah, ubah, dan arsip kategori tidak disimpan. Unique constraint belum ada. |
| CAT-02 | Parsial | Validasi judul, penulis, kategori aktif, ISBN opsional, dan konfirmasi ISBN duplikat tersedia. Data judul baru/perubahan tidak disimpan. |
| CAT-03 | Parsial | Validasi kode teks dan pencarian salinan tersedia. Penambahan eksemplar tidak disimpan. Unique constraint sepanjang umur sistem belum ada. |
| CAT-04 | Parsial | Guard kondisi dan arsip saat dipinjam tersedia terhadap array. Perubahan kondisi/arsip dan alasan belum disimpan atau diaudit. |
| ANG-01 | Parsial | Form, pencarian nomor/nama, status, dan riwayat tersedia pada data contoh. Pembuatan dan perubahan anggota tidak disimpan. |
| ANG-02 | Parsial | Perhitungan prioritas status dan aturan kelayakan memakai data contoh. Blokir, pembukaan blokir, masa berlaku baru, dan pengarsipan tidak disimpan. |
| SIR-01 | Belum memenuhi | Pratinjau dan validasi ulang ada. Checkout tidak membuat pinjaman, mencatat aktor, atau mengubah status database. |
| SIR-02 | Belum memenuhi | Validasi kondisi rusak dan catatan ada. Pengembalian tidak menutup pinjaman atau memperbarui kondisi database. |
| SIR-03 | Belum memenuhi | UUID di session belum memiliki payload fingerprint atau hasil asli. Transaksi atomik, penguncian, dan constraint satu pinjaman aktif belum ada. |
| SIR-04 | Belum memenuhi | Form memvalidasi kebijakan dan menampilkan pesan tersimpan, tetapi nilai tetap tiga eksemplar dan tujuh hari. |
| OPAC-01 | Parsial | Pencarian tanpa membedakan kapitalisasi, normalisasi ISBN, filter gabungan, dan paginasi 20 tersedia atas data contoh. Belum membaca katalog persisten. |
| OPAC-02 | Parsial | Jumlah tersedia dan rak dihitung dari data contoh. Pembaruan setelah transaksi sungguhan belum terjadi. Detail publik perlu diverifikasi kembali sesudah integrasi model. |
| LAP-01 | Parsial | Formula dashboard ada terhadap data contoh. Angka tidak berubah setelah aksi tulis dan waktu hari ini dibekukan. |
| LAP-02 | Parsial | Tiga laporan, filter, ekspor UTF-8 BOM, dan perlindungan formula dasar tersedia. Dataset masih contoh, ekspor tidak diaudit, dan hasil belum diuji terhadap transaksi database acuan. Default periode berakhir pada hari contoh saat ini, sementara PRD menyebut bulan kalender berjalan. |
| AUD-01 | Belum memenuhi | Daftar audit hardcoded. Aksi aktual belum menulis aktor, waktu, objek, alasan, dan perubahan ke database. |

## Hasil verifikasi runtime

Probe sementara menggunakan session dan cache array sehingga aksi audit tidak menulis database operasional. Probe dijalankan melalui PHPUnit dan dihapus otomatis setelah pemeriksaan.

| Probe | Hasil yang teramati |
|---|---|
| Login `admin` dengan kata sandi acak | Session `akun_demo=admin` terbentuk. |
| Tambah kategori valid | Pesan berhasil tampil, kategori tetap tidak ditemukan. |
| Checkout anggota layak dan eksemplar tersedia | Pesan berhasil tampil. Jumlah pinjaman tetap 221 dan eksemplar tetap Tersedia. |
| Gunakan UUID checkout yang sama dengan eksemplar berbeda | Diterima sebagai peminjaman yang sudah tersimpan. |
| Kembalikan eksemplar yang memiliki pinjaman aktif | Pesan berhasil tampil, pinjaman tetap aktif. |
| Ubah batas menjadi 2 dan durasi menjadi 5 hari | Pesan berhasil tampil, nilai tetap 3 dan 7. |
| Petugas mengakses GET dan POST kebijakan admin | HTTP 403. |
| Anonim mengakses laporan dan detail anggota | Redirect ke halaman masuk. |

Dua test bawaan lulus dengan dua assertion. Satu probe audit sementara lulus dengan 18 assertion yang mengonfirmasi perilaku pada tabel di atas. Kelulusan probe tersebut merupakan reproduksi temuan audit. UAT-01 sampai UAT-15 belum dijalankan lengkap sebagai pengujian penerimaan.

Pembacaan schema dilakukan read-only. Probe awal melalui harness langsung menghasilkan output observasi, lalu gagal pada teardown PHPUnit. Verifikasi diulang dengan runner PHPUnit resmi dan berhasil.

## Kebutuhan nonfungsional dan syarat rilis

| Aspek PRD | Status hasil audit |
|---|---|
| Kinerja P95, dataset 10.000 judul/20.000 eksemplar/50.000 pinjaman dan 10 sesi | Belum diverifikasi. Filter dan agregasi saat ini bekerja atas collection di memori. |
| Hash sandi dan sesi yang dapat dicabut | Belum memenuhi untuk alur login aktual. Model User bawaan memiliki cast hash, tetapi alur demo tidak memakainya. |
| HTTPS lingkungan bersama | Belum diverifikasi pada deployment. |
| Akses keyboard, fokus, label, dan tampilan ponsel | Memerlukan pengujian UI tersendiri. Audit ini berfokus pada backend/database. |
| Backup harian dan satu uji pemulihan | Implementasi dan bukti uji belum ditemukan di repo. |
| Log kegagalan dengan request ID, waktu, tipe aksi | Belum ditemukan integrasi aplikasi yang memenuhi seluruh metadata tersebut. |
| Retensi dan persetujuan institusi | Memerlukan keputusan pemilik perpustakaan sebagaimana PRD. |
| Semua UAT lulus | Belum tercapai. Persistensi dan autentikasi menjadi penghalang utama. |

## Backend yang perlu diwujudkan secara eksplisit

Alur target adalah route → middleware autentikasi/peran → controller → validasi request → service transaksi/model Eloquent → database. Blade membaca hasil controller. Komponen berikut adalah rancangan implementasi.

| Komponen | Tanggung jawab |
|---|---|
| Controller autentikasi dan staf | Login berbasis hash, logout, reset sandi, status akun, pencabutan sesi, guard admin terakhir. |
| Controller kategori, judul, eksemplar, anggota | CRUD persisten, normalisasi identitas, guard arsip, alasan perubahan. |
| Service sirkulasi | Checkout/check-in atomik, aturan anggota, status eksemplar, perhitungan tanggal WIB, aktor UTC, idempotensi persisten. |
| Model Eloquent dan relasi | Pemetaan tabel pada ERD, casts tanggal, relasi historis termasuk entitas arsip. |
| Middleware/policy peran | Autentikasi dan otorisasi setiap endpoint, pemeriksaan status akun pada setiap request. |
| Query laporan | Filter database, agregasi periode, ketersediaan dari eksemplar, hasil CSV yang sama dengan layar. |
| Pencatatan audit | Event administratif dan ekspor dengan aktor, objek, perubahan, alasan, waktu, dan request ID. |
| Migrasi dan seeder | Schema dengan PK/FK/unique/check/index, akun awal dengan hash, dataset penerimaan PRD. |

## Urutan pengerjaan agar siap dinilai

1. Implementasikan schema [ERD](ERD.md), model, relasi, constraint, dan seed dataset acuan.
2. Ganti login demo dengan autentikasi staf, hash sandi, peran, dan pencabutan sesi.
3. Hubungkan semua operasi koleksi dan anggota ke database, termasuk arsip dan audit.
4. Implementasikan sirkulasi atomik, idempotensi, dan pengendalian konkurensi.
5. Hubungkan katalog, dashboard, laporan, dan CSV ke data persisten serta waktu aktual.
6. Jalankan UAT-01 sampai UAT-15, pengujian konkurensi dari koneksi terpisah, kegagalan di tengah transaksi, dan pengujian batas hari WIB.
7. Siapkan demonstrasi migrasi dari database kosong, inspeksi relasi dan constraint, transaksi dari dua sesi, serta backup/restore dan bukti uji staging.

Audit ini menyediakan penilaian dan rancangan ERD. Perubahan implementasi fitur backend belum dilakukan dalam pekerjaan audit ini.
