#import "@preview/fletcher:0.5.8" as fletcher: diagram, node, edge
#import fletcher.shapes: diamond, ellipse, rect

#let garis = 0.7pt + black
#let warisan = (
  inherit: "solid", pos: 1, size: 11, sharpness: 28deg, fill: white, stroke: 0.7pt + black,
  draw: mark => fletcher.cetz.draw.line((180deg + mark.sharpness, mark.size), (0, 0), (180deg - mark.sharpness, mark.size), close: true),
)

#let gaya(ukuran: 9pt, isi) = {
  set text(size: ukuran)
  set par(first-line-indent: 0pt, justify: false, leading: 0.5em)
  isi
}

#let mulai(pos) = node(pos, none, shape: fletcher.shapes.circle, radius: 5pt, fill: black, stroke: none)
#let selesai(pos) = node(pos, none, shape: fletcher.shapes.circle, radius: 4pt, fill: black, stroke: garis, extrude: (0, 3))
#let aksi(pos, isi, nama) = node(pos, align(center, isi), shape: rect, width: 4.1cm, corner-radius: 6pt, inset: 6pt, name: nama)
#let pilih(pos, isi, nama) = node(pos, text(size: 8pt, isi), shape: diamond, inset: 3pt, name: nama)
#let jalur(kolom, atas, bawah, judul, isi) = (
  node((kolom, atas), strong(judul), shape: rect, stroke: none, name: label("kepala-" + repr(kolom))),
  node(enclose: ((kolom, atas), (kolom, bawah), label("kepala-" + repr(kolom)), ..isi), shape: rect, stroke: garis, inset: 10pt, layer: -1, snap: false),
)
#let tanya(isi) = text(size: 8pt, isi)

#let aktor(nama) = box(width: 2cm)[
  #set align(center)
  #box(width: 18pt, height: 34pt, {
    place(dx: 4pt, dy: 0pt, std.circle(radius: 5pt, stroke: garis))
    place(line(start: (9pt, 10pt), end: (9pt, 23pt), stroke: garis))
    place(line(start: (0pt, 14pt), end: (18pt, 14pt), stroke: garis))
    place(line(start: (9pt, 23pt), end: (2pt, 34pt), stroke: garis))
    place(line(start: (9pt, 23pt), end: (16pt, 34pt), stroke: garis))
  })
  #v(2pt)
  #nama
]

#let kasus(pos, isi) = node(pos, align(center, text(size: 8.5pt, isi)), shape: ellipse, width: 4.9cm, inset: 6pt, name: label("uc-" + repr(pos)))
#let sertakan(dari, ke, sisi, teks) = edge(dari, ke, "->", dash: "dashed", label: text(size: 7.5pt, teks), label-side: sisi)

#let diagram-usecase = gaya(diagram(
  node-stroke: garis,
  edge-stroke: garis,
  spacing: (1cm, 0.42cm),
  node((0, 1), aktor[Pengunjung], shape: rect, stroke: none, name: <pengunjung>),
  node((0, 8), aktor[Petugas], shape: rect, stroke: none, name: <petugas>),
  node((0, 15), aktor[Admin], shape: rect, stroke: none, name: <admin>),
  ..(0, 1, 2, 4, 5, 6, 7, 8, 9, 10, 11, 12, 14, 15, 16).map(r => kasus((2, r), (
    [Melihat katalog buku], [Mencari dan menyaring judul], [Melihat detail judul dan ketersediaan], none,
    [Masuk (login)], [Melihat dashboard], [Mencatat peminjaman], [Mencatat pengembalian],
    [Mengelola judul dan eksemplar], [Mengelola kategori], [Mengelola anggota], [Melihat laporan],
    [Keluar (logout)], none, [Mengatur kebijakan sirkulasi], [Mengelola akun staf], [Melihat log audit],
  ).at(r))),
  kasus((3, 5), [Memeriksa kelayakan anggota]),
  kasus((3, 6), [Memeriksa status eksemplar]),
  kasus((3, 7), [Mencatat kondisi buku]),
  kasus((3, 10), [Memblokir atau mengarsipkan anggota]),
  kasus((3, 11), [Mengekspor laporan (CSV)]),
  node((2.5, -1), [*Ruang Pustaka*], shape: rect, stroke: none, name: <nama-sistem>),
  node(enclose: (<nama-sistem>, label("uc-(2, 0)"), label("uc-(2, 16)"), label("uc-(3, 5)"), label("uc-(3, 10)")), shape: rect, stroke: garis, inset: 12pt, layer: -1, snap: false),
  ..range(0, 3).map(r => edge(<pengunjung>, (2, r), "-")),
  ..range(4, 13).map(r => edge(<petugas>, (2, r), "-")),
  ..range(14, 17).map(r => edge(<admin>, (2, r), "-")),
  edge(<admin>, <petugas>, marks: (warisan,), mark-scale: 150%),
  sertakan((2, 6), (3, 5), left, [«include»]),
  sertakan((2, 6), (3, 6), left, [«include»]),
  sertakan((2, 7), (3, 7), left, [«include»]),
  sertakan((3, 10), (2, 10), right, [«extend»]),
  sertakan((3, 11), (2, 11), right, [«extend»]),
))

#let diagram-peminjaman = gaya(diagram(
  node-stroke: garis,
  edge-stroke: garis,
  spacing: (0.8cm, 0.5cm),
  ..jalur(0, -1, 16, [Petugas], ((-1, 0), <p1>, <p2>, <p8>, <p11>, <p15>)),
  ..jalur(1.5, -1, 16, [Sistem], (<s2>, <s4>, <s5>, <s8>, <s9>, <s11>, <s12>, <s13>, <t5>, <t9>)),
  mulai((0, 0)),
  aksi((0, 1), [Membuka halaman Peminjaman], <p1>),
  aksi((0, 2), [Memasukkan nomor atau nama anggota], <p2>),
  aksi((1, 2), [Mencari data anggota], <s2>),
  pilih((1, 3), [Anggota ditemukan?], <s3>),
  aksi((1, 4), [Memeriksa kelayakan anggota (status, keterlambatan, batas pinjaman)], <s4>),
  pilih((1, 5), [Boleh meminjam?], <s5>),
  aksi((2, 5), [Menampilkan alasan penolakan], <t5>),
  selesai((2, 6)),
  aksi((0, 8), [Memindai atau mengetik kode eksemplar], <p8>),
  aksi((1, 8), [Mencari data eksemplar], <s8>),
  pilih((1, 9), [Eksemplar tersedia?], <s9>),
  aksi((2, 9), [Menampilkan status dan eksemplar lain yang tersedia], <t9>),
  aksi((0, 11), [Mengonfirmasi peminjaman], <p11>),
  aksi((1, 11), [Menyimpan transaksi dan menghitung jatuh tempo], <s11>),
  aksi((1, 12), [Mengubah status eksemplar menjadi Dipinjam], <s12>),
  aksi((1, 13), [Menampilkan pesan berhasil dan tanggal jatuh tempo], <s13>),
  pilih((0, 15), [Pinjam buku lain?], <p15>),
  selesai((0, 16)),
  edge((0, 0), <p1>, "-|>"),
  edge(<p1>, <p2>, "-|>"),
  edge(<p2>, <s2>, "-|>"),
  edge(<s2>, <s3>, "-|>"),
  edge(<s3>, (0, 3), <p2>, "-|>", label: tanya[tidak], label-pos: 0.15),
  edge(<s3>, <s4>, "-|>", label: tanya[ya], label-side: left),
  edge(<s4>, <s5>, "-|>"),
  edge(<s5>, <t5>, "-|>", label: tanya[tidak]),
  edge(<t5>, (2, 6), "-|>"),
  edge(<s5>, (1, 6), (0, 6), <p8>, "-|>", label: tanya[ya], label-pos: 0.2, label-side: left),
  edge(<t9>, (2, 7), (0, 7), <p8>, "-|>", label: tanya[pindai ulang], label-pos: 0.35),
  edge(<p8>, <s8>, "-|>"),
  edge(<s8>, <s9>, "-|>"),
  edge(<s9>, <t9>, "-|>", label: tanya[tidak]),
  edge(<s9>, (1, 10), (0, 10), <p11>, "-|>", label: tanya[ya], label-pos: 0.2, label-side: left),
  edge(<p11>, <s11>, "-|>"),
  edge(<s11>, <s12>, "-|>"),
  edge(<s12>, <s13>, "-|>"),
  edge(<s13>, (1, 14), (0, 14), <p15>, "-|>"),
  edge(<p15>, (-1, 15), (-1, 8), <p8>, "-|>", label: tanya[ya], label-pos: 0.1),
  edge(<p15>, (0, 16), "-|>", label: tanya[tidak], label-side: left),
))

#let diagram-pengunjung = gaya(diagram(
  node-stroke: garis,
  edge-stroke: garis,
  spacing: (0.8cm, 0.5cm),
  ..jalur(0, -1, 13, [Pengunjung], ((-1, 0), <p1>, <p3>, <p8>, <p10>, <p12>)),
  ..jalur(2, -1, 13, [Sistem], (<s1>, <s3>, <s4>, <s6>, <s8>, <t4>)),
  mulai((0, 0)),
  aksi((0, 1), [Membuka katalog di alamat utama], <p1>),
  aksi((2, 1), [Menampilkan judul aktif, 20 per halaman, urut judul], <s1>),
  aksi((0, 3), [Mengisi kata kunci, kategori, atau saringan tersedia], <p3>),
  aksi((2, 3), [Mencari dan menyaring judul], <s3>),
  pilih((2, 4), [Ada hasil?], <s4>),
  aksi((3, 4), [Menampilkan pesan kosong dan tombol hapus saringan], <t4>),
  aksi((2, 6), [Menampilkan kartu judul dan jumlah tersedia], <s6>),
  aksi((0, 8), [Memilih judul], <p8>),
  aksi((2, 8), [Menampilkan detail judul, jumlah tersedia, dan letak rak], <s8>),
  pilih((0, 10), [Ada salinan tersedia?], <p10>),
  aksi((0, 12), [Mencatat letak rak lalu datang ke perpustakaan], <p12>),
  selesai((0, 13)),
  edge((0, 0), <p1>, "-|>"),
  edge(<p1>, <s1>, "-|>"),
  edge(<s1>, (2, 2), (0, 2), <p3>, "-|>"),
  edge(<p3>, <s3>, "-|>"),
  edge(<s3>, <s4>, "-|>"),
  edge(<s4>, <t4>, "-|>", label: tanya[tidak]),
  edge(<t4>, (3, 2), (2, 2), "-", label: tanya[ubah pencarian], label-pos: 0.4),
  edge(<s4>, <s6>, "-|>", label: tanya[ya], label-side: left),
  edge(<s6>, (2, 7), (0, 7), <p8>, "-|>"),
  edge(<p8>, <s8>, "-|>"),
  edge(<s8>, (2, 9), (0, 9), <p10>, "-|>"),
  edge(<p10>, <p12>, "-|>", label: tanya[ya], label-side: left),
  edge(<p10>, (-1, 10), (-1, 3), <p3>, "-|>", label: tanya[tidak], label-pos: 0.08),
  edge(<p12>, (0, 13), "-|>"),
))

#let entitas(nama, ..kolom) = {
  set text(size: 6.8pt)
  show table: set text(size: 6.8pt)
  table(
    columns: (auto, auto, auto),
    stroke: 0.5pt + black,
    inset: (x: 3.5pt, y: 2.2pt),
    align: left,
    table.cell(colspan: 3, align: center, inset: 4pt, strong(nama)),
    ..kolom.pos().flatten(),
  )
}

#let tabel(pos, nama, isi) = node(pos, isi, shape: rect, stroke: none, inset: 0pt, name: nama)
#let relasi(a, b, label, ..titik) = edge(a, ..titik.pos(), b, "1!-n?", label: text(size: 7pt, label), label-fill: white)

#let diagram-erd = gaya(ukuran: 7pt, {
  diagram(
    edge-stroke: 0.6pt + black,
    spacing: (0.6cm, 0.9cm),
    tabel((0, 0), <kategori>, entitas([kategori],
      ([PK], [id], [BIGINT]), ([], [nama], [VARCHAR(100)]), ([], [slug], [VARCHAR(120)]),
      ([], [diarsipkan_pada], [DATETIME, null]),
    )),
    tabel((0, 1), <judul>, entitas([judul],
      ([PK], [id], [BIGINT]), ([FK], [kategori_id], [BIGINT]), ([], [slug], [VARCHAR(200)]),
      ([], [judul], [VARCHAR(200)]), ([], [penulis], [VARCHAR(150)]), ([], [penerbit], [VARCHAR(150)]),
      ([], [tahun], [SMALLINT]), ([], [edisi], [VARCHAR(60)]), ([], [isbn], [VARCHAR(20), null]),
      ([], [deskripsi], [TEXT]), ([], [diarsipkan_pada], [DATETIME, null]),
    )),
    tabel((0, 2), <eksemplar>, entitas([eksemplar],
      ([PK], [id], [BIGINT]), ([FK], [judul_id], [BIGINT]), ([], [kode], [VARCHAR(20)]),
      ([], [lokasi], [VARCHAR(60)]), ([], [status], [ENUM#super[1]]), ([], [sejak], [DATE, null]),
      ([], [catatan], [TEXT, null]),
    )),
    tabel((1, 3), <peminjaman>, entitas([peminjaman],
      ([PK], [id], [BIGINT]), ([FK], [eksemplar_id], [BIGINT]), ([FK], [anggota_id], [BIGINT]),
      ([FK], [dilayani_oleh], [BIGINT]), ([FK], [diterima_oleh], [BIGINT, null]),
      ([], [dipinjam_pada], [DATETIME]), ([], [jatuh_tempo], [DATE]), ([], [dikembalikan_pada], [DATETIME, null]),
      ([], [kondisi_kembali], [ENUM#super[2], null]), ([], [catatan], [TEXT, null]),
    )),
    tabel((2, 0), <staf>, entitas([staf],
      ([PK], [id], [BIGINT]), ([], [nama], [VARCHAR(100)]), ([], [nama_pengguna], [VARCHAR(50)]),
      ([], [kata_sandi], [VARCHAR(255)]), ([], [peran], [ENUM#super[3]]), ([], [aktif], [BOOLEAN]),
      ([], [terakhir_masuk], [DATETIME, null]),
    )),
    tabel((2, 2), <anggota>, entitas([anggota],
      ([PK], [id], [BIGINT]), ([], [nomor], [VARCHAR(20)]), ([], [nama], [VARCHAR(100)]),
      ([], [email], [VARCHAR(150), null]), ([], [telepon], [VARCHAR(20), null]), ([], [terdaftar], [DATE]),
      ([], [berlaku_sampai], [DATE]), ([], [diblokir_pada], [DATETIME, null]), ([FK], [diblokir_oleh], [BIGINT, null]),
      ([], [alasan_blokir], [TEXT, null]), ([], [diarsipkan_pada], [DATETIME, null]), ([], [alasan_arsip], [TEXT, null]),
    )),
    tabel((3, 0), <audit>, entitas([log_audit])),
    tabel((3, 1), <kebijakan>, entitas([kebijakan],
      ([PK], [id], [BIGINT]), ([], [batas_pinjaman], [TINYINT]), ([], [lama_pinjam], [TINYINT]),
      ([FK], [diubah_oleh], [BIGINT]), ([], [diubah_pada], [DATETIME]),
    )),
    relasi(<kategori>, <judul>, [memiliki]),
    relasi(<judul>, <eksemplar>, [memiliki]),
    relasi(<eksemplar>, <peminjaman>, [dipinjam], (0, 3)),
    relasi(<anggota>, <peminjaman>, [meminjam], (2, 3)),
    relasi(<staf>, <peminjaman>, [melayani, menerima], (1, 0)),
    relasi(<staf>, <anggota>, [memblokir]),
    relasi(<staf>, <audit>, [mencatat]),
    relasi(<staf>, <kebijakan>, [mengubah], (2.55, 0), (2.55, 1)),
  )
  v(4pt)
  align(left, text(size: 7.5pt)[
    #super[1] tersedia, dipinjam, rusak, hilang, diarsipkan.
    #h(0.8em) #super[2] normal, rusak.
    #h(0.8em) #super[3] Admin, Petugas.
  ])
})

#let pas(isi) = layout(ruang => {
  let ukuran = measure(isi)
  if ukuran.width > ruang.width {
    scale(ruang.width / ukuran.width * 100%, reflow: true, isi)
  } else {
    isi
  }
})
