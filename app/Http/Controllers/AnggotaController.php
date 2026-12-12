<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnggotaRequest;
use App\Models\Anggota;
use App\Services\MutasiPerpustakaan;
use App\Support\DataPerpustakaan;
use Illuminate\Http\Request;
use Illuminate\Support\Fluent;
use Illuminate\Support\Str;

class AnggotaController extends PerpustakaanController
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = in_array($request->query('status'), [
            'aktif',
            'terlambat',
            'diblokir',
            'kedaluwarsa',
            'diarsipkan',
        ], true) ? $request->query('status') : '';
        $kata = Str::lower(Str::ascii($q));
        $hasil = DataPerpustakaan::anggota()->filter(fn (Fluent $anggota) => $kata === '' || str_contains(Str::lower($anggota->nomor), $kata) || str_contains(Str::lower(Str::ascii($anggota->nama)), $kata))->filter(fn (Fluent $anggota) => match ($status) {
            '' => $anggota->status !== 'diarsipkan',
            'terlambat' => $anggota->terlambat_sekarang->isNotEmpty(),
            default => $anggota->status === $status,
        })->values();

        return view('staf.anggota.index', [
            'hasil' => $this->halaman($hasil, $request, 10),
            'q' => $q,
            'status' => $status,
            'kebijakan' => DataPerpustakaan::kebijakan(),
        ]);
    }

    public function simpan(AnggotaRequest $request)
    {
        $data = $request->validated();
        app(MutasiPerpustakaan::class)->anggota($request->user(), $data);

        return redirect()->route('staf.anggota.index')->with('berhasil', [
            'judul' => "{$data['nama']} terdaftar dengan nomor ".trim($data['nomor']).'.',
            'rinci' => 'Berlaku sampai '.DataPerpustakaan::tanggal($data['berlaku_sampai'])->translatedFormat('j F Y').'.',
        ]);
    }

    public function show(string $nomor)
    {
        return view('staf.anggota.show', [
            'anggota' => DataPerpustakaan::cariAnggota($nomor) ?? abort(404),
            'kebijakan' => DataPerpustakaan::kebijakan(),
        ]);
    }

    public function ubah(AnggotaRequest $request, string $nomor)
    {
        $anggota = DataPerpustakaan::cariAnggota($nomor) ?? abort(404);
        $data = $request->validated();
        $berlaku = DataPerpustakaan::tanggal($data['berlaku_sampai']);
        $pulih = $anggota->status === 'kedaluwarsa' && $berlaku->gte(DataPerpustakaan::hariIni()->startOfDay());
        app(MutasiPerpustakaan::class)->anggota($request->user(), $data, $nomor);

        return redirect()->route('staf.anggota.show', $anggota->nomor)->with('berhasil', [
            'judul' => 'Data anggota disimpan.',
            'rinci' => $pulih ? 'Masa berlaku diperpanjang, status kembali Aktif.' : '',
        ]);
    }

    public function blokir(Request $request, string $nomor)
    {
        $anggota = DataPerpustakaan::cariAnggota($nomor) ?? abort(404);
        abort_if($anggota->status === 'diarsipkan', 404);
        $buka = $anggota->status === 'diblokir';
        $request->validateWithBag($buka ? 'bukaBlokir' : 'blokir', [
            'alasan' => ['required', 'string', 'max:300'],
        ]);
        app(MutasiPerpustakaan::class)->blokir($request->user(), $nomor, $request->input('alasan'));

        return redirect()->route('staf.anggota.show', $anggota->nomor)->with('berhasil', $buka ? "Blokir {$anggota->nama} dibuka. Status dihitung ulang dari masa berlaku dan pinjaman terlambat." : "{$anggota->nama} diblokir. Pengembalian buku tetap bisa dicatat.");
    }

    public function arsip(Request $request, string $nomor)
    {
        $anggota = DataPerpustakaan::cariAnggota($nomor) ?? abort(404);
        if ($anggota->status === 'diarsipkan') {
            return back()->with('gagal', "{$anggota->nama} sudah diarsipkan.");
        }
        if ($anggota->pinjaman_aktif->isNotEmpty()) {
            return back()->with('gagal', [
                'judul' => "{$anggota->nama} belum bisa diarsipkan.",
                'rinci' => "Masih ada {$anggota->pinjaman_aktif->count()} pinjaman aktif yang harus dikembalikan.",
            ]);
        }
        $request->validateWithBag('arsipAnggota', [
            'alasan' => ['required', 'string', 'max:300'],
        ]);
        app(MutasiPerpustakaan::class)->arsip($request->user(), Anggota::findOrFail($anggota->id), $request->input('alasan'));

        return redirect()->route('staf.anggota.show', $anggota->nomor)->with('berhasil', "{$anggota->nama} diarsipkan. Riwayat pinjamannya tetap tersimpan.");
    }
}
