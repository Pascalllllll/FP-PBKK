<?php

use App\Support\DataContoh;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Fluent;
use Illuminate\Support\MessageBag;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

$halaman = function (Collection $item, Request $request, int $perHalaman): LengthAwarePaginator {
    $terakhir = max(1, (int) ceil($item->count() / $perHalaman));
    $sekarang = min(max(1, (int) $request->query('halaman', 1)), $terakhir);

    return new LengthAwarePaginator(
        $item->forPage($sekarang, $perHalaman)->values(),
        $item->count(),
        $perHalaman,
        $sekarang,
        ['path' => $request->url(), 'pageName' => 'halaman', 'query' => Arr::except($request->query(), 'halaman')],
    );
};

$rentang = function (Request $request): array {
    $hariIni = DataContoh::hariIni();
    $bawaan = ['dari' => $hariIni->startOfMonth(), 'sampai' => $hariIni->startOfDay()];
    $galat = new MessageBag;

    $baca = function (string $kunci) use ($request, $hariIni, $galat, $bawaan): CarbonImmutable {
        $nilai = $request->query($kunci);

        if ($nilai === null || $nilai === '') {
            return $bawaan[$kunci];
        }

        if (! is_string($nilai) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $nilai, $bagian) || ! checkdate((int) $bagian[2], (int) $bagian[3], (int) $bagian[1])) {
            $galat->add($kunci, 'Tanggal belum lengkap atau tidak valid.');

            return $bawaan[$kunci];
        }

        $tanggal = DataContoh::tanggal($nilai);

        if ($tanggal->gt($hariIni)) {
            $galat->add($kunci, 'Tanggal tidak boleh melewati hari ini.');

            return $bawaan[$kunci];
        }

        return $tanggal;
    };

    $dari = $baca('dari');
    $sampai = $baca('sampai');

    if ($galat->isEmpty() && $dari->gt($sampai)) {
        $galat->add('sampai', 'Tanggal akhir harus sama dengan atau setelah tanggal awal.');
    }

    if ($galat->isEmpty() && $dari->diffInDays($sampai) > 365) {
        $galat->add('sampai', 'Rentang paling panjang satu tahun.');
    }

    return $galat->isEmpty() ? [$dari, $sampai, $galat] : [$bawaan['dari'], $bawaan['sampai'], $galat];
};

$sudahDiproses = fn (Request $request): bool => in_array((string) $request->input('id_permintaan'), $request->session()->get('permintaan_selesai', []), true);

$tandaiDiproses = function (Request $request): void {
    $selesai = $request->session()->get('permintaan_selesai', []);
    $request->session()->put('permintaan_selesai', array_slice([...$selesai, (string) $request->input('id_permintaan')], -50));
};

$hambatanTeks = function (Fluent $anggota): string {
    $batas = DataContoh::kebijakan()->batas_pinjaman;

    return match (DataContoh::hambatanPinjam($anggota)) {
        'diarsipkan' => "{$anggota->nama} sudah diarsipkan dan tidak bisa meminjam lagi.",
        'diblokir' => "{$anggota->nama} sedang diblokir. Buka blokir di halaman anggota bila masalahnya sudah selesai.",
        'kedaluwarsa' => "Keanggotaan {$anggota->nama} berakhir ".$anggota->berlaku_sampai->translatedFormat('j F Y').'. Perpanjang dulu di halaman anggota.',
        'terlambat' => "{$anggota->nama} masih memegang {$anggota->terlambat_sekarang->count()} buku yang lewat jatuh tempo. Catat pengembaliannya dulu.",
        'batas' => "{$anggota->nama} sudah meminjam {$anggota->pinjaman_aktif->count()} dari {$batas} eksemplar. Tunggu sampai ada yang dikembalikan.",
        default => '',
    };
};

$statusEksemplarTeks = fn (Fluent $eksemplar): string => match ($eksemplar->status) {
    'dipinjam' => "Eksemplar {$eksemplar->kode} sudah dipinjam. Pilih eksemplar lain.",
    'rusak' => "Eksemplar {$eksemplar->kode} sedang rusak. Pilih eksemplar lain.",
    'hilang' => "Eksemplar {$eksemplar->kode} tercatat hilang. Pilih eksemplar lain.",
    'diarsipkan' => "Eksemplar {$eksemplar->kode} sudah diarsipkan. Pilih eksemplar lain.",
    default => '',
};

$csv = function (string $berkas, array $kepala, Collection $baris) {
    return response()->streamDownload(function () use ($kepala, $baris) {
        $keluaran = fopen('php://output', 'w');
        fwrite($keluaran, "\xEF\xBB\xBF");

        foreach ($baris->prepend($kepala) as $kolom) {
            fputcsv($keluaran, array_map(
                fn ($nilai) => is_string($nilai) && preg_match('/^[=+\-@\t\r]/', $nilai) ? "'".$nilai : $nilai,
                $kolom,
            ), escape: '');
        }

        fclose($keluaran);
    }, $berkas, ['Content-Type' => 'text/csv; charset=UTF-8']);
};

$aturanJudul = fn () => [
    'judul' => ['required', 'string', 'max:200'],
    'penulis' => ['required', 'string', 'max:150'],
    'kategori' => ['required', Rule::in(DataContoh::kategoriAktif()->all())],
    'isbn' => ['nullable', 'string', 'max:20', 'regex:/^[0-9Xx\s-]+$/'],
    'edisi' => ['nullable', 'string', 'max:60'],
    'penerbit' => ['nullable', 'string', 'max:150'],
    'tahun' => ['nullable', 'integer', 'between:1500,'.DataContoh::hariIni()->year],
    'deskripsi' => ['nullable', 'string', 'max:2000'],
];

$aturanAnggota = fn () => [
    'nama' => ['required', 'string', 'max:120'],
    'berlaku_sampai' => ['required', 'date_format:Y-m-d'],
    'email' => ['nullable', 'email', 'max:120'],
    'telepon' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s-]+$/'],
];

Route::get('/', function (Request $request) use ($halaman) {
    $q = trim((string) $request->query('q', ''));
    $semuaKategori = DataContoh::judulKatalog()->pluck('kategori')->unique()->sort()->values();
    $kategori = collect(Arr::wrap($request->query('kategori', [])))->intersect($semuaKategori)->values();
    $tersedia = $request->boolean('tersedia');
    $urut = $request->query('urut') === 'terbaru' ? 'terbaru' : 'judul';

    $cocok = DataContoh::judulKatalog()
        ->filter(fn (Fluent $judul) => DataContoh::cocok($judul, $q))
        ->when($tersedia, fn (Collection $daftar) => $daftar->where('tersedia', '>', 0));

    $hasil = $cocok
        ->when($kategori->isNotEmpty(), fn (Collection $daftar) => $daftar->whereIn('kategori', $kategori->all()))
        ->sortBy($urut === 'terbaru' ? [['tahun', 'desc'], ['id', 'asc']] : [['judul', 'asc'], ['id', 'asc']])
        ->values();

    return view('katalog.index', [
        'hasil' => $halaman($hasil, $request, 20),
        'q' => $q,
        'kategoriDipilih' => $kategori->all(),
        'hanyaTersedia' => $tersedia,
        'urut' => $urut,
        'jumlahKategori' => $semuaKategori->mapWithKeys(fn (string $nama) => [$nama => $cocok->where('kategori', $nama)->count()]),
        'totalJudul' => DataContoh::judulKatalog()->count(),
    ]);
})->name('katalog.index');

Route::get('judul/{slug}', function (string $slug) {
    $judul = DataContoh::judulKatalog()->firstWhere('slug', $slug) ?? abort(404);

    return view('katalog.show', [
        'judul' => $judul,
        'lainnya' => DataContoh::judulKatalog()->where('penulis', $judul->penulis)->where('slug', '!=', $slug)->take(4)->values(),
    ]);
})->name('katalog.show');

Route::get('masuk', function () {
    if (DataContoh::akun(session('akun_demo'))?->aktif) {
        return redirect()->route('staf.dashboard');
    }

    return view('auth.masuk');
})->name('masuk');

Route::post('masuk', function (Request $request) {
    $data = $request->validate([
        'nama_pengguna' => ['required', 'string', 'max:60'],
        'kata_sandi' => ['required', 'string'],
    ]);

    $akun = DataContoh::akun($data['nama_pengguna']);

    if (! $akun) {
        return back()->withErrors(['nama_pengguna' => 'Nama pengguna atau kata sandi salah.'])->onlyInput('nama_pengguna');
    }

    if (! $akun->aktif) {
        return back()->withErrors(['nama_pengguna' => 'Akun ini sudah dinonaktifkan. Hubungi admin perpustakaan.'])->onlyInput('nama_pengguna');
    }

    $request->session()->regenerate();
    $request->session()->put('akun_demo', $akun->nama_pengguna);

    return redirect()->intended(route('staf.dashboard'));
})->middleware('throttle:10,1')->name('masuk.proses');

Route::post('keluar', function (Request $request) {
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('masuk')->with('keluar', true);
})->name('keluar');

Route::prefix('staf')->name('staf.')->middleware('sesi.demo')->group(function () use ($halaman, $rentang, $csv, $aturanJudul, $aturanAnggota, $sudahDiproses, $tandaiDiproses, $hambatanTeks, $statusEksemplarTeks) {
    Route::get('/', function () {
        $hariIni = DataContoh::hariIni();

        return view('staf.dashboard', [
            'hariIni' => $hariIni,
            'statistik' => DataContoh::statistik(),
            'terlambat' => DataContoh::pinjamanTerlambat(),
            'jatuhTempoBesok' => DataContoh::pinjamanAktif()
                ->filter(fn (Fluent $p) => $p->jatuh_tempo->isSameDay($hariIni->addDay()))
                ->sortBy('nama_anggota')
                ->values(),
            'aktivitas' => DataContoh::aktivitasHariIni(),
            'bermasalah' => DataContoh::semuaEksemplar()->whereIn('status', ['rusak', 'hilang'])->values(),
        ]);
    })->name('dashboard');

    Route::get('peminjaman', function (Request $request) use ($hambatanTeks, $statusEksemplarTeks) {
        $kueriAnggota = trim((string) $request->query('anggota', ''));
        $kueriEksemplar = trim((string) $request->query('eksemplar', ''));
        $calonAnggota = $kueriAnggota === '' ? collect() : DataContoh::cariAnggotaDengan($kueriAnggota);
        $anggota = $calonAnggota->count() === 1 ? $calonAnggota->first() : null;
        $hambatan = $anggota && DataContoh::hambatanPinjam($anggota) ? $hambatanTeks($anggota) : null;
        $calonEksemplar = $anggota && ! $hambatan && $kueriEksemplar !== '' ? DataContoh::cariEksemplarDengan($kueriEksemplar) : collect();
        $eksemplar = $calonEksemplar->count() === 1 ? $calonEksemplar->first() : null;

        return view('staf.peminjaman', [
            'kueriAnggota' => $kueriAnggota,
            'kueriEksemplar' => $kueriEksemplar,
            'calonAnggota' => $calonAnggota,
            'anggota' => $anggota,
            'hambatan' => $hambatan,
            'calonEksemplar' => $calonEksemplar,
            'eksemplar' => $eksemplar,
            'statusEksemplar' => $eksemplar ? $statusEksemplarTeks($eksemplar) : '',
            'alternatif' => $eksemplar && $eksemplar->status !== 'tersedia'
                ? DataContoh::cariJudul($eksemplar->slug)->eksemplar->where('status', 'tersedia')->values()
                : collect(),
            'kebijakan' => DataContoh::kebijakan(),
            'jatuhTempo' => DataContoh::hariIni()->addDays(DataContoh::kebijakan()->lama_pinjam),
            'idPermintaan' => (string) Str::uuid(),
        ]);
    })->name('peminjaman');

    Route::post('peminjaman', function (Request $request) use ($sudahDiproses, $tandaiDiproses, $hambatanTeks, $statusEksemplarTeks) {
        $data = $request->validate([
            'anggota' => ['required', 'string', 'max:30'],
            'eksemplar' => ['required', 'string', 'max:30'],
            'id_permintaan' => ['required', 'uuid'],
        ]);

        if ($sudahDiproses($request)) {
            return redirect()->route('staf.peminjaman', ['anggota' => $data['anggota']])->with('berhasil', [
                'judul' => 'Peminjaman ini sudah tersimpan sebelumnya.',
                'rinci' => 'Formulir yang sama terkirim dua kali. Tidak ada transaksi ganda yang dicatat.',
            ]);
        }

        $anggota = DataContoh::cariAnggota($data['anggota']);
        $eksemplar = DataContoh::cariEksemplar($data['eksemplar']);
        $terbaru = 'Data di bawah sudah memakai status terbaru.';

        if (! $anggota) {
            return redirect()->route('staf.peminjaman')->with('gagal', ['judul' => "Nomor anggota {$data['anggota']} tidak ditemukan.", 'rinci' => 'Periksa nomornya lalu cari ulang.']);
        }

        if (DataContoh::hambatanPinjam($anggota)) {
            return redirect()->route('staf.peminjaman', ['anggota' => $anggota->nomor])->with('gagal', ['judul' => $hambatanTeks($anggota), 'rinci' => $terbaru]);
        }

        if (! $eksemplar) {
            return redirect()->route('staf.peminjaman', ['anggota' => $anggota->nomor])->with('gagal', ['judul' => "Kode {$data['eksemplar']} tidak ditemukan.", 'rinci' => 'Periksa kodenya lalu pindai ulang.']);
        }

        if ($eksemplar->status !== 'tersedia') {
            return redirect()->route('staf.peminjaman', ['anggota' => $anggota->nomor, 'eksemplar' => $eksemplar->kode])->with('gagal', ['judul' => $statusEksemplarTeks($eksemplar), 'rinci' => $terbaru]);
        }

        $tandaiDiproses($request);
        $jatuhTempo = DataContoh::hariIni()->addDays(DataContoh::kebijakan()->lama_pinjam);

        return redirect()->route('staf.peminjaman', ['anggota' => $anggota->nomor])->with('berhasil', [
            'judul' => "{$eksemplar->judul} ({$eksemplar->kode}) dipinjam {$anggota->nama}.",
            'rinci' => 'Jatuh tempo '.$jatuhTempo->translatedFormat('l, j F Y').'. Pindai buku berikutnya untuk anggota yang sama.',
        ]);
    })->name('peminjaman.simpan');

    Route::get('pengembalian', function (Request $request) {
        $kueri = trim((string) $request->query('eksemplar', ''));
        $calon = $kueri === '' ? collect() : DataContoh::cariEksemplarDengan($kueri);
        $eksemplar = $calon->count() === 1 ? $calon->first() : null;

        return view('staf.pengembalian', [
            'kueri' => $kueri,
            'calon' => $calon,
            'eksemplar' => $eksemplar,
            'anggota' => $eksemplar?->pinjaman ? DataContoh::cariAnggota($eksemplar->pinjaman->nomor_anggota) : null,
            'dikembalikanHariIni' => DataContoh::aktivitasHariIni()->where('jenis', 'dikembalikan')->pluck('pinjaman')->values(),
            'idPermintaan' => (string) Str::uuid(),
        ]);
    })->name('pengembalian');

    Route::post('pengembalian', function (Request $request) use ($sudahDiproses, $tandaiDiproses) {
        $data = $request->validate([
            'eksemplar' => ['required', 'string', 'max:30'],
            'kondisi' => ['required', Rule::in(['normal', 'rusak'])],
            'catatan' => ['nullable', 'required_if:kondisi,rusak', 'string', 'max:500'],
            'id_permintaan' => ['required', 'uuid'],
        ]);

        if ($sudahDiproses($request)) {
            return redirect()->route('staf.pengembalian')->with('berhasil', [
                'judul' => 'Pengembalian ini sudah tercatat sebelumnya.',
                'rinci' => 'Formulir yang sama terkirim dua kali. Tidak ada transaksi ganda yang dicatat.',
            ]);
        }

        $eksemplar = DataContoh::cariEksemplar($data['eksemplar']);

        if (! $eksemplar?->pinjaman) {
            return redirect()->route('staf.pengembalian', ['eksemplar' => $data['eksemplar']])
                ->with('gagal', ['judul' => 'Tidak ada pengembalian yang dicatat.', 'rinci' => 'Eksemplar ini tidak punya pinjaman aktif. Mungkin sudah dikembalikan sebelumnya.']);
        }

        $tandaiDiproses($request);
        $pinjaman = $eksemplar->pinjaman;
        $statusBaru = $data['kondisi'] === 'rusak' ? 'Rusak' : 'Tersedia';

        return redirect()->route('staf.pengembalian')->with('berhasil', [
            'judul' => "{$pinjaman->judul} ({$pinjaman->kode}) diterima dari {$pinjaman->nama_anggota}.",
            'rinci' => "Status eksemplar sekarang {$statusBaru}. ".($pinjaman->terlambat > 0 ? "Dikembalikan terlambat {$pinjaman->terlambat} hari." : 'Dikembalikan tepat waktu.'),
        ]);
    })->name('pengembalian.simpan');

    Route::get('koleksi', function (Request $request) use ($halaman) {
        $q = trim((string) $request->query('q', ''));
        $kategori = DataContoh::kategori()->pluck('nama')->contains($request->query('kategori')) ? $request->query('kategori') : '';
        $status = in_array($request->query('status'), ['tersedia', 'habis', 'bermasalah', 'kosong', 'diarsipkan'], true) ? $request->query('status') : '';

        $hasil = DataContoh::semuaJudul()
            ->filter(fn (Fluent $judul) => DataContoh::cocok($judul, $q))
            ->when($kategori !== '', fn (Collection $daftar) => $daftar->where('kategori', $kategori))
            ->filter(fn (Fluent $judul) => match ($status) {
                'tersedia' => ! $judul->diarsipkan && $judul->tersedia > 0,
                'habis' => ! $judul->diarsipkan && $judul->jumlah_eksemplar > 0 && $judul->tersedia === 0,
                'bermasalah' => $judul->tidak_layak > 0,
                'kosong' => ! $judul->diarsipkan && $judul->jumlah_eksemplar === 0,
                'diarsipkan' => $judul->diarsipkan,
                default => ! $judul->diarsipkan,
            })
            ->sortBy([['judul', 'asc'], ['id', 'asc']])
            ->values();

        return view('staf.koleksi.index', [
            'hasil' => $halaman($hasil, $request, 10),
            'q' => $q,
            'kategori' => $kategori,
            'status' => $status,
            'daftarKategori' => DataContoh::kategori()->sortBy('nama')->values(),
            'kategoriAktif' => DataContoh::kategoriAktif(),
        ]);
    })->name('koleksi.index');

    Route::post('koleksi', function (Request $request) use ($aturanJudul) {
        $data = $request->validateWithBag('tambahJudul', $aturanJudul());
        $sama = DataContoh::judulDenganIsbn($data['isbn'] ?? null);

        if ($sama && ! $request->boolean('konfirmasi_isbn')) {
            return back()->withInput()
                ->withErrors(['isbn' => "ISBN ini sudah dipakai oleh “{$sama->judul}”. Periksa dulu apakah datanya sama."], 'tambahJudul')
                ->with('isbnGanda', ['slug' => $sama->slug, 'judul' => $sama->judul]);
        }

        return redirect()->route('staf.koleksi.index')->with('berhasil', [
            'judul' => "{$data['judul']} ditambahkan ke koleksi.",
            'rinci' => 'Judul baru muncul di katalog publik setelah punya minimal satu eksemplar.',
        ]);
    })->name('koleksi.simpan');

    Route::get('koleksi/kategori', fn (Request $request) => view('staf.koleksi.kategori', [
        'daftarKategori' => $halaman(DataContoh::kategori()->sortBy([['diarsipkan_pada', 'asc'], ['nama', 'asc']])->values(), $request, 10),
    ]))->name('kategori.index');

    Route::post('koleksi/kategori', function (Request $request) {
        $data = $request->validateWithBag('tambahKategori', [
            'nama' => ['required', 'string', 'max:50', function (string $atribut, mixed $nilai, Closure $gagal) {
                if ($ada = DataContoh::namaKategoriDipakai((string) $nilai)) {
                    $gagal("Kategori “{$ada->nama}” sudah ada".($ada->diarsipkan_pada ? ' di arsip.' : '.'));
                }
            }],
        ]);

        return redirect()->route('staf.kategori.index')->with('berhasil', 'Kategori '.Str::squish($data['nama']).' ditambahkan.');
    })->name('kategori.simpan');

    Route::put('koleksi/kategori/{slug}', function (Request $request, string $slug) {
        $kategori = DataContoh::cariKategori($slug) ?? abort(404);
        $data = $request->validateWithBag('ubahKategori', [
            'slug' => ['required'],
            'nama' => ['required', 'string', 'max:50', function (string $atribut, mixed $nilai, Closure $gagal) use ($slug) {
                if ($ada = DataContoh::namaKategoriDipakai((string) $nilai, $slug)) {
                    $gagal("Kategori “{$ada->nama}” sudah ada.");
                }
            }],
        ]);

        return redirect()->route('staf.kategori.index')->with('berhasil', "Kategori {$kategori->nama} diganti menjadi ".Str::squish($data['nama']).'.');
    })->name('kategori.ubah');

    Route::post('koleksi/kategori/{slug}/arsip', function (Request $request, string $slug) {
        $kategori = DataContoh::cariKategori($slug) ?? abort(404);

        if ($kategori->diarsipkan_pada) {
            return back()->with('gagal', "Kategori {$kategori->nama} sudah diarsipkan.");
        }

        if ($kategori->judul_aktif > 0) {
            return back()->with('gagal', ['judul' => "Kategori {$kategori->nama} belum bisa diarsipkan.", 'rinci' => "Pindahkan {$kategori->judul_aktif} judul aktif ke kategori lain dulu."]);
        }

        $request->validateWithBag('arsipKategori', ['slug' => ['required'], 'alasan' => ['required', 'string', 'max:300']]);

        return redirect()->route('staf.kategori.index')->with('berhasil', "Kategori {$kategori->nama} diarsipkan. Judul lama di kategori ini tetap tercatat.");
    })->middleware('sesi.demo:Admin')->name('kategori.arsip');

    Route::get('koleksi/{slug}', function (string $slug) {
        $judul = DataContoh::cariJudul($slug) ?? abort(404);

        return view('staf.koleksi.show', [
            'judul' => $judul,
            'riwayat' => DataContoh::pinjaman()->where('slug', $slug)->values(),
            'kategoriAktif' => DataContoh::kategoriAktif(),
        ]);
    })->name('koleksi.show');

    Route::put('koleksi/{slug}', function (Request $request, string $slug) use ($aturanJudul) {
        $judul = DataContoh::cariJudul($slug) ?? abort(404);
        $data = $request->validateWithBag('ubahJudul', $aturanJudul());
        $sama = DataContoh::judulDenganIsbn($data['isbn'] ?? null, $slug);

        if ($sama && ! $request->boolean('konfirmasi_isbn')) {
            return back()->withInput()
                ->withErrors(['isbn' => "ISBN ini sudah dipakai oleh “{$sama->judul}”. Periksa dulu apakah datanya sama."], 'ubahJudul')
                ->with('isbnGanda', ['slug' => $sama->slug, 'judul' => $sama->judul]);
        }

        return redirect()->route('staf.koleksi.show', $judul->slug)->with('berhasil', 'Perubahan data judul disimpan.');
    })->name('koleksi.ubah');

    Route::post('koleksi/{slug}/arsip', function (Request $request, string $slug) {
        $judul = DataContoh::cariJudul($slug) ?? abort(404);

        if ($judul->diarsipkan) {
            return back()->with('gagal', "{$judul->judul} sudah diarsipkan.");
        }

        if ($judul->jumlah_eksemplar > 0) {
            return back()->with('gagal', ['judul' => 'Judul belum bisa diarsipkan.', 'rinci' => "Arsipkan dulu {$judul->jumlah_eksemplar} eksemplar yang masih beredar."]);
        }

        $request->validateWithBag('arsipJudul', ['alasan' => ['required', 'string', 'max:300']]);

        return redirect()->route('staf.koleksi.show', $judul->slug)->with('berhasil', "{$judul->judul} diarsipkan dan tidak tampil lagi di katalog publik.");
    })->middleware('sesi.demo:Admin')->name('koleksi.arsip');

    Route::post('koleksi/{slug}/eksemplar', function (Request $request, string $slug) {
        $judul = DataContoh::cariJudul($slug) ?? abort(404);
        $data = $request->validateWithBag('tambahEksemplar', [
            'kode' => ['required', 'string', 'max:30', function (string $atribut, mixed $nilai, Closure $gagal) {
                if ($ada = DataContoh::cariEksemplar((string) $nilai)) {
                    $gagal("Kode {$ada->kode} sudah dipakai eksemplar lain".($ada->status === 'diarsipkan' ? ' yang sudah diarsipkan.' : '.'));
                }
            }],
            'lokasi' => ['required', 'string', 'max:60'],
        ]);

        return redirect()->route('staf.koleksi.show', $judul->slug)->with('berhasil', 'Eksemplar '.trim($data['kode'])." ditambahkan ke {$judul->judul}.");
    })->name('eksemplar.simpan');

    Route::patch('eksemplar/{kode}', function (Request $request, string $kode) {
        $eksemplar = DataContoh::cariEksemplar($kode) ?? abort(404);

        if (in_array($eksemplar->status, ['dipinjam', 'diarsipkan'], true)) {
            return back()->with('gagal', ['judul' => "Kondisi {$eksemplar->kode} tidak bisa diubah.", 'rinci' => $eksemplar->status === 'dipinjam' ? 'Eksemplar sedang dipinjam. Catat kondisinya saat pengembalian.' : 'Eksemplar sudah diarsipkan.']);
        }

        $data = $request->validateWithBag('ubahKondisi', [
            'kode' => ['required'],
            'status_baru' => ['required', Rule::in($eksemplar->status === 'tersedia' ? ['rusak', 'hilang'] : ['tersedia'])],
            'alasan' => ['required', 'string', 'max:300'],
            'lokasi' => ['nullable', 'required_if:status_baru,tersedia', 'string', 'max:60'],
        ]);

        return redirect()->route('staf.koleksi.show', $eksemplar->slug)->with('berhasil', "Kondisi {$eksemplar->kode} diubah menjadi ".Str::ucfirst($data['status_baru']).'.');
    })->name('eksemplar.kondisi');

    Route::post('eksemplar/{kode}/arsip', function (Request $request, string $kode) {
        $eksemplar = DataContoh::cariEksemplar($kode) ?? abort(404);

        if ($eksemplar->status === 'diarsipkan') {
            return back()->with('gagal', "{$eksemplar->kode} sudah diarsipkan.");
        }

        if ($eksemplar->status === 'dipinjam') {
            return back()->with('gagal', ['judul' => "{$eksemplar->kode} belum bisa diarsipkan.", 'rinci' => 'Eksemplar sedang dipinjam. Tunggu sampai dikembalikan.']);
        }

        $request->validateWithBag('arsipEksemplar', ['kode' => ['required'], 'alasan' => ['required', 'string', 'max:300']]);

        return redirect()->route('staf.koleksi.show', $eksemplar->slug)->with('berhasil', "{$eksemplar->kode} diarsipkan. Kodenya tidak bisa dipakai lagi.");
    })->middleware('sesi.demo:Admin')->name('eksemplar.arsip');

    Route::get('anggota', function (Request $request) use ($halaman) {
        $q = trim((string) $request->query('q', ''));
        $status = in_array($request->query('status'), ['aktif', 'terlambat', 'diblokir', 'kedaluwarsa', 'diarsipkan'], true) ? $request->query('status') : '';
        $kata = Str::lower(Str::ascii($q));

        $hasil = DataContoh::anggota()
            ->filter(fn (Fluent $anggota) => $kata === '' || str_contains(Str::lower($anggota->nomor), $kata) || str_contains(Str::lower(Str::ascii($anggota->nama)), $kata))
            ->filter(fn (Fluent $anggota) => match ($status) {
                '' => $anggota->status !== 'diarsipkan',
                'terlambat' => $anggota->terlambat_sekarang->isNotEmpty(),
                default => $anggota->status === $status,
            })
            ->values();

        return view('staf.anggota.index', [
            'hasil' => $halaman($hasil, $request, 10),
            'q' => $q,
            'status' => $status,
            'kebijakan' => DataContoh::kebijakan(),
        ]);
    })->name('anggota.index');

    Route::post('anggota', function (Request $request) use ($aturanAnggota) {
        $data = $request->validateWithBag('tambahAnggota', [
            'nomor' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9.-]+$/', function (string $atribut, mixed $nilai, Closure $gagal) {
                if ($ada = DataContoh::cariAnggota((string) $nilai)) {
                    $gagal("Nomor {$ada->nomor} sudah dipakai {$ada->nama}.");
                }
            }],
            ...$aturanAnggota(),
            'berlaku_sampai' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.DataContoh::hariIni()->toDateString()],
        ]);

        return redirect()->route('staf.anggota.index')->with('berhasil', [
            'judul' => "{$data['nama']} terdaftar dengan nomor ".trim($data['nomor']).'.',
            'rinci' => 'Berlaku sampai '.DataContoh::tanggal($data['berlaku_sampai'])->translatedFormat('j F Y').'.',
        ]);
    })->name('anggota.simpan');

    Route::get('anggota/{nomor}', fn (string $nomor) => view('staf.anggota.show', [
        'anggota' => DataContoh::cariAnggota($nomor) ?? abort(404),
        'kebijakan' => DataContoh::kebijakan(),
    ]))->name('anggota.show');

    Route::put('anggota/{nomor}', function (Request $request, string $nomor) use ($aturanAnggota) {
        $anggota = DataContoh::cariAnggota($nomor) ?? abort(404);
        $data = $request->validateWithBag('ubahAnggota', $aturanAnggota());
        $berlaku = DataContoh::tanggal($data['berlaku_sampai']);
        $pulih = $anggota->status === 'kedaluwarsa' && $berlaku->gte(DataContoh::hariIni()->startOfDay());

        return redirect()->route('staf.anggota.show', $anggota->nomor)->with('berhasil', [
            'judul' => 'Data anggota disimpan.',
            'rinci' => $pulih ? 'Masa berlaku diperpanjang, status kembali Aktif.' : '',
        ]);
    })->name('anggota.ubah');

    Route::patch('anggota/{nomor}/blokir', function (Request $request, string $nomor) {
        $anggota = DataContoh::cariAnggota($nomor) ?? abort(404);
        abort_if($anggota->status === 'diarsipkan', 404);
        $buka = $anggota->status === 'diblokir';
        $request->validateWithBag($buka ? 'bukaBlokir' : 'blokir', ['alasan' => ['required', 'string', 'max:300']]);

        return redirect()->route('staf.anggota.show', $anggota->nomor)->with('berhasil', $buka
            ? "Blokir {$anggota->nama} dibuka. Status dihitung ulang dari masa berlaku dan pinjaman terlambat."
            : "{$anggota->nama} diblokir. Pengembalian buku tetap bisa dicatat.");
    })->name('anggota.blokir');

    Route::post('anggota/{nomor}/arsip', function (Request $request, string $nomor) {
        $anggota = DataContoh::cariAnggota($nomor) ?? abort(404);

        if ($anggota->status === 'diarsipkan') {
            return back()->with('gagal', "{$anggota->nama} sudah diarsipkan.");
        }

        if ($anggota->pinjaman_aktif->isNotEmpty()) {
            return back()->with('gagal', ['judul' => "{$anggota->nama} belum bisa diarsipkan.", 'rinci' => "Masih ada {$anggota->pinjaman_aktif->count()} pinjaman aktif yang harus dikembalikan."]);
        }

        $request->validateWithBag('arsipAnggota', ['alasan' => ['required', 'string', 'max:300']]);

        return redirect()->route('staf.anggota.show', $anggota->nomor)->with('berhasil', "{$anggota->nama} diarsipkan. Riwayat pinjamannya tetap tersimpan.");
    })->middleware('sesi.demo:Admin')->name('anggota.arsip');

    Route::get('laporan', fn () => redirect()->route('staf.laporan.sirkulasi'))->name('laporan');

    Route::get('laporan/sirkulasi', function (Request $request) use ($rentang) {
        [$dari, $sampai, $galat] = $rentang($request);
        $rekap = DataContoh::rekapSirkulasi($dari, $sampai);
        $mingguan = $rekap->count() > 62;

        $grafik = $mingguan
            ? $rekap->groupBy(fn (Fluent $baris) => $baris->tanggal->startOfWeek()->toDateString())
                ->map(fn (Collection $minggu) => new Fluent([
                    'tanggal' => $minggu->first()->tanggal,
                    'dipinjam' => $minggu->sum('dipinjam'),
                    'kembali' => $minggu->sum('kembali'),
                ]))
                ->values()
            : $rekap;

        return view('staf.laporan.sirkulasi', compact('dari', 'sampai', 'rekap', 'grafik', 'mingguan') + ['galatRentang' => $galat]);
    })->name('laporan.sirkulasi');

    Route::get('laporan/terlambat', fn () => view('staf.laporan.terlambat', [
        'terlambat' => DataContoh::pinjamanTerlambat(),
    ]))->name('laporan.terlambat');

    Route::get('laporan/terpopuler', function (Request $request) use ($rentang) {
        [$dari, $sampai, $galat] = $rentang($request);

        return view('staf.laporan.terpopuler', [
            'dari' => $dari,
            'sampai' => $sampai,
            'galatRentang' => $galat,
            'terpopuler' => DataContoh::terpopuler($dari, $sampai),
        ]);
    })->name('laporan.terpopuler');

    Route::get('laporan/{jenis}.csv', function (Request $request, string $jenis) use ($rentang, $csv) {
        if ($jenis === 'terlambat') {
            return $csv(
                'pinjaman-terlambat-'.DataContoh::hariIni()->format('Y-m-d-Hi').'.csv',
                ['Nomor anggota', 'Nama anggota', 'Judul', 'Kode eksemplar', 'Jatuh tempo', 'Hari terlambat'],
                DataContoh::pinjamanTerlambat()->map(fn (Fluent $p) => [$p->nomor_anggota, $p->nama_anggota, $p->judul, $p->kode, $p->jatuh_tempo->toDateString(), $p->terlambat]),
            );
        }

        [$dari, $sampai] = $rentang($request);
        $periode = $dari->toDateString().'-sampai-'.$sampai->toDateString();

        if ($jenis === 'sirkulasi') {
            return $csv(
                "rekap-sirkulasi-{$periode}.csv",
                ['Tanggal', 'Eksemplar dipinjam', 'Eksemplar kembali', 'Pengembalian terlambat'],
                DataContoh::rekapSirkulasi($dari, $sampai)->map(fn (Fluent $b) => [$b->tanggal->toDateString(), $b->dipinjam, $b->kembali, $b->terlambat]),
            );
        }

        return $csv(
            "judul-terpopuler-{$periode}.csv",
            ['Peringkat', 'Judul', 'Penulis', 'Jumlah peminjaman'],
            DataContoh::terpopuler($dari, $sampai)->map(fn (Fluent $b) => [$b->peringkat, $b->judul, $b->penulis, $b->jumlah]),
        );
    })->whereIn('jenis', ['sirkulasi', 'terlambat', 'terpopuler'])->name('laporan.ekspor');

    Route::middleware('sesi.demo:Admin')->group(function () use ($halaman) {
        Route::get('pengaturan', fn () => redirect()->route('staf.pengaturan.kebijakan'))->name('pengaturan');

        Route::get('pengaturan/kebijakan', fn () => view('staf.pengaturan.kebijakan', [
            'kebijakan' => DataContoh::kebijakan(),
            'pinjamanAktif' => DataContoh::pinjamanAktif()->count(),
        ]))->name('pengaturan.kebijakan');

        Route::post('pengaturan/kebijakan', function (Request $request) {
            $data = $request->validate([
                'batas_pinjaman' => ['required', 'integer', 'between:1,20'],
                'lama_pinjam' => ['required', 'integer', 'between:1,90'],
            ]);

            return redirect()->route('staf.pengaturan.kebijakan')->with('berhasil', [
                'judul' => 'Kebijakan peminjaman disimpan.',
                'rinci' => "Pinjaman baru memakai batas {$data['batas_pinjaman']} eksemplar dan durasi {$data['lama_pinjam']} hari. Pinjaman berjalan tetap memakai jatuh tempo lamanya.",
            ]);
        })->name('pengaturan.kebijakan.simpan');

        Route::get('pengaturan/staf', fn (Request $request) => view('staf.pengaturan.staf', [
            'daftarAkun' => $halaman(DataContoh::akunStaf()->values(), $request, 10),
            'adminAktif' => DataContoh::akunStaf()->where('peran', 'Admin')->where('aktif', true)->count(),
        ]))->name('pengaturan.staf');

        Route::post('pengaturan/staf', function (Request $request) {
            $data = $request->validateWithBag('tambahStaf', [
                'nama' => ['required', 'string', 'max:120'],
                'nama_pengguna' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9._]+$/', function (string $atribut, mixed $nilai, Closure $gagal) {
                    if (DataContoh::akun((string) $nilai)) {
                        $gagal('Nama pengguna ini sudah dipakai.');
                    }
                }],
                'peran' => ['required', Rule::in(['Petugas', 'Admin'])],
                'kata_sandi' => ['required', 'string', 'min:8'],
            ]);

            return redirect()->route('staf.pengaturan.staf')->with('berhasil', [
                'judul' => "Akun {$data['nama_pengguna']} dibuat.",
                'rinci' => 'Sampaikan kata sandi sementara secara langsung, lalu minta pemilik akun menggantinya.',
            ]);
        })->name('pengaturan.staf.simpan');

        Route::post('pengaturan/staf/{akun}/sandi', function (Request $request, string $akun) {
            $target = DataContoh::akun($akun) ?? abort(404);
            $request->validateWithBag('resetSandi', [
                'nama_pengguna' => ['required'],
                'kata_sandi' => ['required', 'string', 'min:8'],
            ]);

            return redirect()->route('staf.pengaturan.staf')->with('berhasil', [
                'judul' => "Kata sandi {$target->nama} diganti.",
                'rinci' => 'Sesi lama akun ini ikut diakhiri. Sampaikan kata sandi sementara secara langsung.',
            ]);
        })->name('pengaturan.staf.sandi');

        Route::post('pengaturan/staf/{akun}/status', function (string $akun) {
            $target = DataContoh::akun($akun) ?? abort(404);
            $adminAktif = DataContoh::akunStaf()->where('peran', 'Admin')->where('aktif', true)->count();

            if ($target->aktif && $target->peran === 'Admin' && $adminAktif <= 1) {
                return back()->with('gagal', ['judul' => 'Akun tidak dinonaktifkan.', 'rinci' => 'Ini admin aktif terakhir. Buat atau aktifkan admin lain dulu.']);
            }

            return redirect()->route('staf.pengaturan.staf')->with('berhasil', $target->aktif
                ? "Akun {$target->nama} dinonaktifkan. Sesinya berakhir dan riwayat transaksinya tetap tersimpan."
                : "Akun {$target->nama} diaktifkan kembali.");
        })->name('pengaturan.staf.status');

        Route::get('pengaturan/audit', function (Request $request) use ($halaman) {
            $jenis = in_array($request->query('jenis'), ['kebijakan', 'akun', 'blokir', 'kondisi', 'arsip', 'ekspor'], true) ? $request->query('jenis') : '';

            return view('staf.pengaturan.audit', [
                'jenis' => $jenis,
                'catatan' => $halaman(DataContoh::audit()->when($jenis !== '', fn (Collection $daftar) => $daftar->where('jenis', $jenis))->values(), $request, 10),
            ]);
        })->name('pengaturan.audit');
    });
});
