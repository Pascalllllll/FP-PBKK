<?php

namespace App\Http\Controllers;

use App\Http\Requests\JudulRequest;
use App\Models\Judul;
use App\Services\MutasiPerpustakaan;
use App\Support\DataPerpustakaan;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;

class KoleksiController extends PerpustakaanController
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $kategori = DataPerpustakaan::kategori()->pluck('nama')->contains($request->query('kategori')) ? $request->query('kategori') : '';
        $status = in_array($request->query('status'), [
            'tersedia',
            'habis',
            'bermasalah',
            'kosong',
            'diarsipkan',
        ], true) ? $request->query('status') : '';
        $hasil = DataPerpustakaan::semuaJudul()->filter(fn (Fluent $judul) => DataPerpustakaan::cocok($judul, $q))->when($kategori !== '', fn (Collection $daftar) => $daftar->where('kategori', $kategori))->filter(fn (Fluent $judul) => match ($status) {
            'tersedia' => ! $judul->diarsipkan && $judul->tersedia > 0,
            'habis' => ! $judul->diarsipkan && $judul->jumlah_eksemplar > 0 && $judul->tersedia === 0,
            'bermasalah' => $judul->tidak_layak > 0,
            'kosong' => ! $judul->diarsipkan && $judul->jumlah_eksemplar === 0,
            'diarsipkan' => $judul->diarsipkan,
            default => ! $judul->diarsipkan,
        })->sortBy([['judul', 'asc'], ['id', 'asc']])->values();

        return view('staf.koleksi.index', [
            'hasil' => $this->halaman($hasil, $request, 10),
            'q' => $q,
            'kategori' => $kategori,
            'status' => $status,
            'daftarKategori' => DataPerpustakaan::kategori()->sortBy('nama')->values(),
            'kategoriAktif' => DataPerpustakaan::kategoriAktif(),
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
            'riwayat' => DataPerpustakaan::pinjaman()->where('slug', $slug)->values(),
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
