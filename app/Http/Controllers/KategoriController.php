<?php

namespace App\Http\Controllers;

use App\Http\Requests\KategoriRequest;
use App\Models\Kategori;
use App\Services\MutasiPerpustakaan;
use App\Support\DataPerpustakaan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class KategoriController extends PerpustakaanController
{
    public function index(Request $request)
    {
        return view('staf.koleksi.kategori', [
            'daftarKategori' => $this->halaman(DataPerpustakaan::kategori()->sortBy([['diarsipkan_pada', 'asc'], ['nama', 'asc']])->values(), $request, 10),
        ]);
    }

    public function simpan(KategoriRequest $request)
    {
        $data = $request->validated();
        app(MutasiPerpustakaan::class)->kategori($request->user(), $data);

        return redirect()->route('staf.kategori.index')->with('berhasil', 'Kategori '.Str::squish($data['nama']).' ditambahkan.');
    }

    public function ubah(KategoriRequest $request, string $slug)
    {
        $kategori = DataPerpustakaan::cariKategori($slug) ?? abort(404);
        $data = $request->validated();
        app(MutasiPerpustakaan::class)->kategori($request->user(), $data, $slug);

        return redirect()->route('staf.kategori.index')->with('berhasil', "Kategori {$kategori->nama} diganti menjadi ".Str::squish($data['nama']).'.');
    }

    public function arsip(Request $request, string $slug)
    {
        $kategori = DataPerpustakaan::cariKategori($slug) ?? abort(404);
        if ($kategori->diarsipkan_pada) {
            return back()->with('gagal', "Kategori {$kategori->nama} sudah diarsipkan.");
        }
        if ($kategori->judul_aktif > 0) {
            return back()->with('gagal', [
                'judul' => "Kategori {$kategori->nama} belum bisa diarsipkan.",
                'rinci' => "Pindahkan {$kategori->judul_aktif} judul aktif ke kategori lain dulu.",
            ]);
        }
        $request->validateWithBag('arsipKategori', [
            'slug' => ['required'],
            'alasan' => ['required', 'string', 'max:300'],
        ]);
        app(MutasiPerpustakaan::class)->arsip($request->user(), Kategori::findOrFail($slug), $request->input('alasan'));

        return redirect()->route('staf.kategori.index')->with('berhasil', "Kategori {$kategori->nama} diarsipkan. Judul lama di kategori ini tetap tercatat.");
    }
}
