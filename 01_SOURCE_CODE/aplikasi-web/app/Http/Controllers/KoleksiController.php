<?php

namespace App\Http\Controllers;

use App\Http\Requests\JudulRequest;
use App\Models\Judul;
use App\Services\MutasiPerpustakaan;
use App\Support\DataPerpustakaan;
use Illuminate\Http\Request;

class KoleksiController extends PerpustakaanController
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $kategori = DataPerpustakaan::kategori()->pluck('nama')->contains($request->query('kategori')) ? $request->query('kategori') : '';
        $status = in_array($request->query('status'), ['tersedia', 'habis', 'bermasalah', 'kosong', 'diarsipkan'], true) ? $request->query('status') : '';
        $hasil = DataPerpustakaan::cariJudulQuery(DataPerpustakaan::queryJudul(), $q);
        if ($kategori !== '') {
            $hasil->whereHas('kategori', fn ($query) => $query->where('nama', $kategori));
        }
        match ($status) {
            'tersedia' => $hasil->whereNull('diarsipkan_pada_utc')->whereHas('eksemplar', fn ($query) => $query->where('status', 'tersedia')),
            'habis' => $hasil->whereNull('diarsipkan_pada_utc')->whereHas('eksemplar', fn ($query) => $query->where('status', '!=', 'diarsipkan'))->whereDoesntHave('eksemplar', fn ($query) => $query->where('status', 'tersedia')),
            'bermasalah' => $hasil->whereHas('eksemplar', fn ($query) => $query->whereIn('status', ['rusak', 'hilang'])),
            'kosong' => $hasil->whereNull('diarsipkan_pada_utc')->whereDoesntHave('eksemplar', fn ($query) => $query->where('status', '!=', 'diarsipkan')),
            'diarsipkan' => $hasil->whereNotNull('diarsipkan_pada_utc'),
            default => $hasil->whereNull('diarsipkan_pada_utc'),
        };
        $pagina = $hasil->orderBy('judul')->orderBy('id')->paginate(10, ['*'], 'halaman')->withQueryString()->through(fn ($title) => DataPerpustakaan::judulDto($title));

        return view('staf.koleksi.index', [
            'hasil' => $pagina, 'q' => $q, 'kategori' => $kategori, 'status' => $status,
            'daftarKategori' => DataPerpustakaan::kategori()->sortBy('nama')->values(), 'kategoriAktif' => DataPerpustakaan::kategoriAktif(),
        ]);
    }

    public function simpan(JudulRequest $request)
    {
        $data = $request->validated();
        $sama = DataPerpustakaan::judulDenganIsbn($data['isbn'] ?? null);
        if ($sama && ! $request->boolean('konfirmasi_isbn')) {
            return back()->withInput()->withErrors([
                'isbn' => "ISBN ini sudah dipakai oleh “{$sama->judul}”. Periksa dulu apakah datanya sama.",
            ], 'tambahJudul')->with('isbnGanda', [
                'slug' => $sama->slug,
                'judul' => $sama->judul,
            ]);
        }
        app(MutasiPerpustakaan::class)->judul($request->user(), [
            ...$data,
            'konfirmasi_isbn' => $request->boolean('konfirmasi_isbn'),
        ]);

        return redirect()->route('staf.koleksi.index')->with('berhasil', [
            'judul' => "{$data['judul']} ditambahkan ke koleksi.",
            'rinci' => 'Judul baru muncul di katalog publik setelah punya minimal satu eksemplar.',
        ]);
    }

    public function show(string $slug)
    {
        $judul = DataPerpustakaan::cariJudul($slug) ?? abort(404);

        return view('staf.koleksi.show', [
            'judul' => $judul,
            'riwayat' => DataPerpustakaan::queryPinjaman()->whereHas('eksemplar.judul', fn ($query) => $query->where('slug', $slug))->orderByDesc('dipinjam_pada_utc')->get()->map(fn ($loan) => DataPerpustakaan::pinjamanDto($loan)),
            'kategoriAktif' => DataPerpustakaan::kategoriAktif(),
        ]);
    }

    public function ubah(JudulRequest $request, string $slug)
    {
        $judul = DataPerpustakaan::cariJudul($slug) ?? abort(404);
        $data = $request->validated();
        $sama = DataPerpustakaan::judulDenganIsbn($data['isbn'] ?? null, $slug);
        if ($sama && ! $request->boolean('konfirmasi_isbn')) {
            return back()->withInput()->withErrors([
                'isbn' => "ISBN ini sudah dipakai oleh “{$sama->judul}”. Periksa dulu apakah datanya sama.",
            ], 'ubahJudul')->with('isbnGanda', [
                'slug' => $sama->slug,
                'judul' => $sama->judul,
            ]);
        }
        app(MutasiPerpustakaan::class)->judul($request->user(), [
            ...$data,
            'konfirmasi_isbn' => $request->boolean('konfirmasi_isbn'),
        ], $slug);

        return redirect()->route('staf.koleksi.show', $judul->slug)->with('berhasil', 'Perubahan data judul disimpan.');
    }

    public function arsip(Request $request, string $slug)
    {
        $judul = DataPerpustakaan::cariJudul($slug) ?? abort(404);
        if ($judul->diarsipkan) {
            return back()->with('gagal', "{$judul->judul} sudah diarsipkan.");
        }
        if ($judul->jumlah_eksemplar > 0) {
            return back()->with('gagal', [
                'judul' => 'Judul belum bisa diarsipkan.',
                'rinci' => "Arsipkan dulu {$judul->jumlah_eksemplar} eksemplar yang masih beredar.",
            ]);
        }
        $request->validateWithBag('arsipJudul', [
            'alasan' => ['required', 'string', 'max:300'],
        ]);
        app(MutasiPerpustakaan::class)->arsip($request->user(), Judul::findOrFail($judul->id), $request->input('alasan'));

        return redirect()->route('staf.koleksi.show', $judul->slug)->with('berhasil', "{$judul->judul} diarsipkan dan tidak tampil lagi di katalog publik.");
    }
}
