# Deployment subdomain dan SQLite persisten

Status 12 Desember 2026: pemilik menyatakan belum memiliki domain/VPS. Panduan dan template sudah disiapkan; belum ada provisioning, perubahan DNS, sertifikat publik, atau cron server yang dijalankan. Gunakan satu VM dengan disk persisten untuk SQLite MVP. Azure dikecualikan sesuai permintaan.

## 1. Opsi infrastruktur

| Opsi | Benefit yang terverifikasi di sumber resmi | Kesesuaian aplikasi |
|---|---|---|
| Namecheap Student | Registrasi `.me` satu tahun, bergantung eligibility/nama | Pilihan domain pertama. Aplikasi dapat memakai `pbkk.namakamu.me`. Periksa biaya perpanjangan. |
| Name.com / .TECH Student | Ekstensi tertentu / `.tech` standar satu tahun | Alternatif domain jika klaim Namecheap gagal. |
| Oracle Always Free | VM AMD Micro atau Ampere A1 dalam kuota Always Free; bukan benefit GitHub | Pilihan VPS untuk mempertahankan SQLite. Periksa label gratis, home region, kapasitas dan disk pada console. |
| Heroku Student | Kredit US$13 per bulan selama 24 bulan | Alternatif PaaS, bukan VPS. Filesystem dyno sementara mengharuskan PostgreSQL dan pengujian ulang. |
| DigitalOcean | Tidak tercantum pada halaman Pack yang diperiksa; halaman students mengarah ke beranda | Jangan mengandalkan promo lama. Periksa benefit akun bila sudah pernah diklaim. |

Benefit domain/Heroku mengikuti [daftar resmi Student Pack](https://education.github.com/pack), dengan klaim Namecheap melalui [program education](https://nc.me/). Daftar publik tidak membuktikan eligibility akun/institusi tertentu. Oracle menyediakan [Always Free](https://docs.oracle.com/en-us/iaas/Content/FreeTier/freetier_topic-Always_Free_Resources.htm); kapasitas region dapat habis dan VM idle dapat direklamasi. Dokumentasi yang diperiksa menyebut kuota A1 1.500 OCPU-jam/9.000 GB-jam per bulan (setara 2 OCPU/12 GB). Jangan memakai angka promo lama 4 OCPU/24 GB tanpa memeriksa kuota console.

## 2. Klaim domain dan siapkan VPS

1. Login GitHub Education → benefit Namecheap. Pilih nama `.me` standar yang tersedia, selesaikan verifikasi hingga domain masuk Domain List. Tinjau biaya perpanjangan dan auto-renew. Jika ditolak, gunakan alternatif domain di atas.
2. Daftar Oracle Cloud Free Tier, pilih home region dengan shape Always Free, selesaikan verifikasi identitas/pembayaran provider sebagai pemilik akun.
3. Buat satu VM Ubuntu 24.04 LTS dengan label Always Free. Contoh A1: 1 OCPU/6 GB bila tersedia dan masih dalam kuota; AMD Micro dapat dipakai lalu diukur kinerjanya. Pilih boot volume dalam kuota dan simpan private key SSH pada perangkat pribadi.
4. Catat IPv4 publik, username SSH (`ubuntu` pada image Ubuntu), dan fingerprint host. Buka TCP 80/443 pada security list/NSG serta firewall OS. Batasi SSH 22 ke IP administrasi. Periksa DNS jika IP VM berubah.
5. Periksa estimasi biaya sebelum konfirmasi resource. Siapkan salinan off-server karena resource gratis tidak menjamin keberlangsungan VM.

## 3. DNS khusus subdomain

Namecheap: Domain List → Manage → Advanced DNS → Host Records → Add New Record. Bila nameserver memakai penyedia lain, buat record pada penyedia DNS otoritatif tersebut.

| Type | Host | Value | TTL |
|---|---|---|---|
| A Record | `pbkk` | IPv4 VPS | Automatic |

Alamat menjadi `https://pbkk.namakamu.me`. Record `@`/`www` tetap mengikuti penggunaan domain utama. Hapus hanya record yang bertabrakan pada host `pbkk` yang sama. Jangan menambah AAAA sebelum IPv6 melayani aplikasi. Tunggu `dig +short pbkk.namakamu.me A` menghasilkan IP VPS. [Panduan A record Namecheap](https://www.namecheap.com/support/knowledgebase/article.aspx/319/2237/how-can-i-set-up-an-a-address-record-for-my-domain/).

## 4. Runtime server

Contoh memakai Ubuntu 24.04, PHP 8.3-FPM dan Caddy. Jalankan via SSH sebagai pengguna administratif `ubuntu`:

```bash
sudo apt update
sudo apt install -y php8.3-cli php8.3-fpm php8.3-sqlite3 php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-bcmath php8.3-intl composer git unzip rsync caddy
sudo timedatectl set-timezone UTC
sudo adduser --disabled-password --gecos "" deploy
sudo usermod -aG www-data deploy
sudo usermod -aG www-data caddy
sudo install -d -o deploy -g www-data -m 2750 /srv/ruang-pustaka
sudo install -d -o deploy -g www-data -m 2770 /srv/ruang-pustaka/database
sudo systemctl enable --now php8.3-fpm caddy
```

Periksa `php --ini`, `php -m` dan `/etc/php/8.3/fpm/conf.d/` untuk driver SQLite. Paket Caddy dapat dipasang dari [repositori resmi](https://caddyserver.com/docs/install) jika tidak tersedia di OS. Port 80/443 harus terbuka agar HTTPS otomatis dapat diterbitkan.

## 5. Checkout dan setup produksi

Masuk sebagai `deploy` (`sudo -iu deploy`). Ganti URL repo sesuai `git remote -v`; jangan menaruh token dalam URL/riwayat shell.

```bash
umask 0007
git clone URL_REPO /srv/ruang-pustaka/repo
cd /srv/ruang-pustaka/repo/01_SOURCE_CODE/aplikasi-web
composer install --no-dev --prefer-dist --optimize-autoloader
cp .env.example .env
chmod 640 .env
```

Edit `.env` sebelum setup:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://pbkk.namakamu.me
DB_CONNECTION=sqlite
DB_DATABASE=/srv/ruang-pustaka/database/database.sqlite
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_DOMAIN=null
CACHE_STORE=database
LOG_LEVEL=warning
JWT_TTL=120
```

APP_KEY/JWT_SECRET boleh kosong hanya pada instalasi pertama. `app:setup` menghasilkan key acak tanpa menimpanya pada pengulangan. Mengubah `APP_URL` juga mengubah issuer JWT sehingga token lama tidak cocok. Jangan menyalin `.env` atau SQLite demo lokal ke produksi.

```bash
php artisan app:setup
php artisan app:admin admin --nama="Admin perpustakaan"
composer check-platform-reqs --no-dev
chgrp -R www-data storage bootstrap/cache /srv/ruang-pustaka/database
find storage bootstrap/cache /srv/ruang-pustaka/database -type d -exec chmod 2770 {} +
find storage bootstrap/cache /srv/ruang-pustaka/database -type f -exec chmod 660 {} +
```

Masukkan sandi unik pada prompt tersembunyi. Produksi tidak menjalankan seed demo. SQLite berada di luar checkout. Direktori database harus bisa ditulis FPM untuk membuat WAL/SHM; izin file saja tidak cukup. Snapshot backup baru diberi mode 0600 oleh aplikasi.

Build asset di workstation menggunakan Node 22.12+ dari commit yang sama:

```bash
npm ci
npm run build
rsync -a public/build/ deploy@IP_VPS:/srv/ruang-pustaka/repo/01_SOURCE_CODE/aplikasi-web/public/build/
```

Atur SSH key pengguna `deploy` atau salin melalui akun administratif dan pindahkan dengan izin yang benar. Alternatifnya build pada server yang mempunyai Node sesuai. Pastikan seluruh `public/build/` terkirim, `manifest.json` ada dan `public/hot` tidak ada. Pada server jalankan `php artisan optimize`.

## 6. HTTPS dan web root

Salin `deploy/Caddyfile.example` ke `/etc/caddy/Caddyfile`; ganti hostname dengan subdomain sebenarnya. Root harus berakhir `/public`. Sesuaikan socket jika versi PHP berbeda. [Rujukan php_fastcgi](https://caddyserver.com/docs/caddyfile/directives/php_fastcgi).

```bash
sudo caddy validate --config /etc/caddy/Caddyfile
sudo systemctl restart caddy
sudo systemctl reload php8.3-fpm
curl -I https://pbkk.namakamu.me/up
```

Caddy mengurus sertifikat dan redirect HTTP→HTTPS sehingga sertifikat Namecheap tidak perlu dipasang manual. Caddy langsung ke FPM tidak memerlukan trust semua proxy. Bila menambah CDN kemudian, tetapkan IP proxy tepercaya dan uji ulang cookie Secure/URL HTTPS.

## 7. Scheduler dan backup off-server

Tambahkan pada crontab `deploy`; server contoh berzona UTC, jadwal Laravel sudah memakai WIB:

```cron
* * * * * cd /srv/ruang-pustaka/repo/01_SOURCE_CODE/aplikasi-web && umask 0007 && /usr/bin/php artisan schedule:run >> storage/logs/scheduler.log 2>&1
```

Backup terjadwal setiap 01.00 WIB. Uji `php artisan app:backup` dan `php artisan schedule:list`. Jangan memakai `cp` pada database aktif karena perubahan terakhir mungkin berada di WAL.

Untuk off-server, siapkan akun SSH terbatas di mesin lain, direktori privat 0700, key khusus dan fingerprint host terverifikasi. Setelah koneksi SSH/rsync berhasil:

```bash
BACKUP_DESTINATION='backupuser@backup-host:/private/pustaka/' bash scripts/backup-offsite.sh
```

Script membuat snapshot terverifikasi dan checksum SHA-256, lalu mengirim keduanya lewat SSH/rsync. Kegagalan snapshot/pengiriman menghasilkan exit code gagal. Jadwalkan pukul 18.15 UTC (01.15 WIB), dengan tujuan sebenarnya:

```cron
15 18 * * * cd /srv/ruang-pustaka/repo/01_SOURCE_CODE/aplikasi-web && BACKUP_DESTINATION='backupuser@backup-host:/private/pustaka/' bash scripts/backup-offsite.sh >> storage/logs/backup-offsite.log 2>&1
```

Unduh kembali snapshot dan `.sha256`, jalankan `sha256sum -c NAMA.sqlite.sha256` dari direktori unduhan, lalu uji restore. Opsi `BACKUP_DISK` tersedia untuk disk Laravel yang sudah dikonfigurasi; adapter S3 tidak terpasang secara default. Pantau exit code cron, ruang disk dan umur cadangan off-server ≤24 jam untuk RPO. Retensi disepakati institusi; script tidak menghapus cadangan otomatis.

## 8. Restore dan pembaruan kode

```bash
php artisan app:restore /path/snapshot.sqlite --database=/srv/ruang-pustaka/database/pemulihan.sqlite
```

Restore menolak target yang sudah ada. Periksa integritas `ok`, nol pelanggaran FK, hash schema dan jumlah baris. Jalankan instance uji terpisah dengan konfigurasi/key yang sama dan `DB_DATABASE` menunjuk hasil restore. Buktikan login, baca koleksi, satu pinjam/kembali. Catat waktu total termasuk unduh dan validasi untuk RTO ≤4 jam. Instance pemulihan berisi data anggota harus dibatasi aksesnya.

Promosi hasil restore: `php artisan down`, hentikan cron/worker dan FPM untuk menutup semua koneksi, simpan database lama beserta WAL/SHM, ubah `DB_DATABASE` ke hasil restore, atur izin, `php artisan config:cache`, restart FPM/cron lalu `php artisan up`. Cabut sesi JWT hasil pemulihan bila sesi lama tidak boleh dipakai lagi. Periksa `/up` dan transaksi sebelum layanan dibuka.

Update biasa: backup → `php artisan down` → checkout commit rilis → `composer install --no-dev --optimize-autoloader` → unggah build dari commit sama → `php artisan migrate --force` → `php artisan optimize` → reload FPM → `php artisan up`. Pertahankan `.env`, key, storage dan SQLite. Jangan memakai `migrate:fresh` pada produksi.

## 9. Verifikasi rilis di server

- HTTPS `/up` 200, katalog dan asset/font terbuka.
- Admin membuat koleksi/anggota uji; sesi Petugas lain melihat data yang sama.
- Pinjam/kembali mengubah stok; retry UUID sama tidak menggandakan transaksi.
- Petugas mendapat 403 pada pengaturan/audit; anonim ditolak pada anggota/laporan.
- Audit memuat aksi baru, laporan/CSV cocok dengan transaksi.
- JWT HttpOnly/Secure/SameSite=Lax, debug mati, log ber-request ID tanpa sandi/token/kontak.
- Cron menghasilkan snapshot harian; salinan off-server dapat dipulihkan.
- Ulangi beban 10 sesi pada staging VPS dan catat spesifikasi/hasil. Dataset benchmark harus memakai database terpisah.
- Pemilik mengesahkan kebijakan/retensi dan hasil minimal 20 pengukuran tiap alur meja layanan dengan perangkat pilot.

Bagian ini memerlukan domain, VPS, tujuan backup dan perangkat nyata. Panduan belum menjadi bukti bahwa deployment publik dan syarat rilis telah terpenuhi.
