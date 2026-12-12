<?php

namespace App\Http\Controllers;

use App\Support\DataPerpustakaan;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;

class KatalogController extends PerpustakaanController
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $semuaKategori = DataPerpustakaan::judulKatalog()->pluck('kategori')->unique()->sort()->values();
        $kategori = collect(Arr::wrap($request->query('kategori', [])))->intersect($semuaKategori)->values();
        $tersedia = $request->boolean('tersedia');
        $urut = $request->query('urut') === 'terbaru' ? 'terbaru' : 'judul';
        $cocok = DataPerpustakaan::judulKatalog()->filter(fn (Fluent $judul) => DataPerpustakaan::cocok($judul, $q))->when($tersedia, fn (Collection $daftar) => $daftar->where('tersedia', '>', 0));
        $hasil = $cocok->when($kategori->isNotEmpty(), fn (Collection $daftar) => $daftar->whereIn('kategori', $kategori->all()))->sortBy($urut === 'terbaru' ? [['tahun', 'desc'], ['id', 'asc']] : [['judul', 'asc'], ['id', 'asc']])->values();

        return view('katalog.index', [
            'hasil' => $this->halaman($hasil, $request, 20),
            'q' => $q,
            'kategoriDipilih' => $kategori->all(),
            'hanyaTersedia' => $tersedia,
            'urut' => $urut,
            'jumlahKategori' => $semuaKategori->mapWithKeys(fn (string $nama) => [
                $nama => $cocok->where('kategori', $nama)->count(),
            ]),
            'totalJudul' => DataPerpustakaan::judulKatalog()->count(),
        ]);
    }

    public function show(string $slug)
    {
        $judul = DataPerpustakaan::judulKatalog()->firstWhere('slug', $slug) ?? abort(404);

        return view('katalog.show', [
            'judul' => $judul,
            'lainnya' => DataPerpustakaan::judulKatalog()->where('penulis', $judul->penulis)->where('slug', '!=', $slug)->take(4)->values(),
        ]);
    }
}
