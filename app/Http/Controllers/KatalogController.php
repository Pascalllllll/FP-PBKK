<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Support\DataPerpustakaan;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class KatalogController extends PerpustakaanController
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $semuaKategori = Kategori::whereHas('judul', fn ($query) => $query->whereNull('diarsipkan_pada_utc')
            ->whereHas('eksemplar', fn ($copy) => $copy->where('status', '!=', 'diarsipkan')))->orderBy('nama')->pluck('nama');
        $kategori = collect(Arr::wrap($request->query('kategori', [])))->intersect($semuaKategori)->values();
        $tersedia = $request->boolean('tersedia');
        $urut = $request->query('urut') === 'terbaru' ? 'terbaru' : 'judul';
        $cocok = DataPerpustakaan::cariJudulQuery(DataPerpustakaan::katalogQuery(), $q);
        if ($tersedia) {
            $cocok->whereHas('eksemplar', fn ($query) => $query->where('status', 'tersedia'));
        }
        $counts = (clone $cocok)->selectRaw('kategori_id, count(*) as jumlah')->groupBy('kategori_id')->pluck('jumlah', 'kategori_id');
        $categoryIds = Kategori::pluck('id', 'nama');
        $hasil = clone $cocok;
        if ($kategori->isNotEmpty()) {
            $hasil->whereHas('kategori', fn ($query) => $query->whereIn('nama', $kategori));
        }
        $hasil->orderBy($urut === 'terbaru' ? 'tahun' : 'judul', $urut === 'terbaru' ? 'desc' : 'asc')->orderBy('id');
        $pagina = $hasil->paginate(20, ['*'], 'halaman')->withQueryString()->through(fn ($title) => DataPerpustakaan::judulPublikDto($title));

        return view('katalog.index', [
            'hasil' => $pagina, 'q' => $q, 'kategoriDipilih' => $kategori->all(), 'hanyaTersedia' => $tersedia, 'urut' => $urut,
            'jumlahKategori' => $semuaKategori->mapWithKeys(fn ($name) => [$name => (int) ($counts[$categoryIds[$name]] ?? 0)]),
            'totalJudul' => DataPerpustakaan::katalogQuery()->count(),
        ]);
    }

    public function show(string $slug)
    {
        $title = DataPerpustakaan::katalogQuery()->where('slug', $slug)->firstOrFail();
        $related = DataPerpustakaan::katalogQuery()->where('penulis', $title->penulis)->whereKeyNot($title->id)->orderBy('id')->limit(4)->get();

        return view('katalog.show', [
            'judul' => DataPerpustakaan::judulPublikDto($title),
            'lainnya' => $related->map(fn ($item) => DataPerpustakaan::judulPublikDto($item)),
        ]);
    }
}
