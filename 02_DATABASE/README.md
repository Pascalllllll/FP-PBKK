# Database Ruang Pustaka

Backend menggunakan **SQLite persisten**. Sumber kebenaran schema adalah migrasi di `01_SOURCE_CODE/aplikasi-web/database/migrations/`. Diagram dan SQL di folder ini merupakan artefak yang diturunkan dari migrasi tersebut.

| Berkas | Kegunaan |
|---|---|
| `database.sql` | DDL seluruh tabel, indeks, trigger, konstanta dua role dan histori migrasi |
| `schema.json` | Hasil introspeksi kolom, nullability, PK, FK dan indeks untuk generator diagram |
| `ERD.svg` / `ERD.png` | ERD fisik 11 tabel domain/autentikasi; SVG dapat diperbesar tanpa kehilangan ketajaman |

Ekspor SQL tidak memuat akun, password hash, JWT, anggota, kontak, transaksi ataupun log dari database lokal. Tabel infrastruktur Laravel ikut diekspor; diagram memusatkan perhatian pada tabel domain. `audit` memakai referensi objek polimorfik, sedangkan relasi aktornya memiliki FK nyata.

## Menghasilkan dan memeriksa ulang

Dari root repository:

```bash
cd 01_SOURCE_CODE/aplikasi-web
python3 scripts/export-schema.py
python3 scripts/export-schema.py --check
```

Script menjalankan migrasi pada SQLite temporer yang terpisah, mengimpor SQL hasil ekspor ke file temporer kedua, lalu membandingkan seluruh definisi schema, indeks/trigger, integritas dan FK. Opsi `--check` juga menolak artefak yang tertinggal dari migrasi. Database aplikasi tidak diubah.

Untuk render ERD/use case/activity, dari root repository:

```bash
cd 03_DOKUMENTASI/diagram-src
npm ci
npm run build
```

## Mengimpor SQL untuk demonstrasi

Cara utama instalasi tetap `composer setup` atau `php artisan app:setup`. Untuk mendemonstrasikan SQL secara terpisah, gunakan database **baru**, misalnya dengan CLI SQLite:

```bash
sqlite3 /tmp/ruang-pustaka-schema.sqlite < 02_DATABASE/database.sql
sqlite3 /tmp/ruang-pustaka-schema.sqlite 'PRAGMA integrity_check; PRAGMA foreign_key_check;'
```

Perintah ini dijalankan dari root repository. Hasil yang diharapkan: integritas `ok`, tanpa baris pelanggaran FK. File SQL menyertakan histori migrasi sehingga Laravel mengenali schema yang sudah diterapkan. Jika dipakai untuk aplikasi, tetapkan `DB_DATABASE` ke file tersebut dan buat admin lewat `php artisan app:admin`; kebijakan awal dibuat bersama admin. Jangan mengimpor ke database yang sudah mempunyai tabel/data.

Penjelasan relasi, normalisasi, idempotensi, transaksi dan dasar PRD terdapat pada [ERD implementasi](../03_DOKUMENTASI/docs/ERD.md). Bukti pengujian tersedia pada [verifikasi](../03_DOKUMENTASI/docs/VERIFIKASI.md).
