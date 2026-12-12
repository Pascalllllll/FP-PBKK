# PRD Ruang Pustaka

**Sistem Informasi Perpustakaan · Prioritas 1 · Versi 1.0 · 9 Desember 2026**

## 1. Ringkasan produk

Ruang Pustaka adalah aplikasi web untuk mengelola koleksi buku fisik, kategori, dan anggota, mencatat peminjaman dan pengembalian, serta menyusun laporan. Petugas melayani transaksi melalui nomor anggota dan kode eksemplar. Pengunjung dapat membuka katalog dan memeriksa ketersediaan buku sebelum datang.

Versi pertama ditujukan untuk satu perpustakaan kecil, misalnya perpustakaan sekolah, program studi, atau komunitas. Jenis institusi, jam layanan, dan aturan aslinya belum ditetapkan. Dokumen ini memakai satu lokasi, antarmuka Bahasa Indonesia, dan zona waktu Asia/Jakarta (WIB) sebagai asumsi awal. Pemilik perpustakaan memvalidasi asumsi tersebut sebelum pilot.

### Masalah yang ingin diselesaikan

| Masalah operasional yang diasumsikan | Hasil yang diharapkan |
|---|---|
| Petugas sulit mengetahui buku mana yang masih ada di rak ketika satu judul memiliki beberapa salinan. | Ketersediaan judul berasal dari status setiap eksemplar. |
| Catatan transaksi tersebar dan tanggal jatuh tempo perlu dihitung manual. | Petugas melihat pinjaman aktif dan jatuh tempo dari satu layar. |
| Pemindaian ulang atau dua petugas yang bekerja bersamaan dapat menimbulkan catatan ganda. | Setiap eksemplar memiliki paling banyak satu pinjaman aktif. |
| Rekap sering berbeda karena transaksi pinjam dan kembali dihitung pada periode yang berbeda. | Setiap laporan mempunyai definisi periode, satuan, dan aturan pencocokan yang jelas. |

## 2. Lima referensi sistem perpustakaan

Urutan berdasarkan relevansi untuk Ruang Pustaka. Pemilihan mempertimbangkan keterkenalan dalam survei industri, penggunaan institusional, serta relevansi terhadap fitur proyek. Untuk konteks Indonesia, Perpustakaan Kemendikdasmen menyediakan halaman institusional tentang SLiMS. Laporan dan survei Library Technology Guides mendokumentasikan keberadaan Alma, FOLIO, Koha, dan Evergreen di pasar maupun komunitas otomasi perpustakaan. [Perpustakaan Kemendikdasmen][Kemendikdasmen] · [Library Systems Report 2026][Industri] · [International Survey of Library Automation][Survei]

| Urutan | Sistem | Alur atau fitur rujukan | Penerapan pada Ruang Pustaka | Sumber |
|---|---|---|---|---|
| 1 | **SLiMS (Senayan Library Management System)** | Katalog publik atau OPAC, katalog bibliografis, barcode eksemplar, anggota, sirkulasi, dan statistik. | Dasar pembagian modul. Koleksi, anggota, sirkulasi, katalog publik, dan laporan menjadi menu dengan tanggung jawab masing-masing. | [Fitur resmi SLiMS][SLiMS] · [Dokumentasi Bahasa Indonesia][SLiMS-Docs] |
| 2 | **Koha** | Pengaturan kebijakan sirkulasi dan cara petugas menemukan eksemplar saat transaksi. | Admin mengatur jumlah pinjaman aktif dan durasi pinjam. Petugas mencari anggota dan memasukkan kode eksemplar. Sistem menghitung jatuh tempo saat transaksi disimpan. | [Checklist implementasi Koha][Koha] |
| 3 | **Evergreen ILS** | Katalog publik menyediakan pencarian, filter, pengurutan, dan informasi status koleksi. | Pengunjung mencari judul, penulis, atau ISBN. Detail buku menampilkan jumlah salinan tersedia dan letak raknya. | [Katalog publik Evergreen][Evergreen] |
| 4 | **FOLIO** | Inventory memisahkan data bibliografis, kepemilikan, dan item fisik. Proses pinjam dan kembali dapat memakai barcode. | Data Ruang Pustaka memiliki dua tingkat untuk satu lokasi, yaitu judul/edisi dan eksemplar. Riwayat pinjam mengacu pada salinan fisik tertentu. | [Inventory][FOLIO-Inventory] · [Check out][FOLIO-Out] · [Check in][FOLIO-In] |
| 5 | **Ex Libris Alma** | Alma Analytics menyediakan dimensi dan ukuran untuk menganalisis pinjaman serta pengembalian. | Laporan memakai tanggal masing-masing kejadian. Buku terpopuler dikelompokkan per judul. Transaksi lama tetap dapat ditelusuri setelah eksemplar diarsipkan. | [Alma Analytics Fulfillment][Alma] |

## 3. Sasaran dan ukuran keberhasilan

| Ukuran | Target awal | Cara verifikasi |
|---|---|---|
| Integritas peminjaman | 0 eksemplar dengan dua pinjaman aktif | Uji dua sesi petugas dan periksa dataset pilot. |
| Konsistensi ketersediaan | 100% angka pada katalog sesuai status eksemplar pada data uji | Cocokkan sesudah pinjam, kembali, rusak, pemulihan, dan pengarsipan. |
| Kecepatan layanan | Median ≤30 detik untuk satu pinjaman dan ≤15 detik untuk satu pengembalian | Gunakan minimal 20 pengukuran per alur pada pilot. Mulai saat petugas menerima kartu anggota atau buku. Akhiri ketika konfirmasi berhasil tampil. |
| Ketepatan laporan | Hasil di layar dan hasil CSV cocok dengan dataset acuan | Cocokkan jumlah pinjam, kembali, terlambat, dan peringkat judul pada periode yang diketahui. |
| Keterlacakan | Semua pinjaman dan pengembalian menyimpan pelaksana dan waktu | Periksa sampel transaksi serta metadata laporan. |

Target layanan adalah sasaran pilot, sebab proses saat ini belum diukur. Catat durasi proses lama jika tersedia agar hasil pilot bisa dibandingkan.

## 4. Pengguna dan izin

| Kemampuan | Pengunjung atau anggota | Petugas | Admin |
|---|:---:|:---:|:---:|
| Cari dan baca detail katalog publik | ✓ | ✓ | ✓ |
| Masuk ke panel staf | — | ✓ | ✓ |
| Tambah atau ubah judul, kategori, eksemplar, dan anggota | — | ✓ | ✓ |
| Catat pinjam, kembali, dan kondisi eksemplar | — | ✓ | ✓ |
| Blokir atau buka blokir anggota | — | ✓ | ✓ |
| Arsipkan judul, kategori, eksemplar, atau anggota | — | — | ✓ |
| Buka dashboard, laporan, riwayat, dan ekspor CSV | — | ✓ | ✓ |
| Ubah kebijakan sirkulasi, kelola akun staf, dan baca audit administratif | — | — | ✓ |

Anggota MVP adalah peminjam dengan nomor anggota. Aktivitas pinjam dan kembali dilayani petugas. Pengunjung dan anggota memiliki akses publik yang sama. Akun login hanya untuk staf dan admin. Pisahkan akun staf dari data anggota.

## 5. Ruang lingkup rilis

| Tahap | Lingkup | Kondisi selesai |
|---|---|---|
| **MVP** | Login staf, kategori, judul dan eksemplar, anggota, peminjaman, pengembalian, katalog publik, dashboard, laporan, ekspor CSV, kebijakan sirkulasi, dan audit administratif minimum. | Petugas dapat menjalankan layanan dari pendaftaran hingga laporan dan lulus uji penerimaan. |
| **P1** | Perpanjangan terkontrol, reservasi dengan antrean, portal anggota, pengingat jatuh tempo, penyelesaian kehilangan saat dipinjam, serta impor awal koleksi dari CSV. | Kebijakan tiap fitur disepakati setelah pilot. |
| **Rilis lanjutan** | Denda dan pembayaran, banyak cabang, repositori buku digital, dan interoperabilitas MARC. | Kebutuhan perpustakaan dan sumber daya implementasi sudah jelas. |

## 6. Kebutuhan fungsional dan kriteria penerimaan

| ID | Modul dan kebutuhan | Diterima ketika |
|---|---|---|
| AUTH-01 | Staf masuk dengan akun aktif dan dapat keluar. Admin dapat membuat, menonaktifkan, dan mereset kata sandi akun staf. | Akun nonaktif gagal masuk dan sesi lamanya tidak lagi mengizinkan operasi staf. Penghapusan admin aktif terakhir dicegah. |
| AUTH-02 | Sistem memeriksa akses pada setiap aksi yang membutuhkan peran. | Petugas yang mencoba mengubah pengaturan langsung melalui endpoint ditolak. Data anggota dan laporan juga tidak tersedia lewat endpoint publik. |
| CAT-01 | Petugas menambah, melihat, dan mengubah kategori dengan nama unik setelah spasi tepi dan kapitalisasi dinormalisasi. | Nama “Sejarah” dan “ sejarah ” terdeteksi sebagai kategori yang sama. Admin dapat mengarsipkan kategori setelah judul aktif direklasifikasi. |
| CAT-02 | Petugas mengelola judul/edisi. Isian wajib mencakup judul, penulis, dan kategori aktif. ISBN, edisi, penerbit, tahun, dan deskripsi bersifat opsional. | Buku tanpa ISBN dapat disimpan. ISBN yang sama memunculkan peringatan untuk memeriksa duplikasi. Petugas dapat menyimpan rekaman sesudah mengonfirmasi bahwa data harus dipisah. |
| CAT-03 | Petugas menambah eksemplar melalui kode unik, judul induk, dan lokasi rak. Kode dapat dipindai menggunakan pemindai yang berfungsi sebagai keyboard atau diketik. | Satu judul dapat memiliki tiga eksemplar. Pemindaian kode memilih satu salinan fisik yang tepat. Nol di awal kode tetap tersimpan. |
| CAT-04 | Petugas mencatat kondisi eksemplar di luar transaksi. Admin dapat mengarsipkan eksemplar atau judul. | Eksemplar yang sedang dipinjam menolak perubahan kondisi langsung dan pengarsipan. Judul dapat diarsipkan setelah semua eksemplarnya diarsipkan. Riwayat lama tetap bisa dibaca. |
| ANG-01 | Petugas membuat dan mengubah anggota dengan nomor unik. Isian wajib mencakup nama dan tanggal berlaku sampai. Email dan nomor telepon opsional. | Petugas dapat mencari lewat nomor atau sebagian nama, serta melihat status, pinjaman aktif, dan riwayat pada detail anggota. |
| ANG-02 | Petugas dapat memblokir atau membuka blokir dengan alasan. Admin dapat mengarsipkan anggota yang sudah menyelesaikan semua pinjaman aktif. | Anggota terblokir atau kedaluwarsa gagal meminjam. Buku yang sedang dipinjam tetap bisa dikembalikan. Status kedaluwarsa pulih setelah tanggal berlaku diperpanjang jika tidak ada blokir. |
| SIR-01 | Petugas memilih anggota, memindai atau memasukkan satu kode eksemplar, membaca pratinjau, lalu menyimpan satu peminjaman. | Sistem memvalidasi aturan lagi saat simpan, mencatat pelaksana dan jatuh tempo, serta menampilkan ringkasan. Anggota tetap terpilih untuk meminjam buku berikutnya. |
| SIR-02 | Petugas memasukkan kode eksemplar untuk menampilkan pinjaman aktif dan memilih kondisi pengembalian. | Pengembalian mencatat waktu, pelaksana, dan kondisi. Eksemplar normal tersedia kembali. Eksemplar rusak masuk status Rusak dan memerlukan catatan. |
| SIR-03 | Sistem mencegah pinjaman dan pengembalian ganda, termasuk setelah pemindaian ulang atau respons jaringan hilang. | Pengiriman ulang tidak menambah transaksi. Saat dua petugas bersamaan meminjam satu eksemplar, satu berhasil dan petugas lain mendapat status terbaru. |
| SIR-04 | Admin mengatur durasi pinjam dan batas pinjaman aktif. | Perubahan berlaku untuk pinjaman baru. Pinjaman berjalan tetap memakai tanggal jatuh tempo yang ditetapkan saat transaksi dibuat. |
| OPAC-01 | Pengunjung menelusuri judul, penulis, atau ISBN dan memfilter kategori serta ketersediaan. | Pencarian judul dan penulis mengabaikan kapitalisasi. ISBN ditemukan setelah spasi dan tanda hubung diabaikan. Filter kategori dan ketersediaan dapat dipakai bersama. |
| OPAC-02 | Katalog menampilkan detail judul, informasi penerbitan yang terisi, kategori, jumlah tersedia, dan letak rak yang memiliki salinan tersedia. | Jumlah mengikuti perubahan status setelah transaksi berhasil dan halaman diperbarui. Detail publik tidak memuat identitas anggota atau catatan internal. |
| LAP-01 | Dashboard staf menampilkan total judul aktif, eksemplar tersedia, pinjaman aktif, pinjaman aktif terlambat, serta pinjaman dan pengembalian hari ini. | Angka konsisten dengan laporan dan status terkini. Setiap kartu menampilkan satuan judul, eksemplar, atau transaksi sesuai isinya. |
| LAP-02 | Petugas membuka laporan sirkulasi per periode, pinjaman aktif terlambat, dan judul terpopuler. | Filter dan tanggal acuan terlihat. Mengekspor CSV membawa seluruh hasil filter walaupun layar memakai paginasi. |
| AUD-01 | Sistem mencatat aktor, waktu, tindakan, objek, dan perubahan penting. | Admin bisa menelusuri perubahan kebijakan, akun, blokir, perubahan kondisi, dan pengarsipan. Peminjaman dan pengembalian menyimpan aktor masing-masing pada transaksi. |

## 7. Aturan bisnis

### 7.1 Identitas koleksi dan anggota

- Satu rekaman judul mewakili satu judul/edisi. Setiap salinan fisik mempunyai kode eksemplar berbentuk teks yang unik sepanjang umur sistem, termasuk setelah pengarsipan.
- Nomor anggota juga unik dan disimpan sebagai teks. Kode eksemplar dan nomor anggota dibersihkan dari spasi tepi dan dibandingkan tanpa membedakan kapitalisasi. Nomor anggota dan kode eksemplar bersifat tetap setelah dibuat.
- Setiap judul aktif memiliki satu kategori aktif. Judul aktif dapat didaftarkan sebelum salinannya dimasukkan. Katalog publik menampilkan judul aktif yang memiliki minimal satu eksemplar yang belum diarsipkan.
- Jumlah yang tersedia untuk publik hanya menghitung status Tersedia. Semua status salinan lain menghasilkan nol ketersediaan jika tidak ada salinan lain yang tersedia.
- Prioritas status anggota adalah Diarsipkan, Diblokir, Kedaluwarsa, lalu Aktif. Tanggal berlaku bersifat inklusif. Jika berlaku sampai 10 Desember, anggota masih dapat meminjam hingga akhir 10 Desember menurut zona waktu perpustakaan.

### 7.2 Kebijakan peminjaman

| Aturan awal | Perlakuan |
|---|---|
| Maksimal 3 eksemplar aktif per anggota | Angka dapat diatur admin. Setiap eksemplar aktif termasuk dalam batas, termasuk yang terlambat. Jika batas diturunkan, pinjaman lama tetap berjalan. |
| Durasi 7 hari kalender | Admin dapat mengubahnya. Tanggal jatuh tempo = tanggal lokal peminjaman + durasi, sampai akhir hari tersebut. Akhir pekan dan libur ikut dihitung. |
| Pinjaman aktif yang terlambat memblokir pinjaman baru | Blokir berlaku saat tanggal lokal saat ini lebih besar dari tanggal jatuh tempo. Begitu semua pinjaman terlambat selesai, sistem mengevaluasi kembali aturan lain. |
| Pengembalian tetap diterima untuk anggota nonaktif | Pemeriksaan pengembalian berfokus pada pinjaman aktif dari eksemplar. Keanggotaan yang kedaluwarsa atau diblokir tidak menghambat penyelesaian. |
| Satu pengiriman berhasil untuk satu eksemplar | Pinjaman dan perubahan status eksemplar disimpan dalam satu transaksi. Pengembalian menutup pinjaman dan memperbarui kondisi eksemplar dalam satu transaksi. |
| Penanganan pinjaman hilang | Pinjaman tetap aktif dan muncul pada daftar terlambat setelah jatuh tempo. Penyelesaian kehilangan dan penghapusan tanggungan diputuskan untuk P1. |

Contoh perhitungan. Peminjaman 9 Desember 2026 dengan durasi 7 hari jatuh tempo 16 Desember 2026. Pengembalian kapan pun pada tanggal 16 dihitung tepat waktu. Pada awal 17 Desember, pinjaman yang masih terbuka dihitung terlambat satu hari.

### 7.3 Status eksemplar dan pinjaman

| Status awal eksemplar | Tindakan | Status setelah tindakan | Syarat |
|---|---|---|---|
| Tersedia | Pinjam | Dipinjam | Anggota memenuhi aturan dan eksemplar belum memiliki pinjaman aktif. |
| Dipinjam | Kembali normal | Tersedia | Pinjaman aktif ditutup. |
| Dipinjam | Kembali rusak | Rusak | Pinjaman aktif ditutup dan petugas memberi catatan kondisi. |
| Tersedia | Tandai atau koreksi kondisi | Rusak atau Hilang | Petugas memberi alasan dan sistem menyimpan jejak perubahan. |
| Rusak atau Hilang | Perbaikan selesai atau buku ditemukan | Tersedia | Petugas memberi alasan dan lokasi rak terisi. |
| Tersedia, Rusak, atau Hilang | Arsipkan | Diarsipkan | Hanya admin dan eksemplar tidak memiliki pinjaman aktif. |

Pinjaman berstatus **Aktif** selama waktu pengembalian kosong, lalu **Dikembalikan** setelah selesai. **Terlambat aktif** dan **dikembalikan terlambat** merupakan hasil perbandingan tanggal. Angka berkurang dari daftar terlambat aktif setelah pengembalian, sementara tanda terlambat pada riwayat tetap ada.

## 8. Alur utama dan rancangan layar

### Pencarian dan paginasi

Katalog publik menampilkan 20 judul per halaman secara default. Hasil pencarian diurutkan menurut judul secara menaik, dengan pilihan mengurutkan terbitan terbaru. Gunakan ID sebagai pengurut akhir apabila nilai pengurutan sama. Perubahan query atau filter memulai hasil dari halaman pertama. Daftar staf juga dipaginasi, sementara pencarian dan filter berlaku untuk seluruh data. Saat tidak ada hasil, pertahankan input dan sediakan tombol untuk menghapus filter.

### Peminjaman di meja layanan

1. Petugas membuka menu **Sirkulasi → Peminjaman** dan memasukkan nomor anggota.
2. Sistem menampilkan nama, masa berlaku, jumlah pinjaman aktif, serta blokir atau keterlambatan jika ada.
3. Petugas memindai atau mengetik kode eksemplar. Sistem menampilkan judul, kode, status, dan perkiraan jatuh tempo.
4. Petugas menekan **Simpan peminjaman**. Server memeriksa ulang syarat dan menyimpan perubahan.
5. Jika berhasil, layar menampilkan buku dan jatuh tempo aktual lalu memfokuskan kembali kolom kode. Jika gagal, layar mempertahankan anggota terpilih dan menyebut tindakan yang dapat dilakukan, misalnya “Eksemplar BP-002 sudah dipinjam. Pilih eksemplar lain.”

### Pengembalian di meja layanan

1. Petugas membuka **Sirkulasi → Pengembalian** dan memasukkan kode eksemplar.
2. Sistem menampilkan judul, peminjam, waktu pinjam, tanggal jatuh tempo, dan indikasi terlambat.
3. Petugas memilih kondisi **Normal** atau **Rusak**. Pilihan rusak memunculkan isian catatan wajib.
4. Setelah disimpan, layar menampilkan hasil dan status baru. Jika tidak ditemukan pinjaman aktif, layar memberi pesan tanpa membuat pengembalian tambahan.

### Katalog publik dan layar staf

| Layar | Informasi dan tindakan inti |
|---|---|
| Katalog publik | Kolom pencarian, filter kategori dan tersedia, pengurutan hasil, kartu judul, penulis, serta indikator tersedia. Detail judul menampilkan jumlah tersedia dan rak. |
| Daftar koleksi | Pencarian judul atau ISBN, filter kategori dan status, tambah judul. Detail judul memuat daftar eksemplar serta tombol tambah dan ubah kondisi. |
| Daftar anggota | Pencarian nomor/nama, filter status, tambah anggota. Detail anggota memuat masa berlaku, status, pinjaman aktif, dan riwayat. |
| Dashboard | Kartu indikator dengan satuan jelas. Kartu pinjaman terlambat mengarah ke daftar tindak lanjut. |
| Laporan | Pilihan jenis laporan, filter, hasil tabel, dan tombol ekspor. Laporan terlambat aktif menampilkan waktu pengambilan data. |
| Pengaturan admin | Kebijakan pinjam, akun staf, dan audit administratif. Perubahan aturan atau pengarsipan perlu konfirmasi. |

Keberhasilan, kegagalan, kondisi kosong, dan data yang sedang dimuat harus terlihat pada layar terkait. Form sirkulasi mendukung penggunaan keyboard dan menjaga posisi fokus. Informasi status juga ditulis sebagai teks agar dapat dipahami tanpa mengandalkan warna.

## 9. Definisi laporan

| Laporan | Aturan perhitungan | Kolom utama |
|---|---|---|
| Rekap sirkulasi | Jumlah pinjam dihitung dari waktu peminjaman pada periode. Jumlah kembali dihitung dari waktu pengembalian pada periode. Satu baris ringkas per tanggal lokal, termasuk tanggal dengan nilai nol. | Tanggal, jumlah eksemplar dipinjam, jumlah eksemplar kembali, jumlah pengembalian terlambat. |
| Pinjaman aktif terlambat | Pinjaman aktif dengan tanggal jatuh tempo sebelum hari lokal saat laporan dibuat. Hari terlambat = selisih tanggal lokal saat ini dan tanggal jatuh tempo. Urutkan dari paling lama terlambat. | Nomor anggota, nama anggota, judul, kode eksemplar, jatuh tempo, hari terlambat. |
| Judul terpopuler | Hitung jumlah transaksi peminjaman yang dimulai pada periode, dikelompokkan per judul/edisi. Beberapa salinan judul yang sama menambah hitungan judul itu. Judul arsip tetap muncul apabila memiliki transaksi pada periode. | Judul, penulis, jumlah peminjaman. Urutkan jumlah menurun lalu judul menaik. |

Gunakan waktu lokal perpustakaan untuk tanggal mulai dan akhir yang inklusif. Penerapan filter waktu memakai interval mulai pukul 00.00 hari awal hingga sebelum pukul 00.00 sehari setelah hari akhir. Contohnya, buku yang dipinjam 30 November dan kembali 2 Desember menambah total pinjam November dan total kembali Desember.

Laporan periode dibuka pada bulan kalender berjalan secara default. Pengguna dapat mengubah rentang. Ekspor CSV mengikuti filter, kolom, dan urutan layar, menggunakan UTF-8, dan menyimpan kode serta nomor anggota lengkap dengan nol awal pada berkas. Pada panduan ekspor, arahkan pengguna untuk mengimpor kolom kode dan nomor anggota sebagai teks saat memakai spreadsheet. Lindungi kolom teks dari penafsiran sebagai formula. Catat siapa yang mengekspor laporan anggota dan kapan.

## 10. Model data logis

| Entitas | Atribut utama | Relasi dan batasan |
|---|---|---|
| Akun staf | ID, nama, identitas login, hash kata sandi, peran, aktif | Identitas login unik. Akun yang pernah bertransaksi dinonaktifkan agar jejak pelaksana tetap ada. |
| Kategori | ID, nama, waktu arsip | Nama ternormalisasi unik. Satu kategori terhubung ke banyak judul. |
| Judul buku | ID, kategori, judul, penulis, ISBN opsional, edisi, penerbit, tahun, deskripsi, waktu arsip | Satu judul memiliki banyak eksemplar. ISBN boleh kosong dan dapat memunculkan peringatan duplikasi. |
| Eksemplar | ID, judul, kode, lokasi rak, status, waktu arsip | Kode unik dan tetap. Satu eksemplar memiliki banyak pinjaman historis, paling banyak satu yang aktif. |
| Anggota | ID, nomor anggota, nama, email opsional, telepon opsional, berlaku sampai, waktu/alasan blokir, waktu arsip | Satu anggota memiliki banyak pinjaman. Status kedaluwarsa dihitung dari tanggal berlaku. |
| Pinjaman | ID, anggota, eksemplar, waktu pinjam, jatuh tempo, petugas pinjam, waktu kembali, petugas penerima, kondisi kembali, catatan | Tanggal jatuh tempo disimpan sebagai tanggal lokal. Waktu kejadian disimpan sebagai timestamp dengan acuan UTC. Waktu dan staf pengembalian terisi bersama ketika ditutup. |
| Kebijakan sirkulasi | Durasi hari, batas pinjaman aktif, pengubah, waktu perubahan | Satu kebijakan aktif untuk perpustakaan MVP. Pinjaman historis menyimpan hasil jatuh tempo yang diterapkan. |
| Audit | ID, aktor, objek, jenis aksi, ringkasan perubahan, waktu | Data dapat dilihat admin. Simpan alasan untuk blokir, perubahan kondisi, dan pengarsipan. |

Ketersediaan dihitung dari eksemplar per judul. Data jumlah stok tidak diinput terpisah. Riwayat menyimpan relasi anggota, eksemplar, judul, dan pelaksana walaupun entitasnya diarsipkan. Laporan menggunakan metadata katalog saat ini untuk label judul dan penulis. Jika perubahan metadata historis kelak perlu dibedakan, perubahan itu memerlukan kebijakan pelaporan tambahan.

### Konsistensi saat beberapa petugas bekerja

Pembentukan pinjaman memeriksa anggota lalu eksemplar dalam transaksi. Gunakan mekanisme konkurensi basis data agar dua permintaan untuk anggota yang sama tidak melewati batas aktif dan dua permintaan untuk kode yang sama tidak membentuk pinjaman ganda. Terapkan pula batasan basis data untuk maksimal satu pinjaman aktif per eksemplar. Pengembalian dan perubahan kondisi memakai kontrol konkurensi atas eksemplar yang sama. Blokir dan pengarsipan anggota dikoordinasikan dengan validasi checkout agar permintaan memakai status anggota yang berlaku saat disimpan. Jika penyimpanan gagal, perubahan pinjaman dan status eksemplar dibatalkan bersama.

Satu upaya penyimpanan memiliki identitas permintaan unik. Pengulangan data yang sama setelah gangguan jaringan mengembalikan hasil awal. Penggunaan ulang identitas dengan data berbeda ditolak. Jika validasi gagal karena transaksi petugas lain, muat status terbaru untuk membantu petugas melanjutkan.

## 11. Kebutuhan nonfungsional

| Aspek | Persyaratan MVP |
|---|---|
| Kinerja | Sasaran P95 ≤2 detik untuk pencarian katalog dan transaksi sirkulasi pada staging. Gunakan dataset uji awal 10.000 judul, 20.000 eksemplar, 50.000 pinjaman historis, serta 10 sesi staf simultan. Dokumentasikan mesin uji, jumlah sampel, dan hasil. |
| Keamanan akses | Gunakan HTTPS pada lingkungan bersama, hash kata sandi dan sesi yang dapat dicabut, pembatasan percobaan login, serta otorisasi di server. Laporan dan endpoint staf memerlukan autentikasi. |
| Privasi | Katalog publik berisi data koleksi. Batasi data anggota pada kebutuhan layanan dan batasi isi log. Sepakati masa simpan data identitas, audit, riwayat, dan ekspor sebelum penggunaan dengan data anggota sungguhan. |
| Aksesibilitas | Sirkulasi dapat dijalankan dengan keyboard. Kontrol form memiliki label dan fokus terlihat. Status memiliki label teks. Katalog tetap dapat digunakan pada ponsel. |
| Pencadangan | Cadangkan basis data setidaknya harian pada pilot dan lakukan satu uji pemulihan sebelum rilis. Target awal kehilangan data maksimal 24 jam dan pemulihan maksimal 4 jam. |
| Operasional | Catat kegagalan aplikasi dan transaksi dengan identitas permintaan, waktu, dan tipe aksi. Pelaksana operasional dapat menelusuri kegagalan tanpa menyalin kata sandi atau informasi kontak ke log. |

## 12. Uji penerimaan

| ID | Skenario | Hasil yang harus terlihat |
|---|---|---|
| UAT-01 | Buat satu judul dengan tiga eksemplar, lalu pinjam satu. | Katalog menunjukkan dua tersedia. Riwayat menunjuk kode salinan yang dipinjam. |
| UAT-02 | Tambah kategori “Sejarah” lalu “ sejarah ”. Tambah eksemplar dengan kode yang sudah dipakai walaupun arsip. | Kedua duplikasi ditolak. Data awal tetap dapat ditemukan. |
| UAT-03 | Anggota mempunyai tiga pinjaman aktif lalu mencoba meminjam lagi. | Peminjaman keempat ditolak. |
| UAT-04 | Kirim dua checkout bersamaan untuk anggota dengan satu slot tersisa dan dua eksemplar berbeda. | Satu permintaan diterima. Jumlah aktif tidak melebihi tiga. |
| UAT-05 | Dua petugas mengonfirmasi peminjaman untuk eksemplar yang sama. | Satu transaksi aktif terbentuk dan petugas kedua menerima status terbaru. |
| UAT-06 | Respons peminjaman pertama putus setelah data tersimpan. Kirim ulang permintaan yang sama. | Hasil awal ditampilkan kembali dengan satu transaksi tersimpan. |
| UAT-07 | Ajukan peminjaman dengan anggota terblokir, kedaluwarsa, atau memiliki pinjaman aktif yang terlambat. | Seluruh upaya ditolak dengan alasan yang tepat. Pengembalian pinjaman aktif tetap dapat dilakukan. |
| UAT-08 | Kembalikan buku tepat di tanggal jatuh tempo, lalu uji contoh lain sesudah pergantian hari WIB. | Yang pertama tepat waktu. Yang kedua tercatat terlambat satu hari. |
| UAT-09 | Kembalikan eksemplar dengan kondisi rusak, lalu coba kembalikan lagi. | Kondisi Rusak serta catatan tersimpan. Upaya kedua tidak menciptakan pengembalian tambahan. Katalog tetap mencatat nol salinan tersedia untuk eksemplar tersebut. |
| UAT-10 | Arsipkan eksemplar yang sedang dipinjam. Setelah dikembalikan, arsipkan eksemplar lalu judulnya. | Upaya pertama ditolak. Pengarsipan berikutnya menghapus judul dari katalog publik jika sudah tidak memiliki salinan aktif dan riwayat masih dapat dibuka. |
| UAT-11 | Ubah kebijakan dari tujuh menjadi lima hari, lalu buat pinjaman baru. | Jatuh tempo pinjaman lama tetap dan pinjaman baru mengikuti lima hari. |
| UAT-12 | Pinjam pada 30 November dan kembalikan pada 2 Desember. Jalankan laporan November dan Desember. | Terhitung satu pinjam di November dan satu kembali di Desember. Data layar dan CSV sesuai. |
| UAT-13 | Gunakan akun petugas untuk membuka pengaturan admin. Akses laporan dan detail anggota tanpa login. | Ketiga akses ditolak oleh server. |
| UAT-14 | Simulasikan kegagalan saat checkout akan mengubah status eksemplar. | Pinjaman dan status tetap konsisten. Setelah kendala teratasi, percobaan baru dapat diselesaikan. |
| UAT-15 | Cari kata judul dengan kapitalisasi berbeda, cari ISBN tanpa tanda hubung, dan gabungkan filter kategori dengan tersedia. | Rekaman yang sesuai ditemukan. Judul yang tak memiliki eksemplar tersedia tidak muncul pada hasil filter tersedia. |

### Dataset acuan demo

| Data transaksi | Konsekuensi yang harus terlihat |
|---|---|
| Judul A memiliki eksemplar A-01 dan A-02. Judul B memiliki B-01. Semua tersedia pada awal demo. | Katalog menampilkan dua tersedia untuk Judul A dan satu untuk Judul B. |
| Anggota 001 meminjam A-01 dan B-01 pada 30 November. Anggota 002 meminjam A-02 pada 1 Desember. | Rekap November menunjukkan dua pinjaman. Rekap Desember menunjukkan satu pinjaman. Untuk periode gabungan, Judul A berada di urutan pertama dengan dua pinjaman. |
| A-01 kembali normal pada 2 Desember. B-01 dikembalikan rusak pada 2 Desember. A-02 masih dipinjam. | Rekap Desember menunjukkan dua pengembalian. Judul A memiliki satu tersedia, sedangkan Judul B nol. Pada 9 Desember, A-02 muncul sebagai pinjaman aktif terlambat satu hari. |

## 13. Urutan implementasi dan syarat rilis

| Tahap | Pekerjaan | Hasil yang bisa didemokan |
|---|---|---|
| 1. Fondasi | Login, peran, model data, dan data awal uji. | Admin dan petugas masuk dengan akses masing-masing. Katalog publik bisa diakses tanpa login. |
| 2. Koleksi dan anggota | Kategori, judul, eksemplar, anggota, dan validasi identitas. | Buat satu judul dengan beberapa salinan dan satu anggota, lalu tampilkan judul di katalog. |
| 3. Sirkulasi | Kebijakan, peminjaman, pengembalian, keterlambatan, kondisi, dan konkurensi. | Pinjam dan kembalikan eksemplar melalui kode. Ketersediaan katalog berubah sesuai hasil transaksi. |
| 4. Pelaporan | Dashboard, laporan, CSV, dan jejak aktivitas. | Petugas dapat merekap data dan mencocokkan CSV dengan tanggal transaksi. |
| 5. Pilot | Jalankan UAT, uji pemulihan, uji kinerja, dan simulasi meja layanan. | Satu rangkaian layanan berjalan dari tambah koleksi hingga laporan dengan pengguna dan perangkat pilot. |

**Syarat rilis MVP.** Semua skenario UAT lulus. Audit dan laporan cocok dengan dataset acuan. Admin berhasil memulihkan cadangan pada lingkungan uji. Target kinerja diperiksa pada staging. Pemilik perpustakaan menyetujui kebijakan layanan dan penggunaan data sebelum pilot dengan anggota sungguhan.

### Keputusan yang perlu dikonfirmasi sebelum pilot

| Keputusan | Asumsi awal | Dampak jika berubah |
|---|---|---|
| Jenis institusi, jam layanan, dan zona waktu | Satu lokasi, Asia/Jakarta. | Zona waktu memengaruhi tanggal jatuh tempo, batas periode, dan laporan hari ini. |
| Batas, durasi, dan penghitungan hari | Maksimal tiga salinan, tujuh hari kalender, dan blokir jika ada keterlambatan aktif. | Batas dan durasi sudah masuk pengaturan MVP. Kalender khusus memerlukan tambahan desain. |
| Penanganan pinjaman hilang | Tetap terbuka hingga prosedur penyelesaian disetujui. | Jika wajib saat pilot, alur penyelesaian perlu dipromosikan dari P1 ke MVP. |
| Impor koleksi lama dan kesiapan barcode | Data pilot dimasukkan manual. Perangkat dapat mengetik kode seperti keyboard. | Jika jumlah data awal besar, impor CSV menjadi persiapan pilot. |
| Retensi riwayat dan akses ekspor | Petugas dan admin dapat mengekspor data sesuai peran. Masa simpan disepakati institusi. | Dapat membutuhkan penyamaran identitas, akses ekspor yang lebih sempit, atau laporan agregat bagi peran tertentu. |

[SLiMS]: https://slims.web.id/web/pages/about/
[SLiMS-Docs]: https://slims.web.id/web/pages/docs/
[Kemendikdasmen]: https://perpustakaan.kemendikdasmen.go.id/slims
[Koha]: https://koha-community.org/manual/25.11/en/html/implementation_checklist.html#circulation-configuration
[Evergreen]: https://docs.evergreen-ils.org/docs/latest/opac/using_the_public_access_catalog.html
[FOLIO-Inventory]: https://docs.folio.org/docs/metadata/inventory/
[FOLIO-Out]: https://docs.folio.org/docs/access/check-out/checkout/
[FOLIO-In]: https://docs.folio.org/docs/access/check-in/checkin/
[Alma]: https://knowledge.exlibrisgroup.com/Alma/Product_Documentation/010Alma_Online_Help_(English)/080Analytics/Alma_Analytics_Subject_Areas/Fulfillment
[Industri]: https://librarytechnology.org/LibrarySystemsReport/2026
[Survei]: https://librarytechnology.org/perceptions/2025/
