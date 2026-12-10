<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;
use Illuminate\Support\Str;

class DataContoh
{
    public static function hariIni(): CarbonImmutable
    {
        return self::tanggal('2026-12-10 12:30');
    }

    public static function tanggal(?string $nilai): ?CarbonImmutable
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        return CarbonImmutable::parse($nilai, 'Asia/Jakarta')->locale('id');
    }

    public static function kebijakan(): Fluent
    {
        return new Fluent([
            'batas_pinjaman' => 3,
            'lama_pinjam' => 7,
            'diubah_oleh' => 'Admin perpustakaan',
            'diubah_pada' => self::tanggal('2026-12-01 08:05'),
        ]);
    }

    public static function akunStaf(): Collection
    {
        return collect([
            ['nama' => 'Admin perpustakaan', 'nama_pengguna' => 'admin', 'peran' => 'Admin', 'aktif' => true, 'terakhir_masuk' => '2026-12-10 08:01'],
            ['nama' => 'Rina Wulandari', 'nama_pengguna' => 'rina.wulandari', 'peran' => 'Petugas', 'aktif' => true, 'terakhir_masuk' => '2026-12-10 07:58'],
            ['nama' => 'Dewi Anggraini', 'nama_pengguna' => 'dewi.anggraini', 'peran' => 'Petugas', 'aktif' => false, 'terakhir_masuk' => '2026-11-30 15:55'],
        ])->map(fn (array $akun) => new Fluent([...$akun, 'terakhir_masuk' => self::tanggal($akun['terakhir_masuk'])]));
    }

    public static function akun(?string $namaPengguna): ?Fluent
    {
        $namaPengguna = Str::lower(trim((string) $namaPengguna));

        return self::akunStaf()->first(fn (Fluent $akun) => $akun->nama_pengguna === $namaPengguna);
    }

    public static function kategori(): Collection
    {
        return once(function () {
            $judul = collect(self::dataJudul());

            return collect([
                ['nama' => 'Biografi'],
                ['nama' => 'Filsafat'],
                ['nama' => 'Referensi', 'diarsipkan_pada' => '2026-11-28 14:12'],
                ['nama' => 'Sastra'],
                ['nama' => 'Sejarah'],
            ])->map(fn (array $kategori) => new Fluent([
                'nama' => $kategori['nama'],
                'slug' => Str::slug($kategori['nama']),
                'diarsipkan_pada' => self::tanggal($kategori['diarsipkan_pada'] ?? null),
                'judul_aktif' => $judul->where('kategori', $kategori['nama'])->whereNull('diarsipkan_pada')->count(),
                'judul_arsip' => $judul->where('kategori', $kategori['nama'])->whereNotNull('diarsipkan_pada')->count(),
            ]));
        });
    }

    public static function kategoriAktif(): Collection
    {
        return self::kategori()->whereNull('diarsipkan_pada')->pluck('nama')->values();
    }

    public static function cariKategori(string $slug): ?Fluent
    {
        return self::kategori()->firstWhere('slug', $slug);
    }

    public static function namaKategoriDipakai(string $nama, ?string $kecuali = null): ?Fluent
    {
        $nama = Str::lower(preg_replace('/\s+/', ' ', trim($nama)));

        return self::kategori()->first(fn (Fluent $kategori) => $kategori->slug !== $kecuali && Str::lower($kategori->nama) === $nama);
    }

    public static function semuaJudul(): Collection
    {
        return once(function () {
            $aktif = self::pinjaman()->whereNull('dikembalikan')->keyBy('kode');

            return collect(self::dataJudul())->map(function (array $judul, int $urutan) use ($aktif) {
                $eksemplar = collect($judul['eksemplar'])->map(fn (array $salinan) => new Fluent([
                    'kode' => $salinan['kode'],
                    'lokasi' => $salinan['lokasi'] ?? null,
                    'status' => $aktif->has($salinan['kode']) ? 'dipinjam' : ($salinan['status'] ?? 'tersedia'),
                    'catatan' => $salinan['catatan'] ?? null,
                    'sejak' => self::tanggal($salinan['sejak'] ?? null),
                    'pinjaman' => $aktif->get($salinan['kode']),
                    'slug' => $judul['slug'],
                    'judul' => $judul['judul'],
                    'penulis' => $judul['penulis'],
                ]));

                return new Fluent([
                    ...Arr::except($judul, ['eksemplar', 'diarsipkan_pada']),
                    'id' => $urutan + 1,
                    'diarsipkan' => isset($judul['diarsipkan_pada']),
                    'diarsipkan_pada' => self::tanggal($judul['diarsipkan_pada'] ?? null),
                    'eksemplar' => $eksemplar,
                    'jumlah_eksemplar' => $eksemplar->where('status', '!=', 'diarsipkan')->count(),
                    'tersedia' => $eksemplar->where('status', 'tersedia')->count(),
                    'dipinjam' => $eksemplar->where('status', 'dipinjam')->count(),
                    'rusak' => $eksemplar->where('status', 'rusak')->count(),
                    'hilang' => $eksemplar->where('status', 'hilang')->count(),
                    'tidak_layak' => $eksemplar->whereIn('status', ['rusak', 'hilang'])->count(),
                    'rak_tersedia' => $eksemplar->where('status', 'tersedia')->pluck('lokasi')->filter()->unique()->values(),
                ]);
            });
        });
    }

    public static function judulAktif(): Collection
    {
        return self::semuaJudul()->where('diarsipkan', false)->values();
    }

    public static function judulKatalog(): Collection
    {
        return self::judulAktif()->where('jumlah_eksemplar', '>', 0)->values();
    }

    public static function cariJudul(string $slug): ?Fluent
    {
        return self::semuaJudul()->firstWhere('slug', $slug);
    }

    public static function judulDenganIsbn(?string $isbn, ?string $kecuali = null): ?Fluent
    {
        $isbn = self::rapikanIsbn($isbn);

        if ($isbn === '') {
            return null;
        }

        return self::semuaJudul()->first(fn (Fluent $judul) => $judul->slug !== $kecuali && self::rapikanIsbn($judul->isbn) === $isbn);
    }

    public static function rapikanIsbn(?string $isbn): string
    {
        return Str::upper(preg_replace('/[\s-]+/', '', (string) $isbn));
    }

    public static function cocok(Fluent $judul, string $kueri): bool
    {
        $kueri = trim($kueri);

        if ($kueri === '') {
            return true;
        }

        $isbnKueri = self::rapikanIsbn($kueri);

        if ($judul->isbn && preg_match('/^[0-9X]{4,}$/', $isbnKueri) && str_contains(self::rapikanIsbn($judul->isbn), $isbnKueri)) {
            return true;
        }

        $teks = Str::lower(Str::ascii(implode(' ', [$judul->judul, $judul->penulis, $judul->penerbit, $judul->isbn])));

        return collect(preg_split('/\s+/', Str::lower(Str::ascii($kueri))))
            ->filter()
            ->every(fn (string $kata) => str_contains($teks, $kata));
    }

    public static function semuaEksemplar(): Collection
    {
        return self::semuaJudul()->flatMap(fn (Fluent $judul) => $judul->eksemplar)->values();
    }

    public static function cariEksemplar(string $kode): ?Fluent
    {
        $kode = Str::lower(trim($kode));

        return self::semuaEksemplar()->first(fn (Fluent $salinan) => Str::lower($salinan->kode) === $kode);
    }

    public static function cariEksemplarDengan(string $kueri): Collection
    {
        $tepat = self::cariEksemplar($kueri);

        if ($tepat) {
            return collect([$tepat]);
        }

        if (mb_strlen(trim($kueri)) < 2) {
            return collect();
        }

        return self::semuaJudul()
            ->filter(fn (Fluent $judul) => self::cocok($judul, $kueri))
            ->flatMap(fn (Fluent $judul) => $judul->eksemplar->where('status', '!=', 'diarsipkan'))
            ->values();
    }

    public static function pinjaman(): Collection
    {
        return once(function () {
            $info = self::infoEksemplar();
            $anggota = collect(self::dataAnggota())->keyBy('nomor');
            $hariIni = self::hariIni()->startOfDay();

            return collect(self::dataPinjaman())->map(function (array $data, int $urutan) use ($info, $anggota, $hariIni) {
                $jatuhTempo = self::tanggal($data['jatuh_tempo']);
                $dikembalikan = self::tanggal($data['dikembalikan'] ?? null);

                return new Fluent([
                    'id' => $urutan + 1,
                    'kode' => $data['kode'],
                    'slug' => $info[$data['kode']]['slug'],
                    'judul' => $info[$data['kode']]['judul'],
                    'penulis' => $info[$data['kode']]['penulis'],
                    'nomor_anggota' => $anggota[$data['anggota']]['nomor'],
                    'nama_anggota' => $anggota[$data['anggota']]['nama'],
                    'dipinjam' => self::tanggal($data['dipinjam']),
                    'jatuh_tempo' => $jatuhTempo,
                    'dikembalikan' => $dikembalikan,
                    'kondisi' => $data['kondisi'] ?? null,
                    'catatan' => $data['catatan'] ?? null,
                    'dilayani' => $data['dilayani'],
                    'diterima' => $data['diterima'] ?? null,
                    'terlambat' => max(0, (int) $jatuhTempo->startOfDay()->diffInDays(($dikembalikan ?? $hariIni)->startOfDay(), false)),
                ]);
            })->sortByDesc(fn (Fluent $pinjaman) => $pinjaman->dipinjam->timestamp)->values();
        });
    }

    public static function pinjamanAktif(): Collection
    {
        return self::pinjaman()->whereNull('dikembalikan')->values();
    }

    public static function pinjamanTerlambat(): Collection
    {
        return self::pinjamanAktif()
            ->where('terlambat', '>', 0)
            ->sortBy([['terlambat', 'desc'], ['nama_anggota', 'asc']])
            ->values();
    }

    public static function anggota(): Collection
    {
        return once(function () {
            $pinjaman = self::pinjaman();
            $hariIni = self::hariIni()->startOfDay();
            $batas = self::kebijakan()->batas_pinjaman;

            return collect(self::dataAnggota())->map(function (array $data) use ($pinjaman, $hariIni, $batas) {
                $milik = $pinjaman->where('nomor_anggota', $data['nomor'])->values();
                $aktif = $milik->whereNull('dikembalikan')->sortBy(fn (Fluent $p) => $p->jatuh_tempo->timestamp)->values();
                $berlaku = self::tanggal($data['berlaku_sampai']);
                $blokir = $data['blokir'] ?? null;

                return new Fluent([
                    'nomor' => $data['nomor'],
                    'nama' => $data['nama'],
                    'email' => $data['email'] ?? null,
                    'telepon' => $data['telepon'] ?? null,
                    'berlaku_sampai' => $berlaku,
                    'terdaftar' => self::tanggal($data['terdaftar']),
                    'diarsipkan_pada' => self::tanggal($data['diarsipkan_pada'] ?? null),
                    'alasan_arsip' => $data['alasan_arsip'] ?? null,
                    'diblokir_pada' => self::tanggal($blokir['pada'] ?? null),
                    'diblokir_oleh' => $blokir['oleh'] ?? null,
                    'alasan_blokir' => $blokir['alasan'] ?? null,
                    'status' => match (true) {
                        isset($data['diarsipkan_pada']) => 'diarsipkan',
                        $blokir !== null => 'diblokir',
                        $berlaku->startOfDay()->lt($hariIni) => 'kedaluwarsa',
                        default => 'aktif',
                    },
                    'pinjaman_aktif' => $aktif,
                    'terlambat_sekarang' => $aktif->where('terlambat', '>', 0)->values(),
                    'riwayat' => $milik,
                    'total_pinjaman' => $milik->count(),
                    'pernah_terlambat' => $milik->where('terlambat', '>', 0)->count(),
                    'sisa_kuota' => max(0, $batas - $aktif->count()),
                ]);
            })->sortBy('nama')->values();
        });
    }

    public static function cariAnggota(string $nomor): ?Fluent
    {
        $nomor = Str::lower(trim($nomor));

        return self::anggota()->first(fn (Fluent $anggota) => Str::lower($anggota->nomor) === $nomor);
    }

    public static function cariAnggotaDengan(string $kueri): Collection
    {
        $tepat = self::cariAnggota($kueri);

        if ($tepat) {
            return collect([$tepat]);
        }

        $kata = Str::lower(Str::ascii(trim($kueri)));

        if (mb_strlen($kata) < 2) {
            return collect();
        }

        return self::anggota()
            ->filter(fn (Fluent $anggota) => str_contains(Str::lower(Str::ascii($anggota->nama)), $kata))
            ->values();
    }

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

    public static function aktivitasHariIni(): Collection
    {
        $hariIni = self::hariIni();
        $pinjaman = self::pinjaman();

        $dipinjam = $pinjaman
            ->filter(fn (Fluent $p) => $p->dipinjam->isSameDay($hariIni))
            ->map(fn (Fluent $p) => new Fluent(['waktu' => $p->dipinjam, 'jenis' => 'dipinjam', 'pinjaman' => $p]));

        $dikembalikan = $pinjaman
            ->filter(fn (Fluent $p) => $p->dikembalikan?->isSameDay($hariIni))
            ->map(fn (Fluent $p) => new Fluent(['waktu' => $p->dikembalikan, 'jenis' => 'dikembalikan', 'pinjaman' => $p]));

        return $dipinjam->concat($dikembalikan)
            ->sortByDesc(fn (Fluent $aktivitas) => $aktivitas->waktu->timestamp)
            ->values();
    }

    public static function statistik(): Fluent
    {
        $eksemplar = self::semuaEksemplar()->where('status', '!=', 'diarsipkan');
        $aktivitas = self::aktivitasHariIni();

        return new Fluent([
            'judul_aktif' => self::judulAktif()->count(),
            'eksemplar_tersedia' => $eksemplar->where('status', 'tersedia')->count(),
            'eksemplar_total' => $eksemplar->count(),
            'pinjaman_aktif' => self::pinjamanAktif()->count(),
            'pinjaman_terlambat' => self::pinjamanTerlambat()->count(),
            'peminjaman_hari_ini' => $aktivitas->where('jenis', 'dipinjam')->count(),
            'pengembalian_hari_ini' => $aktivitas->where('jenis', 'dikembalikan')->count(),
        ]);
    }

    public static function rekapSirkulasi(CarbonImmutable $dari, CarbonImmutable $sampai): Collection
    {
        $pinjaman = self::pinjaman();
        $kembali = $pinjaman->whereNotNull('dikembalikan');
        $hitungPinjam = $pinjaman->countBy(fn (Fluent $p) => $p->dipinjam->toDateString());
        $hitungKembali = $kembali->countBy(fn (Fluent $p) => $p->dikembalikan->toDateString());
        $hitungTelat = $kembali->where('terlambat', '>', 0)->countBy(fn (Fluent $p) => $p->dikembalikan->toDateString());
        $hasil = collect();

        for ($hari = $dari->startOfDay(); $hari->lte($sampai); $hari = $hari->addDay()) {
            $kunci = $hari->toDateString();

            $hasil->push(new Fluent([
                'tanggal' => $hari,
                'dipinjam' => $hitungPinjam[$kunci] ?? 0,
                'kembali' => $hitungKembali[$kunci] ?? 0,
                'terlambat' => $hitungTelat[$kunci] ?? 0,
            ]));
        }

        return $hasil;
    }

    public static function terpopuler(CarbonImmutable $dari, CarbonImmutable $sampai): Collection
    {
        $awal = $dari->startOfDay();
        $akhir = $sampai->endOfDay();
        $judul = self::semuaJudul()->keyBy('slug');

        $baris = self::pinjaman()
            ->filter(fn (Fluent $p) => $p->dipinjam->between($awal, $akhir))
            ->countBy('slug')
            ->map(fn (int $jumlah, string $slug) => new Fluent([
                'slug' => $slug,
                'judul' => $judul[$slug]->judul,
                'penulis' => $judul[$slug]->penulis,
                'diarsipkan' => $judul[$slug]->diarsipkan,
                'jumlah' => $jumlah,
            ]))
            ->sortBy([['jumlah', 'desc'], ['judul', 'asc']])
            ->values();

        return $baris->map(function (Fluent $item) use ($baris) {
            $item->peringkat = 1 + $baris->where('jumlah', '>', $item->jumlah)->count();

            return $item;
        });
    }

    public static function audit(): Collection
    {
        return collect([
            ['waktu' => '2026-12-10 08:02', 'aktor' => 'Admin perpustakaan', 'jenis' => 'ekspor', 'tindakan' => 'Ekspor laporan', 'objek' => 'Pinjaman aktif terlambat', 'ringkasan' => 'Berkas CSV per 10 Des 2026, 6 baris.'],
            ['waktu' => '2026-12-02 10:34', 'aktor' => 'Rina Wulandari', 'jenis' => 'blokir', 'tindakan' => 'Blokir anggota', 'objek' => 'Sekar Ayuningtyas (5025240031)', 'ringkasan' => 'Gadis Pantai (BP-0151) dikembalikan rusak dan belum diganti.'],
            ['waktu' => '2026-12-01 08:05', 'aktor' => 'Admin perpustakaan', 'jenis' => 'kebijakan', 'tindakan' => 'Ubah kebijakan sirkulasi', 'objek' => 'Kebijakan peminjaman', 'ringkasan' => 'Batas pinjaman aktif dari 2 menjadi 3 eksemplar. Durasi tetap 7 hari.'],
            ['waktu' => '2026-11-30 16:40', 'aktor' => 'Admin perpustakaan', 'jenis' => 'akun', 'tindakan' => 'Nonaktifkan akun', 'objek' => 'Dewi Anggraini (dewi.anggraini)', 'ringkasan' => 'Pindah tugas ke perpustakaan pusat.'],
            ['waktu' => '2026-11-28 14:12', 'aktor' => 'Admin perpustakaan', 'jenis' => 'arsip', 'tindakan' => 'Arsipkan kategori', 'objek' => 'Referensi', 'ringkasan' => 'Tidak ada lagi judul aktif di kategori ini.'],
            ['waktu' => '2026-11-28 14:10', 'aktor' => 'Admin perpustakaan', 'jenis' => 'arsip', 'tindakan' => 'Arsipkan judul', 'objek' => 'Atlas Nasional Indonesia', 'ringkasan' => 'Semua eksemplar sudah diarsipkan.'],
            ['waktu' => '2026-11-28 14:08', 'aktor' => 'Admin perpustakaan', 'jenis' => 'arsip', 'tindakan' => 'Arsipkan eksemplar', 'objek' => 'BP-0902', 'ringkasan' => 'Halaman peta sobek, tidak layak dipakai.'],
            ['waktu' => '2026-11-28 14:07', 'aktor' => 'Admin perpustakaan', 'jenis' => 'arsip', 'tindakan' => 'Arsipkan eksemplar', 'objek' => 'BP-0901', 'ringkasan' => 'Jilid rusak berat dan tidak bisa diperbaiki.'],
            ['waktu' => '2026-11-25 09:15', 'aktor' => 'Rina Wulandari', 'jenis' => 'kondisi', 'tindakan' => 'Ubah kondisi eksemplar', 'objek' => 'BP-0389', 'ringkasan' => 'Tersedia menjadi Hilang. Tidak ditemukan saat cek rak.'],
            ['waktu' => '2026-10-28 13:20', 'aktor' => 'Dewi Anggraini', 'jenis' => 'kondisi', 'tindakan' => 'Ubah kondisi eksemplar', 'objek' => 'BP-0131', 'ringkasan' => 'Tersedia menjadi Rusak. Jilid lepas di bagian tengah.'],
            ['waktu' => '2026-09-01 08:00', 'aktor' => 'Admin perpustakaan', 'jenis' => 'akun', 'tindakan' => 'Buat akun', 'objek' => 'Rina Wulandari (rina.wulandari)', 'ringkasan' => 'Peran Petugas.'],
            ['waktu' => '2026-07-15 09:30', 'aktor' => 'Admin perpustakaan', 'jenis' => 'arsip', 'tindakan' => 'Arsipkan anggota', 'objek' => 'Hendra Gunawan (5025220031)', 'ringkasan' => 'Lulus, keanggotaan tidak diperpanjang.'],
        ])->map(fn (array $catatan) => new Fluent([...$catatan, 'waktu' => self::tanggal($catatan['waktu'])]));
    }

    private static function infoEksemplar(): array
    {
        $info = [];

        foreach (self::dataJudul() as $judul) {
            foreach ($judul['eksemplar'] as $salinan) {
                $info[$salinan['kode']] = ['slug' => $judul['slug'], 'judul' => $judul['judul'], 'penulis' => $judul['penulis']];
            }
        }

        return $info;
    }

    private static function dataPinjaman(): array
    {
        return once(function () {
            $tercatat = self::pinjamanTercatat();

            return [...$tercatat, ...self::pinjamanBuatan($tercatat)];
        });
    }

    private static function pinjamanBuatan(array $tercatat): array
    {
        $anggota = self::dataAnggota();
        $kodeDipinjamkan = collect(self::dataJudul())
            ->where('kategori', '!=', 'Referensi')
            ->flatMap(fn (array $judul) => array_column($judul['eksemplar'], 'kode'))
            ->sort()
            ->values()
            ->all();
        $tutupSejak = collect(self::dataJudul())
            ->flatMap(fn (array $judul) => $judul['eksemplar'])
            ->filter(fn (array $salinan) => isset($salinan['sejak']))
            ->mapWithKeys(fn (array $salinan) => [$salinan['kode'] => $salinan['sejak']])
            ->all();

        $sibuk = [];
        $milik = [];
        $mulaiTercatat = [];

        foreach ($tercatat as $p) {
            $mulai = substr($p['dipinjam'], 0, 10);
            $selesai = isset($p['dikembalikan']) ? substr($p['dikembalikan'], 0, 10) : null;
            $sibuk[$p['kode']][] = [$mulai, $selesai];
            $milik[$p['anggota']][] = [$mulai, $selesai, $p['jatuh_tempo']];
            $mulaiTercatat[$p['anggota']][] = $mulai;
        }

        $hasil = [];
        $akhirSimulasi = '2026-12-09';

        for ($hari = self::tanggal('2026-09-01'); $hari->toDateString() <= $akhirSimulasi; $hari = $hari->addDay()) {
            if ($hari->isWeekend()) {
                continue;
            }

            $tanggal = $hari->toDateString();
            $batas = $tanggal < '2026-12-01' ? 2 : 3;

            foreach ($kodeDipinjamkan as $kode) {
                $benih = crc32("{$kode}|{$tanggal}");

                if ($benih % 100 >= 15) {
                    continue;
                }

                if (isset($tutupSejak[$kode]) && $tutupSejak[$kode] <= $tanggal) {
                    continue;
                }

                foreach ($sibuk[$kode] ?? [] as [$mulai, $selesai]) {
                    if ($mulai <= $tanggal && ($selesai === null || $selesai >= $tanggal)) {
                        continue 2;
                    }
                }

                $calon = array_values(array_filter($anggota, function (array $data) use ($tanggal, $batas, $milik) {
                    if ($data['terdaftar'] > $tanggal || $data['berlaku_sampai'] < $tanggal) {
                        return false;
                    }

                    if (isset($data['diarsipkan_pada']) && substr($data['diarsipkan_pada'], 0, 10) <= $tanggal) {
                        return false;
                    }

                    if (isset($data['blokir']) && substr($data['blokir']['pada'], 0, 10) <= $tanggal) {
                        return false;
                    }

                    $berjalan = array_filter($milik[$data['nomor']] ?? [], fn (array $r) => $r[0] <= $tanggal && ($r[1] === null || $r[1] >= $tanggal));

                    if (count($berjalan) >= $batas) {
                        return false;
                    }

                    foreach ($berjalan as $r) {
                        if ($r[2] < $tanggal) {
                            return false;
                        }
                    }

                    return true;
                }));

                if ($calon === []) {
                    continue;
                }

                $peminjam = $calon[intdiv($benih, 100) % count($calon)];
                $lama = [3, 4, 5, 6, 6, 7, 7, 7, 5, 4, 8, 9][intdiv($benih, 7) % 12];

                $batasAkhir = [$akhirSimulasi, $hari->addDays($lama)->toDateString()];

                foreach ($sibuk[$kode] ?? [] as [$mulai]) {
                    if ($mulai > $tanggal) {
                        $batasAkhir[] = self::tanggal($mulai)->subDay()->toDateString();
                    }
                }

                if (isset($tutupSejak[$kode]) && $tutupSejak[$kode] > $tanggal) {
                    $batasAkhir[] = self::tanggal($tutupSejak[$kode])->subDay()->toDateString();
                }

                foreach ($mulaiTercatat[$peminjam['nomor']] ?? [] as $mulai) {
                    if ($mulai >= $tanggal) {
                        $batasAkhir[] = self::tanggal($mulai)->subDay()->toDateString();
                    }
                }

                $kembali = self::tanggal(min($batasAkhir));

                if ($kembali->isSaturday()) {
                    $kembali = $kembali->subDay();
                } elseif ($kembali->isSunday()) {
                    $kembali = $kembali->subDays(2);
                }

                if ($kembali->toDateString() <= $tanggal) {
                    continue;
                }

                $petugasPinjam = $tanggal <= '2026-11-30'
                    ? ['Rina Wulandari', 'Dewi Anggraini', 'Rina Wulandari', 'Admin perpustakaan']
                    : ['Rina Wulandari', 'Rina Wulandari', 'Admin perpustakaan'];
                $petugasKembali = $kembali->toDateString() <= '2026-11-30'
                    ? ['Dewi Anggraini', 'Rina Wulandari', 'Rina Wulandari', 'Admin perpustakaan']
                    : ['Rina Wulandari', 'Admin perpustakaan', 'Rina Wulandari'];

                $jatuhTempo = $hari->addDays(7)->toDateString();
                $selesai = $kembali->toDateString();

                $hasil[] = [
                    'kode' => $kode,
                    'anggota' => $peminjam['nomor'],
                    'dipinjam' => sprintf('%s %02d:%02d', $tanggal, 8 + intdiv($benih, 13) % 7, intdiv($benih, 17) % 60),
                    'jatuh_tempo' => $jatuhTempo,
                    'dikembalikan' => sprintf('%s %02d:%02d', $selesai, 8 + intdiv($benih, 19) % 8, intdiv($benih, 23) % 60),
                    'kondisi' => 'normal',
                    'dilayani' => $petugasPinjam[intdiv($benih, 29) % count($petugasPinjam)],
                    'diterima' => $petugasKembali[intdiv($benih, 31) % count($petugasKembali)],
                ];

                $sibuk[$kode][] = [$tanggal, $selesai];
                $milik[$peminjam['nomor']][] = [$tanggal, $selesai, $jatuhTempo];
            }
        }

        return $hasil;
    }

    private static function dataJudul(): array
    {
        $pram = 'Pramoedya Ananta Toer';

        return [
            [
                'slug' => 'bumi-manusia', 'judul' => 'Bumi Manusia', 'penulis' => $pram, 'kategori' => 'Sastra',
                'penerbit' => 'Lentera Dipantara', 'tahun' => 2005, 'edisi' => 'Cetakan kesepuluh', 'isbn' => '979-97312-3-2',
                'deskripsi' => 'Minke, pemuda pribumi yang bersekolah di HBS Surabaya, jatuh cinta pada Annelies, putri Nyai Ontosoroh. Novel pertama Tetralogi Buru ini menggambarkan benturan antara hukum kolonial dan martabat manusia di Hindia Belanda menjelang akhir abad ke-19.',
                'eksemplar' => [
                    ['kode' => 'BP-0101', 'lokasi' => '899.221 TOE'],
                    ['kode' => 'BP-0102', 'lokasi' => '899.221 TOE'],
                    ['kode' => 'BP-0103', 'lokasi' => '899.221 TOE'],
                    ['kode' => 'BP-0104', 'lokasi' => 'Meja perbaikan', 'status' => 'rusak', 'sejak' => '2026-11-19', 'catatan' => 'Halaman 120 sampai 136 lepas.'],
                ],
            ],
            [
                'slug' => 'anak-semua-bangsa', 'judul' => 'Anak Semua Bangsa', 'penulis' => $pram, 'kategori' => 'Sastra',
                'penerbit' => 'Lentera Dipantara', 'tahun' => 2006, 'edisi' => 'Cetakan kedelapan', 'isbn' => '979-97312-4-0',
                'deskripsi' => 'Buku kedua Tetralogi Buru. Minke mulai menulis tentang bangsanya sendiri dan menyaksikan langsung penderitaan rakyat di bawah kolonialisme.',
                'eksemplar' => [
                    ['kode' => 'BP-0105', 'lokasi' => '899.221 TOE'],
                    ['kode' => 'BP-0106', 'lokasi' => '899.221 TOE'],
                ],
            ],
            [
                'slug' => 'jejak-langkah', 'judul' => 'Jejak Langkah', 'penulis' => $pram, 'kategori' => 'Sastra',
                'penerbit' => 'Lentera Dipantara', 'tahun' => 2006, 'edisi' => 'Cetakan ketujuh', 'isbn' => '979-97312-5-9',
                'deskripsi' => 'Buku ketiga Tetralogi Buru. Minke mendirikan surat kabar dan organisasi untuk melawan kolonialisme lewat tulisan.',
                'eksemplar' => [
                    ['kode' => 'BP-0131', 'lokasi' => 'Meja perbaikan', 'status' => 'rusak', 'sejak' => '2026-10-28', 'catatan' => 'Jilid lepas di bagian tengah.'],
                    ['kode' => 'BP-0132', 'lokasi' => '899.221 TOE'],
                ],
            ],
            [
                'slug' => 'rumah-kaca', 'judul' => 'Rumah Kaca', 'penulis' => $pram, 'kategori' => 'Sastra',
                'penerbit' => 'Lentera Dipantara', 'tahun' => 2006, 'edisi' => 'Cetakan ketujuh', 'isbn' => '979-97312-6-7',
                'deskripsi' => 'Buku terakhir Tetralogi Buru, dikisahkan dari sudut pandang Pangemanann, polisi kolonial yang mengawasi gerak Minke.',
                'eksemplar' => [
                    ['kode' => 'BP-0115', 'lokasi' => '899.221 TOE'],
                    ['kode' => 'BP-0116', 'lokasi' => '899.221 TOE'],
                ],
            ],
            [
                'slug' => 'arus-balik', 'judul' => 'Arus Balik', 'penulis' => $pram, 'kategori' => 'Sastra',
                'penerbit' => 'Lentera Dipantara', 'tahun' => 2002, 'edisi' => 'Cetakan keempat', 'isbn' => '979-97312-9-1',
                'deskripsi' => 'Kisah Wiranggaleng di masa runtuhnya Majapahit, ketika kekuatan maritim Nusantara mulai terdesak oleh kedatangan Portugis.',
                'eksemplar' => [
                    ['kode' => 'BP-0121', 'lokasi' => '899.221 TOE'],
                ],
            ],
            [
                'slug' => 'gadis-pantai', 'judul' => 'Gadis Pantai', 'penulis' => $pram, 'kategori' => 'Sastra',
                'penerbit' => 'Lentera Dipantara', 'tahun' => 2003, 'edisi' => 'Cetakan ketiga', 'isbn' => '979-97312-8-3',
                'deskripsi' => 'Kisah gadis nelayan yang dinikahkan dengan seorang priyayi, potret feodalisme Jawa dari sudut pandang perempuan.',
                'eksemplar' => [
                    ['kode' => 'BP-0151', 'lokasi' => 'Meja perbaikan', 'status' => 'rusak', 'sejak' => '2026-12-02', 'catatan' => 'Sampul sobek dan basah. Menunggu penggantian dari peminjam.'],
                    ['kode' => 'BP-0152', 'lokasi' => '899.221 TOE'],
                    ['kode' => 'BP-0153', 'lokasi' => '899.221 TOE'],
                ],
            ],
            [
                'slug' => 'nyanyi-sunyi-seorang-bisu', 'judul' => 'Nyanyi Sunyi Seorang Bisu', 'penulis' => $pram, 'kategori' => 'Biografi',
                'penerbit' => 'Lentera Dipantara', 'tahun' => 2000, 'edisi' => 'Cetakan kedua', 'isbn' => '979-97312-1-6',
                'deskripsi' => 'Catatan Pramoedya selama menjadi tahanan politik di Pulau Buru.',
                'eksemplar' => [
                    ['kode' => 'BP-0141', 'lokasi' => '920 TOE'],
                ],
            ],
            [
                'slug' => 'laskar-pelangi', 'judul' => 'Laskar Pelangi', 'penulis' => 'Andrea Hirata', 'kategori' => 'Sastra',
                'penerbit' => 'Bentang Pustaka', 'tahun' => 2005, 'edisi' => 'Cetakan pertama', 'isbn' => '979-3062-79-7',
                'deskripsi' => 'Kisah sepuluh anak di sekolah Muhammadiyah di Belitung dan guru-guru yang memperjuangkan pendidikan mereka.',
                'eksemplar' => [
                    ['kode' => 'BP-0388', 'lokasi' => '899.221 HIR'],
                    ['kode' => 'BP-0389', 'lokasi' => null, 'status' => 'hilang', 'sejak' => '2026-11-25', 'catatan' => 'Tidak ditemukan saat cek rak 25 Nov 2026.'],
                    ['kode' => 'BP-0390', 'lokasi' => '899.221 HIR'],
                ],
            ],
            [
                'slug' => 'sang-pemimpi', 'judul' => 'Sang Pemimpi', 'penulis' => 'Andrea Hirata', 'kategori' => 'Sastra',
                'penerbit' => 'Bentang Pustaka', 'tahun' => 2006, 'edisi' => 'Cetakan pertama', 'isbn' => '979-3062-92-4',
                'deskripsi' => 'Buku kedua tetralogi Laskar Pelangi. Ikal dan Arai bersekolah di SMA sambil bermimpi melanjutkan kuliah ke Prancis.',
                'eksemplar' => [
                    ['kode' => 'BP-0392', 'lokasi' => '899.221 HIR'],
                    ['kode' => 'BP-0393', 'lokasi' => '899.221 HIR'],
                ],
            ],
            [
                'slug' => 'orang-orang-biasa', 'judul' => 'Orang-Orang Biasa', 'penulis' => 'Andrea Hirata', 'kategori' => 'Sastra',
                'penerbit' => 'Bentang Pustaka', 'tahun' => 2019, 'edisi' => null, 'isbn' => null,
                'deskripsi' => 'Sepuluh sahabat dari kota kecil Belantik merencanakan perampokan bank demi biaya kuliah anak salah satu dari mereka.',
                'eksemplar' => [],
            ],
            [
                'slug' => 'cantik-itu-luka', 'judul' => 'Cantik Itu Luka', 'penulis' => 'Eka Kurniawan', 'kategori' => 'Sastra',
                'penerbit' => 'Gramedia Pustaka Utama', 'tahun' => 2015, 'edisi' => 'Cetakan kedua', 'isbn' => '978-602-03-1258-3',
                'deskripsi' => 'Kisah Dewi Ayu dan keturunannya di kota Halimunda, membentang dari masa kolonial hingga sesudah 1965.',
                'eksemplar' => [
                    ['kode' => 'BP-0410', 'lokasi' => '899.221 KUR'],
                    ['kode' => 'BP-0411', 'lokasi' => '899.221 KUR'],
                    ['kode' => 'BP-0412', 'lokasi' => '899.221 KUR'],
                ],
            ],
            [
                'slug' => 'ronggeng-dukuh-paruk', 'judul' => 'Ronggeng Dukuh Paruk', 'penulis' => 'Ahmad Tohari', 'kategori' => 'Sastra',
                'penerbit' => 'Gramedia Pustaka Utama', 'tahun' => 2003, 'edisi' => 'Cetakan ketiga', 'isbn' => '978-979-22-0196-1',
                'deskripsi' => 'Kisah Srintil, ronggeng dari sebuah dukuh kecil di Banyumas, di tengah pergolakan 1965.',
                'eksemplar' => [
                    ['kode' => 'BP-0455', 'lokasi' => '899.221 TOH'],
                    ['kode' => 'BP-0456', 'lokasi' => '899.221 TOH'],
                ],
            ],
            [
                'slug' => 'laut-bercerita', 'judul' => 'Laut Bercerita', 'penulis' => 'Leila S. Chudori', 'kategori' => 'Sastra',
                'penerbit' => 'Kepustakaan Populer Gramedia', 'tahun' => 2017, 'edisi' => 'Cetakan pertama', 'isbn' => '978-602-424-694-5',
                'deskripsi' => 'Kisah Biru Laut dan kawan-kawan aktivis yang dihilangkan menjelang 1998, serta keluarga yang terus menunggu mereka.',
                'eksemplar' => [
                    ['kode' => 'BP-0521', 'lokasi' => '899.221 CHU'],
                ],
            ],
            [
                'slug' => 'pulang', 'judul' => 'Pulang', 'penulis' => 'Leila S. Chudori', 'kategori' => 'Sastra',
                'penerbit' => 'Kepustakaan Populer Gramedia', 'tahun' => 2012, 'edisi' => 'Cetakan pertama', 'isbn' => '978-979-91-0515-8',
                'deskripsi' => 'Kisah eksil politik Indonesia di Paris sesudah 1965 dan putrinya yang datang ke Jakarta pada 1998.',
                'eksemplar' => [
                    ['kode' => 'BP-0207', 'lokasi' => '899.221 CHU'],
                    ['kode' => 'BP-0208', 'lokasi' => '899.221 CHU'],
                ],
            ],
            [
                'slug' => 'negeri-5-menara', 'judul' => 'Negeri 5 Menara', 'penulis' => 'Ahmad Fuadi', 'kategori' => 'Sastra',
                'penerbit' => 'Gramedia Pustaka Utama', 'tahun' => 2009, 'edisi' => 'Cetakan pertama', 'isbn' => '978-979-22-4861-6',
                'deskripsi' => 'Kisah Alif dan sahabat-sahabatnya menempuh pendidikan di sebuah pondok pesantren di Jawa Timur.',
                'eksemplar' => [
                    ['kode' => 'BP-0377', 'lokasi' => '899.221 FUA'],
                ],
            ],
            [
                'slug' => 'dunia-sophie', 'judul' => 'Dunia Sophie', 'penulis' => 'Jostein Gaarder', 'kategori' => 'Filsafat',
                'penerbit' => 'Mizan', 'tahun' => 2014, 'edisi' => 'Edisi baru', 'isbn' => '978-979-433-498-1',
                'deskripsi' => 'Novel pengantar sejarah filsafat Barat, lewat surat-surat misterius yang diterima Sophie Amundsen.',
                'eksemplar' => [
                    ['kode' => 'BP-0640', 'lokasi' => '100 GAA'],
                ],
            ],
            [
                'slug' => 'filosofi-teras', 'judul' => 'Filosofi Teras', 'penulis' => 'Henry Manampiring', 'kategori' => 'Filsafat',
                'penerbit' => 'Kompas', 'tahun' => 2018, 'edisi' => 'Cetakan pertama', 'isbn' => '978-602-412-518-9',
                'deskripsi' => 'Pengantar filsafat Stoa untuk menghadapi emosi negatif dalam kehidupan sehari-hari.',
                'eksemplar' => [
                    ['kode' => 'BP-0633', 'lokasi' => '188 MAN'],
                    ['kode' => 'BP-0634', 'lokasi' => '188 MAN'],
                ],
            ],
            [
                'slug' => 'sejarah-indonesia-modern', 'judul' => 'Sejarah Indonesia Modern 1200–2008', 'penulis' => 'M.C. Ricklefs', 'kategori' => 'Sejarah',
                'penerbit' => 'Serambi', 'tahun' => 2008, 'edisi' => 'Edisi revisi', 'isbn' => '978-979-024-115-8',
                'deskripsi' => 'Sejarah Indonesia sejak masuknya Islam hingga masa Reformasi.',
                'eksemplar' => [
                    ['kode' => 'BP-0718', 'lokasi' => '959.8 RIC'],
                    ['kode' => 'BP-0719', 'lokasi' => '959.8 RIC'],
                ],
            ],
            [
                'slug' => 'atlas-nasional-indonesia', 'judul' => 'Atlas Nasional Indonesia', 'penulis' => 'Badan Informasi Geospasial', 'kategori' => 'Referensi',
                'penerbit' => 'Badan Informasi Geospasial', 'tahun' => 2008, 'edisi' => 'Jilid I', 'isbn' => null,
                'deskripsi' => 'Kumpulan peta tematik wilayah Indonesia.',
                'diarsipkan_pada' => '2026-11-28 14:10',
                'eksemplar' => [
                    ['kode' => 'BP-0901', 'lokasi' => 'R 912 BAD', 'status' => 'diarsipkan', 'sejak' => '2026-11-28', 'catatan' => 'Jilid rusak berat dan tidak bisa diperbaiki.'],
                    ['kode' => 'BP-0902', 'lokasi' => 'R 912 BAD', 'status' => 'diarsipkan', 'sejak' => '2026-11-28', 'catatan' => 'Halaman peta sobek, tidak layak dipakai.'],
                ],
            ],
        ];
    }

    private static function dataAnggota(): array
    {
        return [
            ['nomor' => '5025240017', 'nama' => 'Dimas Prasetyo', 'email' => 'dimas.prasetyo@contoh.id', 'telepon' => '0812 3456 7801', 'berlaku_sampai' => '2027-06-30', 'terdaftar' => '2024-08-03'],
            ['nomor' => '5025240031', 'nama' => 'Sekar Ayuningtyas', 'email' => 'sekar.ayu@contoh.id', 'telepon' => '0812 3456 7890', 'berlaku_sampai' => '2027-07-31', 'terdaftar' => '2024-07-14', 'blokir' => ['pada' => '2026-12-02 10:34', 'oleh' => 'Rina Wulandari', 'alasan' => 'Gadis Pantai (BP-0151) dikembalikan rusak dan belum diganti.']],
            ['nomor' => '5025230112', 'nama' => 'Rizky Ramadhan', 'email' => 'rizky.ramadhan@contoh.id', 'telepon' => '0812 3456 7812', 'berlaku_sampai' => '2027-01-31', 'terdaftar' => '2023-02-10'],
            ['nomor' => '5025240008', 'nama' => 'Nadia Putri Lestari', 'email' => 'nadia.lestari@contoh.id', 'telepon' => '0812 3456 7808', 'berlaku_sampai' => '2027-02-28', 'terdaftar' => '2024-03-05'],
            ['nomor' => '5025230087', 'nama' => 'Bagas Wicaksono', 'email' => null, 'telepon' => '0812 3456 7887', 'berlaku_sampai' => '2027-03-31', 'terdaftar' => '2023-04-18'],
            ['nomor' => '5025250004', 'nama' => 'Aulia Rahmawati', 'email' => 'aulia.rahma@contoh.id', 'telepon' => '0812 3456 7804', 'berlaku_sampai' => '2028-01-31', 'terdaftar' => '2025-01-20'],
            ['nomor' => '5025230145', 'nama' => 'Yohanes Kristanto', 'email' => 'yohanes.k@contoh.id', 'telepon' => null, 'berlaku_sampai' => '2027-05-31', 'terdaftar' => '2023-09-02'],
            ['nomor' => '5025240052', 'nama' => 'Fajar Nugroho', 'email' => 'fajar.nugroho@contoh.id', 'telepon' => '0812 3456 7852', 'berlaku_sampai' => '2027-09-30', 'terdaftar' => '2024-10-11'],
            ['nomor' => '5025240066', 'nama' => 'Wulan Sari', 'email' => 'wulan.sari@contoh.id', 'telepon' => '0812 3456 7866', 'berlaku_sampai' => '2027-11-30', 'terdaftar' => '2024-11-25'],
            ['nomor' => '5025230099', 'nama' => 'Galih Saputra', 'email' => 'galih.saputra@contoh.id', 'telepon' => '0812 3456 7899', 'berlaku_sampai' => '2027-04-30', 'terdaftar' => '2023-05-08'],
            ['nomor' => '5025220045', 'nama' => 'Larasati Handayani', 'email' => 'larasati.h@contoh.id', 'telepon' => '0812 3456 7820', 'berlaku_sampai' => '2026-06-30', 'terdaftar' => '2022-07-01'],
            ['nomor' => '5025220031', 'nama' => 'Hendra Gunawan', 'email' => 'hendra.g@contoh.id', 'telepon' => null, 'berlaku_sampai' => '2026-06-30', 'terdaftar' => '2022-06-20', 'diarsipkan_pada' => '2026-07-15 09:30', 'alasan_arsip' => 'Lulus, keanggotaan tidak diperpanjang.'],
        ];
    }

    private static function pinjamanTercatat(): array
    {
        $rina = 'Rina Wulandari';
        $dewi = 'Dewi Anggraini';
        $admin = 'Admin perpustakaan';

        return [
            ['kode' => 'BP-0388', 'anggota' => '5025240017', 'dipinjam' => '2026-12-10 12:14', 'jatuh_tempo' => '2026-12-17', 'dilayani' => $rina],
            ['kode' => 'BP-0102', 'anggota' => '5025240052', 'dipinjam' => '2026-12-10 11:30', 'jatuh_tempo' => '2026-12-17', 'dilayani' => $rina],
            ['kode' => 'BP-0411', 'anggota' => '5025230099', 'dipinjam' => '2026-12-10 10:50', 'jatuh_tempo' => '2026-12-17', 'dilayani' => $rina],
            ['kode' => 'BP-0640', 'anggota' => '5025230099', 'dipinjam' => '2026-12-08 10:40', 'jatuh_tempo' => '2026-12-15', 'dilayani' => $rina],
            ['kode' => 'BP-0132', 'anggota' => '5025230099', 'dipinjam' => '2026-12-08 10:41', 'jatuh_tempo' => '2026-12-15', 'dilayani' => $rina],
            ['kode' => 'BP-0455', 'anggota' => '5025240017', 'dipinjam' => '2026-12-07 09:12', 'jatuh_tempo' => '2026-12-14', 'dilayani' => $admin],
            ['kode' => 'BP-0153', 'anggota' => '5025240052', 'dipinjam' => '2026-12-07 13:25', 'jatuh_tempo' => '2026-12-14', 'dilayani' => $rina],
            ['kode' => 'BP-0116', 'anggota' => '5025240066', 'dipinjam' => '2026-12-04 10:05', 'jatuh_tempo' => '2026-12-11', 'dilayani' => $rina],
            ['kode' => 'BP-0152', 'anggota' => '5025250004', 'dipinjam' => '2026-12-04 14:48', 'jatuh_tempo' => '2026-12-11', 'dilayani' => $rina],
            ['kode' => 'BP-0392', 'anggota' => '5025230145', 'dipinjam' => '2026-12-02 11:10', 'jatuh_tempo' => '2026-12-09', 'dilayani' => $rina],
            ['kode' => 'BP-0105', 'anggota' => '5025250004', 'dipinjam' => '2026-12-01 09:35', 'jatuh_tempo' => '2026-12-08', 'dilayani' => $admin],
            ['kode' => 'BP-0521', 'anggota' => '5025230087', 'dipinjam' => '2026-11-30 13:50', 'jatuh_tempo' => '2026-12-07', 'dilayani' => $dewi],
            ['kode' => 'BP-0718', 'anggota' => '5025240008', 'dipinjam' => '2026-11-27 10:20', 'jatuh_tempo' => '2026-12-04', 'dilayani' => $dewi],
            ['kode' => 'BP-0633', 'anggota' => '5025230112', 'dipinjam' => '2026-11-26 15:30', 'jatuh_tempo' => '2026-12-03', 'dilayani' => $rina],
            ['kode' => 'BP-0207', 'anggota' => '5025240031', 'dipinjam' => '2026-11-24 10:12', 'jatuh_tempo' => '2026-12-01', 'dilayani' => $dewi],
            ['kode' => 'BP-0410', 'anggota' => '5025240066', 'dipinjam' => '2026-12-03 10:00', 'jatuh_tempo' => '2026-12-10', 'dikembalikan' => '2026-12-10 11:52', 'kondisi' => 'normal', 'dilayani' => $rina, 'diterima' => $rina],
            ['kode' => 'BP-0456', 'anggota' => '5025230099', 'dipinjam' => '2026-12-02 09:45', 'jatuh_tempo' => '2026-12-09', 'dikembalikan' => '2026-12-10 10:47', 'kondisi' => 'normal', 'dilayani' => $rina, 'diterima' => $rina],
            ['kode' => 'BP-0377', 'anggota' => '5025240066', 'dipinjam' => '2026-12-03 10:01', 'jatuh_tempo' => '2026-12-10', 'dikembalikan' => '2026-12-10 09:21', 'kondisi' => 'normal', 'dilayani' => $rina, 'diterima' => $rina],
            ['kode' => 'BP-0151', 'anggota' => '5025240031', 'dipinjam' => '2026-11-18 14:00', 'jatuh_tempo' => '2026-11-25', 'dikembalikan' => '2026-12-02 10:30', 'kondisi' => 'rusak', 'catatan' => 'Sampul sobek dan basah.', 'dilayani' => $dewi, 'diterima' => $rina],
            ['kode' => 'BP-0104', 'anggota' => '5025230099', 'dipinjam' => '2026-11-12 11:00', 'jatuh_tempo' => '2026-11-19', 'dikembalikan' => '2026-11-19 15:20', 'kondisi' => 'rusak', 'catatan' => 'Halaman 120 sampai 136 lepas.', 'dilayani' => $rina, 'diterima' => $dewi],
            ['kode' => 'BP-0521', 'anggota' => '5025240031', 'dipinjam' => '2026-11-02 10:00', 'jatuh_tempo' => '2026-11-09', 'dikembalikan' => '2026-11-06 13:10', 'kondisi' => 'normal', 'dilayani' => $dewi, 'diterima' => $dewi],
            ['kode' => 'BP-0101', 'anggota' => '5025250004', 'dipinjam' => '2026-11-03 09:30', 'jatuh_tempo' => '2026-11-10', 'dikembalikan' => '2026-11-13 10:05', 'kondisi' => 'normal', 'dilayani' => $rina, 'diterima' => $rina],
            ['kode' => 'BP-0103', 'anggota' => '5025240066', 'dipinjam' => '2026-10-20 14:15', 'jatuh_tempo' => '2026-10-27', 'dikembalikan' => '2026-10-26 09:40', 'kondisi' => 'normal', 'dilayani' => $dewi, 'diterima' => $rina],
            ['kode' => 'BP-0410', 'anggota' => '5025240031', 'dipinjam' => '2026-10-13 11:00', 'jatuh_tempo' => '2026-10-20', 'dikembalikan' => '2026-10-22 16:00', 'kondisi' => 'normal', 'dilayani' => $rina, 'diterima' => $dewi],
            ['kode' => 'BP-0101', 'anggota' => '5025240017', 'dipinjam' => '2026-10-02 10:30', 'jatuh_tempo' => '2026-10-09', 'dikembalikan' => '2026-10-09 15:45', 'kondisi' => 'normal', 'dilayani' => $rina, 'diterima' => $rina],
            ['kode' => 'BP-0633', 'anggota' => '5025240031', 'dipinjam' => '2026-10-01 13:00', 'jatuh_tempo' => '2026-10-08', 'dikembalikan' => '2026-10-06 10:10', 'kondisi' => 'normal', 'dilayani' => $dewi, 'diterima' => $dewi],
            ['kode' => 'BP-0390', 'anggota' => '5025240031', 'dipinjam' => '2026-09-15 09:00', 'jatuh_tempo' => '2026-09-22', 'dikembalikan' => '2026-09-18 11:30', 'kondisi' => 'normal', 'dilayani' => $rina, 'diterima' => $rina],
            ['kode' => 'BP-0640', 'anggota' => '5025220045', 'dipinjam' => '2026-06-02 10:00', 'jatuh_tempo' => '2026-06-09', 'dikembalikan' => '2026-06-08 14:20', 'kondisi' => 'normal', 'dilayani' => $admin, 'diterima' => $admin],
            ['kode' => 'BP-0719', 'anggota' => '5025220031', 'dipinjam' => '2026-05-11 10:30', 'jatuh_tempo' => '2026-05-18', 'dikembalikan' => '2026-05-15 13:00', 'kondisi' => 'normal', 'dilayani' => $admin, 'diterima' => $admin],
        ];
    }
}
