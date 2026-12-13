# ERD implementasi backend Ruang Pustaka

Versi 3, 12 Desember 2026. Diagram berikut menggambarkan schema SQLite yang sudah diwujudkan oleh migrasi `2026_12_12_000001` sampai `000003`, model Eloquent, dan service backend. Acuan: [PRD](../PRD-Ruang-Pustaka.md), [audit baseline](AUDIT-PRD.md), serta checklist role, JWT, authorization, dashboard, audit, CRUD dan validasi. [Bukti pengujian](VERIFIKASI.md) mencakup migrasi database baru/lama, FK, constraint, konkurensi dan pemulihan.

## Entitas dan kardinalitas

Versi fisik tersedia sebagai [SVG](../../02_DATABASE/ERD.svg) dan [PNG](../../02_DATABASE/ERD.png), dibangkitkan dari introspeksi migrasi aktual. [database.sql](../../02_DATABASE/database.sql) menyertakan seluruh DDL, indeks dan trigger tanpa data akun/anggota lokal. Diagram Mermaid di bawah memakai label entitas logis; pemetaan nama fisiknya dijelaskan setelah diagram.

```mermaid
erDiagram
    ROLE ||--o{ AKUN_STAF : menetapkan_izin
    AKUN_STAF ||--o{ SESI_JWT : memiliki
    AKUN_STAF ||--o{ PINJAMAN : melayani_peminjaman
    AKUN_STAF |o--o{ PINJAMAN : menerima_pengembalian
    AKUN_STAF ||--o{ AUDIT : melakukan
    AKUN_STAF ||--o| KEBIJAKAN_SIRKULASI : terakhir_mengubah
    AKUN_STAF ||--o{ PERMINTAAN_SIRKULASI : mengirim
    KATEGORI ||--o{ JUDUL : mengelompokkan
    JUDUL ||--o{ EKSEMPLAR : memiliki
    ANGGOTA ||--o{ PINJAMAN : meminjam
    EKSEMPLAR ||--o{ PINJAMAN : riwayat
    PINJAMAN |o--o{ PERMINTAAN_SIRKULASI : hasil

    ROLE {
        bigint id PK
        string kode UK
        string nama
    }
    AKUN_STAF {
        bigint id PK
        bigint role_id FK
        string nama
        string nama_pengguna
        string nama_pengguna_normal UK
        string password_hash
        boolean aktif
        datetime terakhir_masuk_utc
        datetime created_at
        datetime updated_at
    }
    SESI_JWT {
        uuid jti PK
        bigint akun_staf_id FK
        datetime diterbitkan_pada_utc
        datetime kedaluwarsa_pada_utc
        datetime dicabut_pada_utc
    }
    KATEGORI {
        bigint id PK
        string nama
        string nama_normal UK
        datetime diarsipkan_pada_utc
        string alasan_arsip
        datetime created_at
        datetime updated_at
    }
    JUDUL {
        bigint id PK
        bigint kategori_id FK
        string slug UK
        string judul
        string penulis
        string isbn
        string isbn_normal
        string edisi
        string penerbit
        integer tahun
        text deskripsi
        text teks_pencarian
        datetime diarsipkan_pada_utc
        string alasan_arsip
        datetime created_at
        datetime updated_at
    }
    EKSEMPLAR {
        bigint id PK
        bigint judul_id FK
        string kode
        string kode_normal UK
        string lokasi_rak
        string status
        text catatan_kondisi
        datetime diarsipkan_pada_utc
        string alasan_arsip
        datetime created_at
        datetime updated_at
    }
    ANGGOTA {
        bigint id PK
        string nomor
        string nomor_normal UK
        string nama
        string email
        string telepon
        string nama_pencarian
        date berlaku_sampai
        datetime diblokir_pada_utc
        string alasan_blokir
        datetime diarsipkan_pada_utc
        string alasan_arsip
        datetime created_at
        datetime updated_at
    }
    PINJAMAN {
        bigint id PK
        bigint anggota_id FK
        bigint eksemplar_id FK
        bigint petugas_pinjam_id FK
        datetime dipinjam_pada_utc
        date jatuh_tempo
        datetime dikembalikan_pada_utc
        bigint petugas_kembali_id FK
        string kondisi_kembali
        text catatan_kembali
        datetime created_at
        datetime updated_at
    }
    KEBIJAKAN_SIRKULASI {
        integer id PK
        integer durasi_hari
        integer batas_pinjaman_aktif
        bigint diubah_oleh_id FK
        datetime diubah_pada_utc
    }
    AUDIT {
        bigint id PK
        bigint aktor_id FK
        string jenis_aksi
        string objek_tipe
        string objek_id
        json sebelum
        json sesudah
        text alasan
        uuid request_id
        datetime terjadi_pada_utc
    }
    PERMINTAAN_SIRKULASI {
        uuid id PK
        bigint aktor_id FK
        string jenis_aksi
        string payload_hash
        bigint pinjaman_id FK
        integer http_status
        json hasil
        datetime created_at
    }
```

`||` berarti tepat satu, `o|`/`|o` berarti nol atau satu, dan `o{` berarti nol atau banyak. Petugas penerima kosong selama pinjaman aktif. Setiap pinjaman mempunyai satu petugas peminjaman. Permintaan yang sukses mengacu pada satu pinjaman, sedangkan permintaan yang hasilnya gagal dapat memiliki `pinjaman_id` kosong. Satu pinjaman dapat menjadi hasil permintaan checkout dan check-in yang berbeda.

`AKUN_STAF` diwujudkan dengan memperluas tabel `users` dan model `User` yang tersedia. Atribut logis `nama` dan `password_hash` dipetakan ke kolom Laravel `name` dan `password`. Kolom `email` bawaan tetap dipertahankan untuk data lama dan dibuat opsional karena identitas login staf menggunakan nama pengguna. Anggota mempunyai tabel tersendiri.

| Entitas diagram | Tabel fisik | Relasi utama |
|---|---|---|
| ROLE | `roles` | `users.role_id → roles.id` |
| AKUN_STAF | `users` | Satu staf memiliki tepat satu role |
| SESI_JWT | `sesi_jwt` | `akun_staf_id → users.id` |
| KATEGORI | `kategori` | Induk judul |
| JUDUL | `judul` | `kategori_id → kategori.id` |
| EKSEMPLAR | `eksemplar` | `judul_id → judul.id` |
| ANGGOTA | `anggota` | Induk peminjaman anggota |
| PINJAMAN | `pinjaman` | FK anggota, eksemplar, dan dua pelaksana |
| KEBIJAKAN_SIRKULASI | `kebijakan_sirkulasi` | `diubah_oleh_id → users.id` |
| AUDIT | `audit` | `aktor_id → users.id` |
| PERMINTAAN_SIRKULASI | `permintaan_sirkulasi` | FK aktor dan hasil pinjaman |

`AUDIT.objek_tipe/objek_id` adalah referensi polimorfik yang diverifikasi aplikasi. Keduanya tidak memiliki foreign key SQL ke beberapa tabel sekaligus. `AUDIT.request_id` adalah ID korelasi request HTTP. `PERMINTAAN_SIRKULASI.id` adalah kunci idempotensi yang dipertahankan ketika upaya simpan dikirim ulang. Retry memperoleh request ID baru dan memakai kunci idempotensi awal.

Tipe `json` pada diagram disimpan sebagai TEXT JSON dan di-cast oleh Eloquent; UUID disimpan sebagai VARCHAR(36). ID bigint diagram memakai INTEGER PRIMARY KEY SQLite. Tabel infrastruktur Laravel (`sessions`, `cache`, `jobs`, dan lainnya), serta kolom bawaan `users` seperti email/remember_token tidak ditampilkan untuk menjaga fokus relasi domain. Key sesi CSRF Laravel berbeda dari sesi identitas JWT.

## Role, JWT, dan pencabutan akses

`roles` berisi `admin` dan `petugas`, dengan kode unik yang dibatasi ke dua nilai tersebut. Pengunjung membaca katalog melalui endpoint publik. Pengaturan izin mengikuti PRD bagian 4 dan AUTH-02. Dashboard memakai satu endpoint masuk `/staf` yang memilih tampilan admin atau petugas dari role database. Admin mendapat ringkasan audit terbaru dan akses ke daftar audit lengkap. Dashboard dihitung dari query domain sehingga desainnya tidak memerlukan tabel dashboard.

Setiap login sukses membuat satu `sesi_jwt` dan JWT bertanda tangan dengan claim `sub`, `jti`, `iat`, `nbf`, `exp`, `iss`, dan `aud`. Claim identitas memuat ID staf. Middleware memverifikasi tanda tangan, algoritma yang diizinkan, claim waktu, issuer/audience, kecocokan `jti` dengan staf, masa berlaku sesi, pencabutan, dan status aktif akun. Otorisasi membaca role terbaru dari database pada setiap request.

Logout mengisi `dicabut_pada_utc` pada sesi saat ini. Reset sandi dan penonaktifan akun mencabut seluruh sesi staf tersebut dalam transaksi yang sama dengan perubahan akun. Login, penonaktifan, dan reset sandi dikoordinasikan melalui transaksi agar token baru tidak lolos saat pencabutan sedang berjalan. Endpoint mutasi sensitif memeriksa ulang akun dan role dalam transaksi sebelum menulis.

Default rancangan adalah JWT selama 120 menit, dengan durasi dapat dikonfigurasi. Setelah kedaluwarsa pengguna masuk kembali. JWT browser dikirim melalui cookie HttpOnly, Secure pada HTTPS, SameSite=Lax, host-only dan path `/`. Form Blade tetap memakai proteksi CSRF serta session untuk CSRF dan pesan formulir. Identitas akses staf berasal dari JWT dan record `sesi_jwt`. Token utuh dan sandi tidak disimpan dalam tabel sesi, audit, hasil idempotensi, atau log aplikasi.

Tabel `sesi_jwt` memungkinkan pencabutan token sesuai AUTH-01 dan kebutuhan keamanan PRD bagian 11. Keputusan masa berlaku, nama tabel, dan transport cookie merupakan pilihan desain untuk aplikasi Blade saat ini. Kebutuhan JWT berasal dari checklist pengguna. Referensi teknis meliputi [custom authentication Laravel](https://laravel.com/php/docs/13.x/authentication) dan [proteksi CSRF Laravel](https://laravel.com/php/docs/13.x/csrf).

## Nullability dan batasan nilai

PK, FK role/kategori/judul/anggota/eksemplar/petugas pinjam, identitas ternormalisasi, nama wajib, password hash, timestamp pinjam, jatuh tempo, atribut kebijakan, dan metadata JWT wajib diisi. Email staf bersifat opsional. Atribut metadata bibliografis yang opsional mengikuti CAT-02. Email dan telepon anggota opsional. Timestamp/alasan blokir dan arsip kosong sebelum tindakannya terjadi. Lokasi rak wajib saat penambahan eksemplar dan pemulihan ke Tersedia. Alasan kondisi disimpan pada audit, sedangkan catatan kondisi terkini berada pada eksemplar.

Waktu/petugas/kondisi/catatan pengembalian kosong saat pinjaman aktif. Waktu, petugas, dan kondisi wajib setelah penutupan, dengan catatan wajib untuk kondisi rusak. `sesi_jwt.dicabut_pada_utc` kosong sebelum pencabutan dan tidak boleh lebih awal dari penerbitan. Kedaluwarsa harus lebih akhir dari penerbitan. `audit.sebelum`, `audit.sesudah`, dan `audit.alasan` diisi sesuai aksi. Audit runtime memiliki aktor wajib. Audit pembuatan akun awal baru dapat ditulis setelah akun admin dibuat dalam transaksi bootstrap.

## Integritas yang diterapkan

1. Semua FK domain memakai pembatasan penghapusan. Pengarsipan menyimpan timestamp dan alasan. Staf yang memiliki sejarah transaksi dinonaktifkan. Label pada laporan diperoleh dari relasi judul dan anggota saat ini.
2. `nama_normal`, `nama_pengguna_normal`, `kode_normal`, dan `nomor_normal` memiliki unique constraint yang juga mencakup rekaman arsip. Normalisasi minimal berupa trim dan perbandingan tanpa kapitalisasi. Kode serta nomor disimpan sebagai teks agar nol awal bertahan. Kode eksemplar dan nomor anggota tetap setelah dibuat.
3. ISBN bersifat nullable. `isbn_normal` menghapus spasi/tanda hubung dan diindeks untuk pencarian/peringatan duplikasi. Penyimpanan duplikat yang dikonfirmasi tetap diizinkan.
4. `EKSEMPLAR.status` dibatasi ke `tersedia`, `dipinjam`, `rusak`, `hilang`, dan `diarsipkan`. Timestamp arsip harus konsisten dengan status. Perubahan status dan kondisi dicatat dalam audit dengan alasan.
5. Satu eksemplar maksimal mempunyai satu pinjaman aktif. SQLite dan PostgreSQL mendukung partial unique index berikut, dengan nama fisik mengikuti migrasi yang dipilih.

   ```sql
   CREATE UNIQUE INDEX pinjaman_satu_aktif_per_eksemplar
   ON pinjaman (eksemplar_id)
   WHERE dikembalikan_pada_utc IS NULL;
   ```

6. Penutupan pinjaman harus mengisi waktu, petugas, dan kondisi kembali bersama. Pinjaman aktif mengosongkan seluruh metadata pengembalian. Check constraint menolak metadata parsial. Kondisi `rusak` memerlukan catatan nonkosong dan waktu kembali harus sama atau sesudah waktu pinjam.
7. `jatuh_tempo` dan `berlaku_sampai` memakai tipe date dalam WIB. Seluruh timestamp kejadian disimpan dengan acuan UTC. Tanggal lokal hari ini diperoleh dari waktu berjalan. Pinjaman baru menyimpan tanggal hasil kebijakan saat dibuat.
8. `KEBIJAKAN_SIRKULASI` adalah singleton dengan `id=1`, check constraint untuk identitas singleton dan nilai positif, serta FK pengubah yang diisi oleh akun admin awal. Perubahan administratif menyimpan before/after ke audit.
9. `PERMINTAAN_SIRKULASI.id` adalah identitas upaya yang unik secara global. Simpan aktor, jenis aksi, hash payload yang telah dikanonisasi, status respons, dan hasil awal. Identitas sama dengan payload/aktor/aksi berbeda ditolak. Retry identik mengembalikan hasil awal yang tersimpan.
10. Identitas permintaan, pinjaman, status eksemplar, dan audit terkait disimpan secara atomik. Hasil idempotensi menyimpan ID dan ringkasan minimum untuk merekonstruksi respons. Validasi bisnis yang ditolak dapat disimpan sebagai hasil final tanpa perubahan domain. Kegagalan database yang membatalkan transaksi membatalkan record permintaan juga, sehingga retry dapat menjalankan upaya yang sama kembali. Keunikan UUID ditangani ketika dua retry datang bersamaan. Hasil permintaan hanya dapat dibaca pemilik yang masih mempunyai akses.
11. Role akun wajib memiliki FK. Pemberian atau perubahan role divalidasi dan diotorisasi oleh admin. Akun baru tidak mendapat role dari input yang belum diizinkan. Guard admin aktif terakhir mencakup perubahan status dan perubahan role.
12. Audit disimpan bersama mutasi administratif. Audit dapat ditelusuri admin melalui filter jenis, aktor, objek, dan rentang waktu. Ekspor laporan yang memuat anggota mencatat pelaksana dan waktu. Before/after disaring melalui daftar atribut yang diizinkan, termasuk saat reset sandi.

## Transaksi dan konkurensi

Checkout membaca dan memvalidasi ulang status anggota, pinjaman aktif anggota, kebijakan, dan eksemplar dalam transaksi. Pinjaman dan status eksemplar ditulis bersama. Check-in mengunci sumber yang sama, menutup satu pinjaman aktif, lalu memperbarui kondisi eksemplar. Kegagalan salah satu langkah membatalkan seluruh perubahan.

Untuk SQLite, gunakan transaksi write `BEGIN IMMEDIATE` sebelum pembacaan aturan, dengan busy timeout dan retry terbatas atas transaksi penuh ketika database sibuk. Semua aksi yang mengubah anggota, eksemplar, kebijakan, dan sirkulasi perlu mengikuti koordinasi yang sama. `lockForUpdate()` saja pada SQLite tidak memberi jaminan row lock. Partial unique index tetap diperlukan sebagai pertahanan database.

Implementasi PHP 8.3 memakai transaksi PDO dan no-op UPDATE pada baris role sebelum pembacaan bisnis untuk memperoleh writer lock SQLite. Laravel baru menerapkan konfigurasi `transaction_mode=IMMEDIATE` melalui PDO pada PHP 8.4+. Service `Transaksi` mempertahankan commit/rollback Laravel dan menjalankan retry transaksi penuh. Uji konkurensi menggunakan dua proses terhadap file SQLite yang sama.

Branch `deployment` mendukung skema relasional yang sama pada PostgreSQL. Migration `2026_12_13_000001_protect_postgresql_identities` menjaga kode eksemplar dan nomor anggota beserta nilai normalisasinya melalui trigger. Kolom tanggal bisnis memakai `DATE`. Timestamp kejadian tersimpan dalam UTC dan dikelompokkan menurut WIB pada laporan. `Transaksi` mengambil advisory lock PostgreSQL sebelum membaca aturan bisnis, sehingga mutasi yang terkait peminjaman, retry, blokir, arsip, kebijakan, dan admin terakhir terkoordinasi. Uji konkurensi PostgreSQL menjalankan dua proses pada schema sementara yang sama.

Status pinjaman aktif dihitung dari `dikembalikan_pada_utc IS NULL`. Status terlambat dihitung dari tanggal WIB. Status anggota dihitung dengan prioritas arsip, blokir, kedaluwarsa, aktif. Ketersediaan judul dihitung dari eksemplar Tersedia.

## Indeks dan verifikasi

Migrasi memasang indeks FK, pinjaman menurut anggota/status penutupan, tanggal pinjam/kembali, jatuh tempo/status penutupan, dan eksemplar menurut judul/status; `sesi_jwt(akun_staf_id, dicabut_pada_utc)` dan kedaluwarsa; audit menurut aktor/waktu/jenis/objek/request. Identitas normal dan kode role memiliki unique index. `judul.teks_pencarian` dan `anggota.nama_pencarian` menyimpan normalisasi pencarian. Substring tetap memindai teks kandidat dan diukur pada dataset 10.000 judul; indeks bukan jaminan bahwa pencarian substring memakai B-tree.

Migrasi kosong/upgrade, FK, CHECK pengembalian, unique kode arsip, trigger identitas tetap, rollback, dua proses checkout, retry identik/payload berbeda, laporan acuan dan batas hari WIB telah diuji. Inspeksi database dan uji pemulihan memverifikasi schema aktual. Lihat [verifikasi](VERIFIKASI.md) untuk hasil dan batas pengujian.

## Keterlacakan ke kebutuhan

| Kebutuhan | Dasar schema dan implementasi |
|---|---|
| Role dan authorization | `roles`, FK akun staf, pemeriksaan server. PRD bagian 4 dan AUTH-02. |
| Authentication JWT | `sesi_jwt`, hash sandi akun, pencabutan akses. Checklist pengguna, AUTH-01, bagian 11. |
| Dashboard per role | Query domain dengan tampilan admin/petugas dan ringkasan audit admin. Checklist pengguna dan LAP-01. |
| Log audit | `audit`, relasi aktor, objek, perubahan, alasan, request ID. AUD-01, bagian 9 dan 10. |
| CRUD dan validasi | Kategori, judul, eksemplar, anggota, staf, constraint dan arsip. CAT-01–04, ANG-01–02, AUTH-01. |
| Peminjaman/pengembalian | `pinjaman`, `permintaan_sirkulasi`, status eksemplar, kebijakan. SIR-01–04, bagian 7 dan 10. |
| Katalog, laporan, CSV | Relasi judul/eksemplar/pinjaman dengan waktu kejadian dan tanggal jatuh tempo. OPAC-01–02, LAP-01–02, bagian 9. |

Lingkup MVP mengikuti bagian 5 PRD. Pengembangan P1 dan rilis lanjutan beserta keputusan kebijakannya tercantum pada roadmap rencana implementasi.
