# Sumber diagram yang dapat direproduksi

`render.mjs` menghasilkan tiga diagram sebagai DOT, SVG dan PNG. Dependency build dikunci di `package-lock.json`; alat diagram terpisah dari dependency runtime aplikasi. Gunakan Node 22.12+ dan font DejaVu Sans pada mesin render.

```bash
npm ci
npm run build
```

- **ERD** membaca `02_DATABASE/schema.json`, hasil introspeksi migrasi SQLite. Seluruh kolom, PK/FK, nullability dan unique kolom tunggal ditampilkan. Constraint lintas kolom/partial unique dijelaskan pada legenda dan dokumen ERD.
- **UseCase** mengikuti matriks PRD: blokir untuk Petugas/Admin; arsip, kebijakan, staf dan audit hanya Admin. Admin mewarisi fungsi Petugas. Anggota bukan akun login pada MVP.
- **ActivityDiagram** menggambarkan alur checkout pada `SirkulasiService`/`MutasiPerpustakaan`/`Transaksi`: pratinjau, konfirmasi, validasi ulang, pemeriksaan UUID, penyimpanan atomik, commit, rollback dan respons retry.

Sumber DOT disimpan di folder ini; hasil ERD di `02_DATABASE/`, use case/activity di `03_DOKUMENTASI/`. Gunakan SVG untuk membaca detail pada zoom tinggi dan PNG untuk dokumen pengumpulan. Gambar telah diperiksa setelah render. Pembaruan kebijakan/izin harus mengubah source, bukan hanya menyunting PNG.
