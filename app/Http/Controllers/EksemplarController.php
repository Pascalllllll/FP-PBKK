<?php

namespace App\Http\Controllers;

use App\Http\Requests\EksemplarRequest;
use App\Models\Eksemplar;
use App\Services\MutasiPerpustakaan;
use App\Support\DataPerpustakaan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EksemplarController extends PerpustakaanController
{
    public function simpan(EksemplarRequest $request, string $slug)
    {
        $judul = DataPerpustakaan::cariJudul($slug) ?? abort(404);
        $data = $request->validated();
        app(MutasiPerpustakaan::class)->eksemplar($request->user(), $slug, $data);

        return redirect()->route('staf.koleksi.show', $judul->slug)->with('berhasil', 'Eksemplar '.trim($data['kode'])." ditambahkan ke {$judul->judul}.");
    }

    public function kondisi(Request $request, string $kode)
    {
        $eksemplar = DataPerpustakaan::cariEksemplar($kode) ?? abort(404);
        if (in_array($eksemplar->status, ['dipinjam', 'diarsipkan'], true)) {
            return back()->with('gagal', [
                'judul' => "Kondisi {$eksemplar->kode} tidak bisa diubah.",
                'rinci' => $eksemplar->status === 'dipinjam' ? 'Eksemplar sedang dipinjam. Catat kondisinya saat pengembalian.' : 'Eksemplar sudah diarsipkan.',
            ]);
        }
        $data = $request->validateWithBag('ubahKondisi', [
            'kode' => ['required'],
            'status_baru' => ['required', Rule::in($eksemplar->status === 'tersedia' ? ['rusak', 'hilang'] : ['tersedia'])],
            'alasan' => ['required', 'string', 'max:300'],
            'lokasi' => ['nullable', 'required_if:status_baru,tersedia', 'string', 'max:60'],
        ]);
        app(MutasiPerpustakaan::class)->kondisi($request->user(), $kode, $data);

        return redirect()->route('staf.koleksi.show', $eksemplar->slug)->with('berhasil', "Kondisi {$eksemplar->kode} diubah menjadi ".Str::ucfirst($data['status_baru']).'.');
    }

    public function arsip(Request $request, string $kode)
    {
        $eksemplar = DataPerpustakaan::cariEksemplar($kode) ?? abort(404);
        if ($eksemplar->status === 'diarsipkan') {
            return back()->with('gagal', "{$eksemplar->kode} sudah diarsipkan.");
        }
        if ($eksemplar->status === 'dipinjam') {
            return back()->with('gagal', [
                'judul' => "{$eksemplar->kode} belum bisa diarsipkan.",
                'rinci' => 'Eksemplar sedang dipinjam. Tunggu sampai dikembalikan.',
            ]);
        }
        $request->validateWithBag('arsipEksemplar', [
            'kode' => ['required'],
            'alasan' => ['required', 'string', 'max:300'],
        ]);
        app(MutasiPerpustakaan::class)->arsip($request->user(), Eksemplar::findOrFail($eksemplar->id), $request->input('alasan'));

        return redirect()->route('staf.koleksi.show', $eksemplar->slug)->with('berhasil', "{$eksemplar->kode} diarsipkan. Kodenya tidak bisa dipakai lagi.");
    }
}
