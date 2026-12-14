#import "diagram.typ": diagram-usecase, diagram-peminjaman, diagram-pengunjung, diagram-erd, pas

#let judul-aplikasi = "Ruang Pustaka"
#let subjudul = "Sistem Informasi Perpustakaan Berbasis Web"
#let nama-kelompok = "Digendong Leon"
#let anggota = (
  ("Hartmann Kanisius Galla' Massang", "5025241160"),
  ("Lyonel Oliver Dwiputra", "5025241145"),
  ("Hosea Felix Sanjaya", "5025241177"),
)
#let mata-kuliah = "Pemrograman Berbasis Kerangka Kerja (PBKK)"
#let kelas = "PBKK D"
#let dosen = "Fajar Baskoro, S.Kom., M.T."
#let departemen = "Departemen Teknik Informatika"
#let kampus = "Institut Teknologi Sepuluh Nopember"
#let tahun = "2026"
#let url-deploy = "https://arthamna-project.me/pbkk"
#let url-github = "https://github.com/Pascalllllll/FP-PBKK"

#let perlu(isi) = block(
  width: 100%, inset: 10pt, radius: 0pt,
  fill: rgb("#fff4d6"), stroke: 0.8pt + rgb("#c99400"),
)[#set par(first-line-indent: 0pt)
  #text(weight: "bold")[[PERLU DIPERBARUI]] #isi]

#set document(title: "Laporan Final Project — " + judul-aplikasi)
#set text(font: "Times New Roman", size: 12pt, lang: "id")
#set page(paper: "a4", margin: (left: 4cm, right: 3cm, top: 3cm, bottom: 3cm))
#set par(justify: true, leading: 0.9em, spacing: 1.3em, first-line-indent: (amount: 1.25cm, all: true))
#set heading(numbering: (..n) => {
  let n = n.pos()
  if n.len() == 1 { "BAB " + numbering("I", n.at(0)) } else { numbering("1.1", ..n) }
})
#show heading: set text(size: 12pt)
#show heading: it => { it; v(0.4em) }
#show heading.where(level: 1): it => {
  pagebreak(weak: true)
  set align(center)
  set text(size: 14pt, weight: "bold")
  if it.numbering != none {
    block(below: 0.3em, counter(heading).display(it.numbering))
  }
  block(below: 1.4em, upper(it.body))
}
#set figure(gap: 0.8em)
#show figure.caption: set text(size: 11pt)
#show figure.where(kind: table): set figure.caption(position: top)
#show figure.where(kind: table): set block(breakable: true)
#set table(stroke: 0.5pt, inset: 6pt)
#show table: set text(size: 10.5pt)
#show table: set par(justify: false, first-line-indent: 0pt)
#show raw.where(block: true): it => block(
  width: 100%, inset: 8pt, fill: luma(245), stroke: 0.5pt + luma(200),
)[#set text(size: 9pt); #set par(justify: false); #it]
#set list(indent: 0.6cm)
#set enum(indent: 0.6cm)

#page(numbering: none)[
  #set align(center)
  #set par(first-line-indent: 0pt, justify: false)
  #v(1cm)
  #text(14pt, weight: "bold")[LAPORAN FINAL PROJECT]
  #v(0.2cm)
  #text(13pt, weight: "bold")[#upper(mata-kuliah)]
  #v(1.4cm)
  #text(20pt, weight: "bold")[#judul-aplikasi]
  #v(0.2cm)
  #text(14pt)[#subjudul]
  #v(2.2cm)
  #image("../03_DOKUMENTASI/LAMBANG ITS.png", width: 4cm)
  #v(2cm)
  Disusun oleh: #linebreak()
  #text(weight: "bold")[#nama-kelompok]
  #v(0.3cm)
  #table(
    columns: (auto, auto), stroke: none, align: (left, left), inset: 3pt,
    ..anggota.map(((n, r)) => (n, r)).flatten(),
  )
  #v(0.6cm)
  Kelas #kelas #linebreak()
  Dosen Pengampu: #dosen
  #v(1fr)
  #text(weight: "bold")[
    #upper(departemen) #linebreak()
    #upper(kampus) #linebreak()
    #tahun
  ]
]

#set page(numbering: "i")
#counter(page).update(1)

#heading(numbering: none, outlined: false)[Daftar Isi]
#outline(title: none, depth: 2, indent: auto)

#heading(numbering: none, outlined: false)[Daftar Gambar]
#outline(title: none, target: figure.where(kind: image))

#heading(numbering: none, outlined: false)[Daftar Tabel]
#outline(title: none, target: figure.where(kind: table))

#set page(numbering: "1")
#counter(page).update(1)

= Pendahuluan

== Latar Belakang

Perpustakaan, baik di lingkungan kampus maupun sekolah, mengelola ratusan hingga ribuan buku yang dipinjam dan dikembalikan setiap hari. Pada banyak perpustakaan kecil, pencatatan sirkulasi masih dilakukan di buku besar atau lembar kerja. Cara ini menimbulkan beberapa masalah: petugas sulit mengetahui eksemplar mana yang sedang tersedia di rak, keterlambatan pengembalian baru diketahui ketika dicek manual, anggota yang sedang bermasalah (misalnya masih memegang buku terlambat) tetap bisa meminjam lagi, dan pembuatan laporan bulanan memakan waktu lama.

Pengunjung juga tidak memiliki cara untuk memeriksa apakah sebuah buku ada di perpustakaan dan sedang tersedia tanpa datang langsung dan bertanya ke petugas.

Berdasarkan permasalahan tersebut, kelompok kami membangun *Ruang Pustaka*, sebuah sistem informasi perpustakaan berbasis web menggunakan kerangka kerja Laravel. Aplikasi ini menyediakan katalog publik yang dapat diakses siapa saja, serta panel staf untuk mencatat peminjaman dan pengembalian, mengelola koleksi dan anggota, memantau keterlambatan, dan membuat laporan sirkulasi. Aplikasi dirancang agar dapat digunakan dengan nyaman, baik di komputer meja petugas maupun di ponsel.

== Rumusan Masalah

+ Bagaimana merancang sistem informasi perpustakaan yang mencakup pengelolaan buku, kategori, eksemplar, anggota, peminjaman, dan pengembalian?
+ Bagaimana menerapkan aturan sirkulasi (batas jumlah pinjaman, lama pinjam, blokir anggota, dan masa berlaku keanggotaan) secara otomatis sehingga petugas tidak perlu memeriksanya satu per satu?
+ Bagaimana membatasi akses fitur berdasarkan peran pengguna (Admin dan Petugas)?
+ Bagaimana menyajikan antarmuka yang mudah dipahami dan responsif di desktop maupun perangkat seluler?

== Tujuan

+ Membangun aplikasi web perpustakaan dengan fitur CRUD untuk judul buku, kategori, eksemplar, anggota, dan akun staf menggunakan Laravel.
+ Mengotomatisasi pemeriksaan kelayakan peminjaman dan perhitungan jatuh tempo berdasarkan kebijakan sirkulasi yang dapat diatur Admin.
+ Menerapkan autentikasi, otorisasi berbasis peran, dan validasi masukan di sisi klien maupun server.
+ Menyediakan dashboard, laporan sirkulasi, laporan keterlambatan, dan judul terpopuler yang dapat diunduh dalam format CSV.
+ Menghasilkan tampilan yang responsif untuk desktop dan perangkat seluler.

== Batasan Masalah

+ Aplikasi ditujukan untuk satu perpustakaan dengan dua peran staf: Admin dan Petugas. Pengunjung hanya dapat melihat katalog tanpa perlu masuk.
+ Sistem tidak menangani denda berbentuk uang. Keterlambatan dicatat dalam satuan hari dan menjadi syarat untuk menolak peminjaman baru.
+ Pemindaian kode eksemplar diasumsikan dilakukan dengan pemindai kode batang yang bekerja seperti papan ketik, atau diketik manual.


== Manfaat

Bagi petugas, aplikasi mempercepat pencatatan sirkulasi dan mengurangi kesalahan karena aturan peminjaman diperiksa otomatis. Bagi pengelola perpustakaan, laporan dan jejak audit memudahkan pemantauan. Bagi pengunjung, katalog publik memungkinkan pengecekan ketersediaan buku sebelum datang ke perpustakaan.

= Analisis Kebutuhan dan Landasan Teori

== Deskripsi Sistem

Ruang Pustaka terdiri dari dua bagian utama. Bagian pertama adalah *katalog publik* di alamat utama aplikasi, yang menampilkan daftar judul buku beserta jumlah eksemplar yang tersedia dan lokasi raknya. Bagian kedua adalah *panel staf* di bawah alamat `/staf`, yang hanya dapat dibuka setelah masuk (login). Di panel staf, petugas mencatat transaksi sirkulasi dan mengelola data, sedangkan Admin juga dapat mengubah kebijakan sirkulasi, mengelola akun staf, dan membaca log audit.

Sistem membedakan *judul* (data bibliografis sebuah buku, misalnya "Bumi Manusia") dan *eksemplar* (salinan fisik buku tersebut yang memiliki kode unik, misalnya BP-0101). Satu judul dapat memiliki banyak eksemplar, dan yang dipinjam oleh anggota adalah eksemplar.

== Analisis Pengguna

#figure(
  table(
    columns: (auto, 1fr),
    align: (left, left),
    table.header([*Aktor*], [*Deskripsi dan hak akses*]),
    [Pengunjung], [Siapa saja tanpa login. Dapat mencari dan menyaring judul di katalog, serta melihat detail judul, ketersediaan, dan lokasi rak.],
    [Petugas], [Staf perpustakaan. Dapat melihat dashboard, mencatat peminjaman dan pengembalian, mengelola judul, eksemplar, kategori, dan anggota, serta melihat dan mengunduh laporan.],
    [Admin], [Memiliki semua hak Petugas, ditambah mengatur kebijakan sirkulasi, mengelola akun staf, dan membaca log audit.],
  ),
  caption: [Aktor dan hak akses],
)

== Kebutuhan Fungsional

#figure(
  table(
    columns: (auto, 1fr, auto),
    align: (center, left, left),
    table.header([*Kode*], [*Kebutuhan*], [*Aktor*]),
    [F01], [Sistem menampilkan katalog judul dengan pencarian (judul, penulis, ISBN), saringan kategori, saringan "hanya yang tersedia", dan pengurutan.], [Pengunjung],
    [F02], [Sistem menampilkan detail judul beserta jumlah eksemplar tersedia dan lokasi raknya.], [Pengunjung],
    [F03], [Staf dapat masuk dan keluar. Akun nonaktif ditolak, dan percobaan masuk dibatasi.], [Petugas, Admin],
    [F04], [Sistem menampilkan dashboard berisi ringkasan koleksi, pinjaman aktif dan terlambat, aktivitas hari ini, dan eksemplar yang perlu perhatian.], [Petugas, Admin],
    [F05], [Staf mencatat peminjaman. Sistem memeriksa kelayakan anggota dan status eksemplar, lalu menghitung jatuh tempo.], [Petugas, Admin],
    [F06], [Staf mencatat pengembalian beserta kondisi buku (normal atau rusak). Catatan wajib diisi jika rusak.], [Petugas, Admin],
    [F07], [Staf menambah, melihat, mengubah, dan mengarsipkan judul buku. ISBN ganda diperingatkan.], [Petugas, Admin],
    [F08], [Staf menambah eksemplar, mengubah kondisinya (tersedia, rusak, hilang), dan mengarsipkannya.], [Petugas, Admin],
    [F09], [Staf menambah, mengganti nama, dan mengarsipkan kategori.], [Petugas, Admin],
    [F10], [Staf mendaftarkan, mengubah, memblokir, membuka blokir, dan mengarsipkan anggota.], [Petugas, Admin],
    [F11], [Sistem menyediakan laporan sirkulasi per rentang tanggal, laporan pinjaman terlambat, dan judul terpopuler, yang dapat diunduh sebagai CSV.], [Petugas, Admin],
    [F12], [Admin mengatur batas jumlah pinjaman dan lama pinjam.], [Admin],
    [F13], [Admin menambah akun staf, mengatur ulang kata sandi, serta mengaktifkan atau menonaktifkan akun.], [Admin],
    [F14], [Admin membaca log audit yang dapat disaring menurut jenis tindakan.], [Admin],
  ),
  caption: [Kebutuhan fungsional],
)

== Kebutuhan Non-Fungsional

+ *Responsif*: seluruh halaman dapat digunakan pada lebar layar 320 piksel (ponsel kecil) hingga desktop tanpa harus menggeser halaman ke samping.
+ *Keamanan*: halaman staf hanya dapat diakses setelah login, fitur Admin ditolak untuk Petugas (HTTP 403), setiap formulir dilindungi token CSRF, dan percobaan login dibatasi 10 kali per menit.
+ *Validasi*: setiap masukan divalidasi di server. Formulir juga memberi pesan galat di sisi klien sebelum dikirim.
+ *Kemudahan penggunaan*: pesan kesalahan menjelaskan penyebab dan langkah perbaikannya dalam bahasa Indonesia, dan tersedia tema terang dan gelap.
+ *Aksesibilitas*: tersedia tautan "Lewati ke konten utama", pengumuman status untuk pembaca layar (`aria-live`), dan ukuran target sentuh minimal 44 piksel pada perangkat sentuh.

== Landasan Teori

=== Laravel dan Pola MVC

Laravel adalah kerangka kerja aplikasi web berbahasa PHP yang menerapkan pola _Model–View–Controller_ (MVC). Pola ini memisahkan logika data (model), tampilan (view), dan pengendali alur permintaan (controller/route) sehingga kode lebih mudah dikembangkan dan diuji @laravel. Laravel menyediakan fitur bawaan seperti _routing_, _middleware_, validasi, manajemen sesi, perlindungan CSRF, _migration_, dan Eloquent ORM untuk mengakses basis data. Proyek ini menggunakan Laravel versi 13 dengan PHP 8.3 atau lebih baru.

=== Blade Templating

Blade adalah mesin templat milik Laravel yang memungkinkan penulisan tampilan HTML dengan sintaks ringkas, seperti `@if`, `@foreach`, dan komponen yang dapat digunakan ulang (`<x-tombol>`, `<x-panel>`) @laravel. Komponen Blade dipakai untuk menjaga konsistensi tampilan di seluruh halaman.

=== Tailwind CSS dan Vite

Tailwind CSS adalah kerangka kerja CSS berbasis _utility class_, yaitu kelas-kelas kecil yang masing-masing mengatur satu properti tampilan. Tailwind menyediakan awalan _breakpoint_ (misalnya `sm:`, `lg:`) untuk membuat tata letak responsif @tailwind. Vite digunakan sebagai alat _build_ untuk menggabungkan dan memperkecil berkas CSS dan JavaScript @vite.

=== Desain Web Responsif

Desain web responsif adalah pendekatan yang membuat satu halaman web menyesuaikan tata letaknya dengan ukuran layar menggunakan _media query_, tata letak fleksibel, dan gambar yang dapat menyesuaikan ukuran @marcotte.

=== MySQL

MySQL adalah sistem manajemen basis data relasional yang menyimpan data dalam tabel yang saling berelasi melalui kunci primer (_primary key_) dan kunci asing (_foreign key_). Laravel mendukung MySQL melalui konfigurasi koneksi, _migration_, dan Eloquent ORM @laravel.

=== Unified Modeling Language (UML) dan ERD

UML adalah bahasa pemodelan standar untuk menggambarkan sistem perangkat lunak. _Use case diagram_ menggambarkan interaksi aktor dengan fungsi sistem, sedangkan _activity diagram_ menggambarkan alur kerja sebuah proses @fowler. _Entity Relationship Diagram_ (ERD) menggambarkan entitas data, atributnya, dan relasi antar-entitas. Proyek ini menggunakan notasi _crow's foot_ untuk menunjukkan kardinalitas relasi.

=== Pengujian Black-Box

Pengujian _black-box_ menguji perangkat lunak berdasarkan spesifikasi fungsionalnya tanpa melihat struktur kode internal. Penguji memberikan masukan dan membandingkan keluaran yang dihasilkan dengan keluaran yang diharapkan. Teknik _equivalence partitioning_ membagi masukan menjadi kelompok valid dan tidak valid sehingga setiap kelompok cukup diwakili satu kasus uji @myers.

= Perancangan Sistem

== Use Case Diagram

@fig-usecase menggambarkan tiga aktor dan fungsi yang dapat mereka akses. Admin merupakan generalisasi dari Petugas, sehingga Admin mewarisi semua _use case_ Petugas. Relasi «include» menunjukkan langkah yang selalu dijalankan sebagai bagian dari _use case_ lain, misalnya pencatatan peminjaman selalu memeriksa kelayakan anggota dan status eksemplar. Relasi «extend» menunjukkan langkah opsional, misalnya mengekspor laporan ke CSV dari halaman laporan.

#figure(
  pas(diagram-usecase),
  caption: [Use case diagram Ruang Pustaka],
) <fig-usecase>

== Activity Diagram

Ada dua _activity diagram_, masing-masing untuk satu jenis pengguna. Keduanya memakai dua jalur (_swimlane_): kiri untuk tindakan pengguna, kanan untuk tanggapan sistem.

@fig-activity menggambarkan proses peminjaman buku oleh petugas, yaitu proses utama sistem. Petugas memasukkan nomor atau nama anggota, lalu sistem mencari data anggota dan memeriksa kelayakannya. Peminjaman ditolak jika anggota diarsipkan, diblokir, masa keanggotaannya habis, masih memegang buku yang terlambat, atau sudah mencapai batas pinjaman. Jika anggota memenuhi syarat, petugas memindai kode eksemplar. Jika eksemplar tidak tersedia, sistem menampilkan statusnya dan eksemplar lain dari judul yang sama yang masih tersedia. Setelah petugas mengonfirmasi, sistem menyimpan transaksi dan menghitung jatuh tempo.

#figure(
  pas(diagram-peminjaman),
  caption: [Activity diagram proses peminjaman buku oleh petugas],
) <fig-activity>

@fig-activity-pengunjung menggambarkan pengunjung yang mencari buku lewat katalog tanpa perlu masuk. Pengunjung membuka katalog, lalu mengisi kata kunci, kategori, atau saringan "hanya yang tersedia". Jika pencarian tidak menemukan judul, sistem menampilkan pesan kosong dan tombol untuk menghapus saringan. Setelah memilih judul, pengunjung melihat jumlah eksemplar yang tersedia beserta letak raknya. Jika ada salinan tersedia, pengunjung mencatat letak rak lalu datang ke perpustakaan. Jika tidak ada, pengunjung kembali mencari judul lain. Peminjaman tetap dicatat oleh petugas di meja layanan, sehingga alur ini berhenti pada informasi letak buku.

#figure(
  pas(diagram-pengunjung),
  caption: [Activity diagram pencarian buku oleh pengunjung],
) <fig-activity-pengunjung>

== Entity Relationship Diagram

@fig-erd menunjukkan rancangan basis data yang terdiri dari delapan tabel. Relasi utama adalah kategori–judul–eksemplar–peminjaman, dengan peminjaman juga terhubung ke anggota (peminjam) dan staf (petugas yang melayani dan menerima). Tabel staf juga direlasikan dengan log_audit, kebijakan, dan anggota (staf yang memblokir).

#figure(
  pas(diagram-erd),
  caption: [Entity relationship diagram],
) <fig-erd>

#figure(
  table(
    columns: (auto, 1fr),
    align: (left, left),
    table.header([*Tabel*], [*Keterangan*]),
    [kategori], [Kelompok judul, misalnya Sastra atau Sejarah. Dapat diarsipkan.],
    [judul], [Data bibliografis buku: judul, penulis, penerbit, tahun, edisi, ISBN, deskripsi.],
    [eksemplar], [Salinan fisik sebuah judul dengan kode unik, lokasi rak, dan status (tersedia, dipinjam, rusak, hilang, diarsipkan).],
    [anggota], [Peminjam: nomor anggota, kontak, masa berlaku, serta data blokir dan arsip.],
    [peminjaman], [Transaksi sirkulasi: eksemplar, anggota, tanggal pinjam, jatuh tempo, tanggal kembali, kondisi saat kembali, dan staf yang melayani.],
    [staf], [Akun pengguna panel staf dengan peran Admin atau Petugas.],
    [kebijakan], [Batas jumlah pinjaman aktif per anggota dan lama pinjam dalam hari.],
    [log_audit], [Catatan tindakan penting staf yang hanya dapat dibaca.],
  ),
  caption: [Deskripsi tabel basis data],
)

Penghapusan data dirancang sebagai *pengarsipan* (kolom `diarsipkan_pada`), bukan penghapusan permanen. Dengan begitu, riwayat peminjaman lama tetap utuh walaupun judul, eksemplar, atau anggota terkait sudah tidak aktif.

== Rancangan UI/UX

Rancangan antarmuka mengikuti beberapa prinsip berikut.

+ *Navigasi yang jelas.* Panel staf menggunakan _sidebar_ yang mengelompokkan menu menjadi Sirkulasi, Pengelolaan, dan Admin. Pada layar di bawah 1024 piksel, _sidebar_ berubah menjadi menu geser yang dibuka dengan tombol "Menu".
+ *Alur kerja bertahap.* Halaman peminjaman dibagi menjadi langkah 1 (anggota) dan langkah 2 (eksemplar), sehingga petugas tidak dapat memindai buku sebelum kendala anggota diselesaikan.
+ *Pesan yang menjelaskan tindakan.* Setiap penolakan menyebutkan penyebab dan langkah selanjutnya, misalnya "Sekar Ayuningtyas sedang diblokir. Buka blokir di halaman anggota bila masalahnya sudah selesai."
+ *Konsistensi.* Tombol, panel, label status, dan formulir dibuat sebagai komponen Blade sehingga tampil seragam.
+ *Tema terang dan gelap.* Pengguna dapat memilih tema. Pilihan disimpan di peramban, dan secara bawaan mengikuti pengaturan sistem operasi.
+ *Responsif.* Tabel daftar menyembunyikan kolom sekunder di layar kecil dan memindahkan informasinya ke kolom utama. Tabel riwayat dan log audit berubah menjadi susunan kartu pada lebar di bawah 640 piksel.

= Implementasi Sistem

== Lingkungan dan Teknologi

#figure(
  table(
    columns: (auto, 1fr),
    align: (left, left),
    table.header([*Komponen*], [*Teknologi*]),
    [Framework], [Laravel 13 (PHP 8.3+)],
    [Frontend], [HTML5, Blade, Tailwind CSS 4, JavaScript (modul ES tanpa pustaka tambahan)],
    [Build tool], [Vite 8 dengan plugin Laravel],
    [Backend], [PHP (Laravel routing, middleware, validasi, sesi)],
    [Basis data], [MySQL (rancangan pada @fig-erd). Lihat Subbab 4.4 untuk status implementasinya.],
    [Server], [`php artisan serve` (pengembangan); versi daring di #link(url-deploy)],
  ),
  caption: [Lingkungan dan teknologi],
)

Ketentuan tugas menyebutkan Bootstrap 5 sebagai pustaka frontend. Proyek ini memakai Tailwind CSS, yang juga merupakan kerangka kerja CSS untuk membangun tampilan responsif.

== Struktur Proyek

```
01_SOURCE_CODE/aplikasi-web/
├── app/
│   ├── Http/Middleware/SesiDemo.php   # pemeriksaan login & peran
│   └── Support/DataContoh.php         # sumber data & aturan bisnis
├── resources/
│   ├── css/app.css                    # token warna, tema, komponen
│   ├── js/modul/                      # navigasi, validasi formulir, tema, dialog
│   └── views/
│       ├── components/                # komponen Blade (tombol, panel, dll.)
│       ├── katalog/                   # halaman publik
│       └── staf/                      # panel staf
└── routes/web.php                     # seluruh rute dan pengendali
```

== Implementasi Backend

=== Routing dan Middleware

Seluruh rute didefinisikan di `routes/web.php`. Rute panel staf dikelompokkan dengan awalan `staf` dan dilindungi middleware `sesi.demo`. Middleware ini mengalihkan pengguna yang belum login ke halaman masuk, dan menolak dengan kode 403 jika peran pengguna tidak sesuai.

```php
public function handle(Request $request, Closure $next, ?string $peran = null): Response
{
    $akun = DataContoh::akun($request->session()->get('akun_demo'));

    if (! $akun || ! $akun->aktif) {
        $request->session()->forget('akun_demo');
        return redirect()->guest(route('masuk'));
    }

    abort_if($peran !== null && $akun->peran !== $peran, 403);

    return $next($request);
}
```

Rute khusus Admin dibungkus dengan `middleware('sesi.demo:Admin')`, sehingga Petugas yang membuka halaman pengaturan mendapat halaman galat 403.

=== Aturan Sirkulasi

Kelayakan anggota diperiksa oleh satu fungsi yang dipakai baik saat menampilkan halaman peminjaman maupun saat menyimpan transaksi. Dengan begitu, aturan yang ditampilkan dan aturan yang ditegakkan selalu sama.

```php
public static function hambatanPinjam(Fluent $anggota): ?string
{
    return match (true) {
        $anggota->status === 'diarsipkan' => 'diarsipkan',
        $anggota->status === 'diblokir' => 'diblokir',
        $anggota->status === 'kedaluwarsa' => 'kedaluwarsa',
        $anggota->terlambat_sekarang->isNotEmpty() => 'terlambat',
        $anggota->sisa_kuota === 0 => 'batas',
        default => null,
    };
}
```

Jatuh tempo dihitung dari tanggal hari ini ditambah `lama_pinjam` pada kebijakan (bawaan 7 hari). Batas pinjaman aktif bawaan adalah 3 eksemplar per anggota.

=== Validasi dan Pencegahan Transaksi Ganda

Setiap formulir divalidasi dengan `$request->validate()` beserta pesan berbahasa Indonesia (`lang/id/validation.php`). Contoh aturan untuk judul buku:

```php
$aturanJudul = fn () => [
    'judul'    => ['required', 'string', 'max:200'],
    'penulis'  => ['required', 'string', 'max:150'],
    'kategori' => ['required', Rule::in(DataContoh::kategoriAktif()->all())],
    'isbn'     => ['nullable', 'string', 'max:20', 'regex:/^[0-9Xx\s-]+$/'],
    'tahun'    => ['nullable', 'integer', 'between:1500,'.DataContoh::hariIni()->year],
];
```

Formulir peminjaman dan pengembalian menyertakan `id_permintaan` (UUID) yang dicatat di sesi setelah diproses. Jika formulir yang sama terkirim dua kali, misalnya karena tombol ditekan dua kali, transaksi kedua tidak dicatat dan pengguna mendapat pemberitahuan.

=== Ekspor CSV

Laporan diunduh sebagai CSV dengan penanda UTF-8 agar terbaca benar di Excel. Nilai yang diawali karakter `=`, `+`, `-`, atau `@` diberi awalan tanda petik, untuk mencegah _CSV injection_ (rumus berbahaya yang dijalankan saat berkas dibuka di aplikasi lembar kerja).

== Implementasi Database

// #perlu[
//   Bagian ini menjelaskan kondisi aplikasi saat laporan ditulis. Perbarui setelah database MySQL dipasang: tambahkan konfigurasi `.env`, daftar _migration_ dan _model_ Eloquent, _seeder_, serta ekspor `02_DATABASE/database.sql`.
// ]

Pada versi saat ini, aplikasi baru memakai database (SQLite) untuk tabel bawaan Laravel, yaitu sesi, _cache_, dan antrean. Data perpustakaan (judul, eksemplar, kategori, anggota, peminjaman, akun staf, kebijakan, dan log audit) masih berasal dari kelas `App\Support\DataContoh` sebagai data contoh di dalam kode.

Akibatnya, operasi tambah, ubah, dan arsip sudah melewati validasi dan menampilkan pesan berhasil, tetapi perubahannya belum tersimpan permanen. Hal ini terlihat pada pengujian: anggota baru yang berhasil didaftarkan tidak muncul ketika dicari kembali (Subbab 5.4).

Rancangan tabel MySQL yang akan dipakai sudah dibuat dalam bentuk ERD (@fig-erd) dengan delapan tabel. Jumlah ini memenuhi ketentuan minimal lima tabel yang saling berelasi.

== Implementasi CRUD

#figure(
  table(
    columns: (auto, auto, auto, auto, auto),
    align: (left, center, center, center, center),
    table.header([*Data*], [*Create*], [*Read*], [*Update*], [*Delete (arsip)*]),
    [Judul buku], [✓], [✓], [✓], [✓],
    [Eksemplar], [✓], [✓], [✓ (kondisi)], [✓],
    [Kategori], [✓], [✓], [✓ (nama)], [✓],
    [Anggota], [✓], [✓], [✓ (data, blokir)], [✓],
    [Akun staf], [✓], [✓], [✓ (sandi, status)], [— (nonaktif)],
    [Peminjaman], [✓], [✓], [✓ (pengembalian)], [—],
    [Kebijakan], [—], [✓], [✓], [—],
  ),
  caption: [Cakupan operasi CRUD per data],
)

Penghapusan diterapkan sebagai pengarsipan dengan syarat tertentu: kategori hanya dapat diarsipkan jika tidak memiliki judul aktif, judul hanya dapat diarsipkan setelah semua eksemplarnya diarsipkan, eksemplar yang sedang dipinjam tidak dapat diarsipkan, dan anggota hanya dapat diarsipkan setelah semua pinjamannya dikembalikan.

// #perlu[Setelah database dipasang, pastikan setiap operasi pada tabel di atas benar-benar mengubah data di MySQL, lalu jalankan ulang pengujian T09, T13, T17, dan T19.]

== Autentikasi dan Otorisasi

Staf masuk melalui halaman `/masuk`. Akun yang dinonaktifkan Admin ditolak dengan pesan yang jelas, dan rute login dibatasi 10 percobaan per menit (`throttle:10,1`). Setelah login berhasil, identitas sesi dibuat ulang (`session()->regenerate()`) untuk mencegah _session fixation_. Otorisasi dilakukan oleh middleware pada Subbab 4.3.1. Di sisi tampilan, menu Pengaturan hanya muncul untuk Admin.

#table(
  columns: (1fr, 1fr, 1.5fr),
  align: left,
  table.header(
    [*Akun demo lokal*],
    [*Kata sandi*],
    [*Role/status*],
  ),
  [`admin`], [`PustakaDemo2026!`], [Admin aktif],
  [`rina.wulandari`], [`PustakaDemo2026!`], [Petugas aktif],
  [`dewi.anggraini`], [`PustakaDemo2026!`], [Petugas nonaktif; login ditolak],
)

// #perlu[Akun demo saat ini menerima kata sandi apa pun. Setelah tabel `staf` dibuat, kata sandi harus disimpan dalam bentuk _hash_ (`Hash::make`) dan diperiksa saat login.]

== Implementasi Frontend

Seluruh tangkapan layar tersedia di folder `03_DOKUMENTASI/Screenshot`, dalam versi desktop (1440 piksel) dan seluler (390 piksel). Pada setiap gambar berikut, bagian kiri adalah tampilan desktop dan bagian kanan adalah tampilan seluler.

#let layar(desktop, mobile, keterangan) = figure(
  grid(
    columns: (3fr, 1fr), gutter: 10pt, align: top,
    image("../03_DOKUMENTASI/Screenshot/desktop-" + desktop + ".png", width: 100%),
    image("../03_DOKUMENTASI/Screenshot/mobile-" + mobile + ".png", width: 100%),
  ),
  caption: keterangan,
)

=== Halaman Publik

Katalog dapat dibuka tanpa login. Pengunjung mencari judul, penulis, atau ISBN, menyaring menurut kategori atau hanya judul yang tersedia, lalu membuka detail judul untuk melihat jumlah eksemplar yang tersedia beserta lokasi raknya. Staf masuk ke panel melalui halaman masuk.

#layar("01-katalog", "01-katalog", [Katalog publik])
#layar("02-detail-judul", "02-detail-judul", [Detail judul dan ketersediaan eksemplar])
#layar("03-masuk", "03-masuk", [Halaman masuk staf])

=== Dashboard

Dashboard merangkum kondisi perpustakaan hari ini: jumlah judul aktif, eksemplar tersedia, pinjaman aktif dan terlambat, transaksi hari ini, daftar pinjaman terlambat, aktivitas terbaru, dan eksemplar yang rusak atau hilang.

#layar("04-dashboard", "04-dashboard", [Dashboard panel staf])

=== Sirkulasi

Halaman peminjaman memandu petugas dalam dua langkah, yaitu memilih anggota lalu memindai eksemplar, dan menampilkan jatuh tempo sebelum transaksi dikonfirmasi. Halaman pengembalian menampilkan data pinjaman dari kode eksemplar yang dipindai, termasuk keterlambatannya, dan meminta kondisi buku saat diterima.

#layar("05-peminjaman", "05-peminjaman", [Pencatatan peminjaman])
#layar("06-pengembalian", "06-pengembalian", [Pencatatan pengembalian])

=== Pengelolaan Koleksi

Daftar koleksi menampilkan setiap judul beserta ringkasan ketersediaan eksemplarnya. Halaman detail judul memuat daftar eksemplar dengan tombol ubah kondisi dan arsip, riwayat peminjaman, serta data bibliografis. Kategori dikelola di halaman tersendiri.

#layar("07-koleksi", "07-koleksi", [Daftar koleksi judul])
#layar("08-detail-koleksi", "08-detail-koleksi", [Detail judul di panel staf])
#layar("09-kategori", "09-kategori", [Pengelolaan kategori])

=== Pengelolaan Anggota

Daftar anggota menampilkan status (aktif, diblokir, kedaluwarsa, diarsipkan) dan jumlah pinjaman aktif terhadap batasnya. Halaman detail anggota menampilkan alasan blokir, pinjaman aktif, riwayat peminjaman, dan data kontak.

#layar("10-anggota", "10-anggota", [Daftar anggota])
#layar("11-detail-anggota", "11-detail-anggota", [Detail anggota])

=== Laporan

Laporan terdiri dari tiga tab: sirkulasi per rentang tanggal lengkap dengan grafik harian, pinjaman yang terlambat, dan judul terpopuler. Setiap laporan dapat diunduh sebagai berkas CSV.

#layar("12-laporan-sirkulasi", "12-laporan-sirkulasi", [Laporan sirkulasi])
#layar("13-laporan-terlambat", "13-laporan-terlambat", [Laporan pinjaman terlambat])
#layar("14-laporan-terpopuler", "14-laporan-terpopuler", [Laporan judul terpopuler])

=== Pengaturan (Admin)

Bagian pengaturan hanya dapat dibuka oleh Admin. Isinya pengaturan kebijakan sirkulasi, pengelolaan akun staf, dan log audit yang hanya dapat dibaca.

#layar("15-pengaturan-kebijakan", "15-pengaturan-kebijakan", [Pengaturan kebijakan sirkulasi])
#layar("16-pengaturan-staf", "16-pengaturan-staf", [Pengelolaan akun staf])
#layar("17-audit", "17-audit", [Log audit])

=== Navigasi Seluler

Pada layar kecil, menu samping disembunyikan dan dibuka melalui tombol "Menu" di bilah atas. Menu tampil sebagai panel geser di atas konten dan dapat ditutup dengan tombol silang, mengetuk area di luar menu, atau menekan tombol Escape.

#figure(
  grid(
    columns: (1fr, 1fr), gutter: 16pt,
    image("../03_DOKUMENTASI/Screenshot/mobile-04-dashboard.png", width: 100%),
    image("../03_DOKUMENTASI/Screenshot/mobile-18-menu-navigasi.png", width: 100%),
  ),
  caption: [Bilah atas seluler (kiri) dan menu navigasi yang terbuka (kanan)],
)

== Deployment

Aplikasi telah dipublikasikan dan dapat diakses di #link(url-deploy). Kode sumber tersedia di #link(url-github). Langkah menjalankan aplikasi secara lokal dijelaskan pada berkas `README.md` di folder utama proyek.

= Pengujian Sistem

== Metode Pengujian

Pengujian fungsional dilakukan dengan metode _black-box_ menggunakan teknik _equivalence partitioning_: untuk setiap fitur diuji minimal satu masukan valid dan satu masukan tidak valid. Pengujian dijalankan pada 13 Desember 2026 terhadap aplikasi yang berjalan secara lokal (`php artisan serve`). Peramban Google Chrome dikendalikan otomatis dengan Puppeteer: skrip mengisi formulir, mengirimkannya, lalu mencatat pesan dan halaman yang muncul.

Untuk menguji validasi server secara terpisah dari validasi peramban, sebagian besar formulir dikirim tanpa melalui pemeriksaan JavaScript. Validasi sisi klien diuji tersendiri pada kasus T02.

Pengujian responsif dilakukan dengan membuka 17 halaman pada lebar layar 320, 390, dan 1280 piksel. Pada setiap halaman diperiksa apakah ada elemen yang membuat halaman bergulir ke samping.

== Hasil Pengujian Fungsional

#figure(
  table(
    columns: (auto, 1.1fr, 1.4fr, 1.6fr, auto),
    align: (center, left, left, left, center),
    table.header([*ID*], [*Skenario*], [*Masukan*], [*Hasil yang diamati*], [*Status*]),
    [T01], [Login dengan akun valid], [admin], [Diarahkan ke dashboard "Selamat siang, Admin"], [Berhasil],
    [T02], [Login dengan isian kosong], [Nama pengguna & sandi kosong], [Formulir tidak terkirim; tampil "Wajib diisi." pada kedua isian], [Berhasil],
    [T03], [Login dengan pengguna tidak terdaftar], [tidakada], ["Nama pengguna atau kata sandi salah."], [Berhasil],
    [T04], [Login dengan akun nonaktif], [dewi.anggraini], ["Akun ini sudah dinonaktifkan. Hubungi admin perpustakaan."], [Berhasil],
    [T05], [Membuka panel staf tanpa login], [/staf/koleksi], [Dialihkan ke halaman masuk], [Berhasil],
    [T06], [Petugas membuka halaman khusus Admin], [rina.wulandari → /staf/pengaturan/kebijakan], [HTTP 403, "Bagian ini khusus admin"], [Berhasil],
    [T07], [Mencari di katalog publik], [q = Pramoedya], [Tampil 7 judul], [Berhasil],
    [T08], [Membuka detail judul], [/judul/bumi-manusia], [HTTP 200, judul "Bumi Manusia" dan daftar eksemplar], [Berhasil],
    [T09], [Menambah judul valid], [Judul, penulis, kategori Sastra, ISBN baru], ["Pemrograman Web dengan Laravel ditambahkan ke koleksi."], [Berhasil#super[\*]],
    [T10], [Menambah judul tanpa judul], [judul kosong], ["Judul wajib diisi."], [Berhasil],
    [T11], [Menambah judul dengan ISBN yang sudah dipakai], [ISBN 979-97312-3-2], ["ISBN ini sudah dipakai oleh “Bumi Manusia”. Periksa dulu apakah datanya sama."], [Berhasil],
    [T12], [Menambah kategori yang sudah ada], [Sastra], ["Kategori “Sastra” sudah ada."], [Berhasil],
    [T13], [Mendaftarkan anggota valid], [5025241099, Budi Santoso, berlaku 31-12-2027], ["Budi Santoso terdaftar dengan nomor 5025241099."], [Berhasil#super[\*]],
    [T14], [Mendaftarkan anggota dengan email salah], [bukan-email], ["Format email belum benar, contoh: nama\@contoh.id."], [Berhasil],
    [T15], [Peminjaman oleh anggota diblokir], [5025240031], ["Peminjaman tidak bisa dilanjutkan. Sekar Ayuningtyas sedang diblokir. …"], [Berhasil],
    [T16], [Meminjam eksemplar yang sedang dipinjam], [5025240017, BP-0102], ["Eksemplar BP-0102 sudah dipinjam. Pilih eksemplar lain."], [Berhasil],
    [T17], [Peminjaman valid], [5025240017, BP-0101], ["Bumi Manusia (BP-0101) dipinjam Dimas Prasetyo. Jatuh tempo Kamis, 17 Desember 2026."], [Berhasil#super[\*]],
    [T18], [Pengembalian rusak tanpa catatan], [BP-0207, kondisi rusak], ["Tulis kerusakannya, misalnya halaman lepas atau sampul sobek."], [Berhasil],
    [T19], [Pengembalian valid], [BP-0207, kondisi normal], ["Pulang (BP-0207) diterima dari Sekar Ayuningtyas. … Dikembalikan terlambat 9 hari."], [Berhasil#super[\*]],
    [T20], [Mengunduh laporan terlambat], [/staf/laporan/terlambat.csv], [HTTP 200, `text/csv`, 7 baris (1 kepala + 6 data)], [Berhasil],
    [T21], [Rentang laporan terbalik], [dari 10-12-2026, sampai 01-12-2026], ["Tanggal akhir harus sama dengan atau setelah tanggal awal."], [Berhasil],
    [T22], [Keluar lalu membuka panel staf], [tombol Keluar → /staf], [Dialihkan ke halaman masuk], [Berhasil],
  ),
  caption: [Hasil pengujian black-box],
) <tab-uji>

#text(size: 10.5pt)[#super[\*] Respons sistem sesuai harapan, tetapi perubahan data belum tersimpan permanen. Lihat Subbab 5.4.]

== Hasil Pengujian Responsif

Ketujuh belas halaman (katalog, detail judul, halaman masuk, dashboard, peminjaman, pengembalian, koleksi, detail koleksi, kategori, anggota, detail anggota, tiga halaman laporan, dan tiga halaman pengaturan) tidak memiliki elemen yang meluap ke samping pada lebar 320, 390, maupun 1280 piksel. Lebar halaman yang dapat digulir sama dengan lebar layar di semua kasus.

Selama pengujian ditemukan dua kekurangan tampilan seluler, dan keduanya sudah diperbaiki:
+ Judul "Ruang Pustaka" di bilah atas terpotong menjadi dua baris pada lebar 320 piksel.
+ Tabel log audit, laporan terlambat, dan riwayat peminjaman menyembunyikan kolom penting di luar layar. Tabel-tabel ini sekarang ditampilkan sebagai susunan kartu pada layar di bawah 640 piksel.

== Analisis Hasil

Dua puluh dua skenario pada @tab-uji menghasilkan respons yang sesuai harapan: validasi menolak masukan tidak valid dengan pesan yang jelas, aturan sirkulasi mencegah peminjaman yang melanggar kebijakan, dan pembatasan akses bekerja sesuai peran.

Pengujian juga menemukan satu kekurangan penting. Setelah T13, pencarian anggota "Budi" tidak menemukan anggota yang baru didaftarkan. Hal ini terjadi karena data perpustakaan belum disimpan di database (Subbab 4.4), sehingga skenario T09, T13, T17, dan T19 baru lolos pada tingkat validasi dan respons, belum pada tingkat penyimpanan data.

// #perlu[Setelah database MySQL dipasang, ulangi T09, T13, T17, dan T19, lalu tambahkan langkah verifikasi bahwa data yang ditambah atau diubah muncul kembali setelah halaman dimuat ulang.]

= Kesimpulan dan Saran

== Kesimpulan

+ Aplikasi Ruang Pustaka berhasil dibangun dengan Laravel 13, terdiri dari katalog publik dan panel staf yang mencakup pengelolaan judul, eksemplar, kategori, anggota, akun staf, peminjaman, pengembalian, laporan, dan log audit.
+ Aturan sirkulasi (status anggota, keterlambatan, batas pinjaman, dan status eksemplar) diperiksa otomatis dan konsisten antara tampilan dan proses penyimpanan, sebagaimana dibuktikan oleh skenario T15–T17.
+ Autentikasi, pembatasan peran Admin dan Petugas, serta validasi masukan berjalan sesuai harapan pada seluruh skenario uji.
+ Antarmuka responsif dan dapat digunakan pada lebar layar 320 piksel hingga desktop tanpa pengguliran ke samping.
+ Data perpustakaan belum disimpan secara permanen di database MySQL. Rancangan delapan tabelnya sudah tersedia dalam ERD.

== Saran

+ Mengimplementasikan database MySQL sesuai ERD menggunakan _migration_, _model_ Eloquent, dan _seeder_, lalu memindahkan data contoh ke _seeder_.
+ Menyimpan kata sandi staf dalam bentuk _hash_ dan menggunakan sistem autentikasi bawaan Laravel.
+ Memecah pengendali di `routes/web.php` ke dalam kelas _controller_ terpisah agar kode lebih mudah dipelihara.
+ Menambahkan pengujian otomatis (_feature test_) Laravel untuk alur peminjaman dan pengembalian.
+ Menambahkan fitur lanjutan seperti pengingat jatuh tempo melalui surel dan perhitungan denda.

#heading(numbering: none)[Daftar Pustaka]
#set par(first-line-indent: 0pt, hanging-indent: 1.25cm)
#bibliography("pustaka.yml", title: none, style: "apa")

#heading(numbering: none)[Lampiran]
#set par(hanging-indent: 0pt)

*A. Akses aplikasi*

- Aplikasi daring: #link(url-deploy)
- Repositori kode: #link(url-github)
- Akun demo: `admin` (Admin) atau `rina.wulandari` (Petugas). Pada versi ini kata sandi belum diperiksa.

*B. Cara menjalankan secara lokal*

```bash
cd 01_SOURCE_CODE/aplikasi-web
composer run setup
php artisan serve
```
