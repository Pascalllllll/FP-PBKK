<?php

namespace App\Http\Controllers;

use App\Http\Requests\PeminjamanRequest;
use App\Http\Requests\PengembalianRequest;
use App\Services\SirkulasiService;
use App\Support\DataPerpustakaan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SirkulasiController extends PerpustakaanController
{
    public function peminjaman(Request $request)
    {
        $kueriAnggota = trim((string) $request->query('anggota', ''));
        $kueriEksemplar = trim((string) $request->query('eksemplar', ''));
        $calonAnggota = $kueriAnggota === '' ? collect() : DataPerpustakaan::cariAnggotaDengan($kueriAnggota);
        $anggota = $calonAnggota->count() === 1 ? $calonAnggota->first() : null;
        $hambatan = $anggota && DataPerpustakaan::hambatanPinjam($anggota) ? $this->hambatanTeks($anggota) : null;
        $calonEksemplar = $anggota && ! $hambatan && $kueriEksemplar !== '' ? DataPerpustakaan::cariEksemplarDengan($kueriEksemplar) : collect();
        $eksemplar = $calonEksemplar->count() === 1 ? $calonEksemplar->first() : null;

        return view('staf.peminjaman', ['kueriAnggota' => $kueriAnggota, 'kueriEksemplar' => $kueriEksemplar, 'calonAnggota' => $calonAnggota, 'anggota' => $anggota, 'hambatan' => $hambatan, 'calonEksemplar' => $calonEksemplar, 'eksemplar' => $eksemplar, 'statusEksemplar' => $eksemplar ? $this->statusEksemplarTeks($eksemplar) : '', 'alternatif' => $eksemplar && $eksemplar->status !== 'tersedia' ? DataPerpustakaan::cariJudul($eksemplar->slug)->eksemplar->where('status', 'tersedia')->values() : collect(), 'kebijakan' => DataPerpustakaan::kebijakan(), 'jatuhTempo' => DataPerpustakaan::hariIni()->addDays(DataPerpustakaan::kebijakan()->lama_pinjam), 'idPermintaan' => (string) Str::uuid()]);
    }

    public function simpanPeminjaman(PeminjamanRequest $request, SirkulasiService $service)
    {
        $result = $service->pinjam($request->user(), $request->validated());
        if ($request->expectsJson()) {
            return response()->json($result, $result['status']);
        }
        $query = ['anggota' => $request->validated('anggota')];
        if (! $result['berhasil']) {
            $query['eksemplar'] = $request->validated('eksemplar');
        }

        return redirect()->route('staf.peminjaman', $query)->with($result['berhasil'] ? 'berhasil' : 'gagal', $result['pesan']);
    }

    public function pengembalian(Request $request)
    {
        $kueri = trim((string) $request->query('eksemplar', ''));
        $calon = $kueri === '' ? collect() : DataPerpustakaan::cariEksemplarDengan($kueri);
        $eksemplar = $calon->count() === 1 ? $calon->first() : null;

        return view('staf.pengembalian', ['kueri' => $kueri, 'calon' => $calon, 'eksemplar' => $eksemplar, 'anggota' => $eksemplar?->pinjaman ? DataPerpustakaan::cariAnggota($eksemplar->pinjaman->nomor_anggota) : null, 'dikembalikanHariIni' => DataPerpustakaan::aktivitasHariIni()->where('jenis', 'dikembalikan')->pluck('pinjaman')->values(), 'idPermintaan' => (string) Str::uuid()]);
    }

    public function simpanPengembalian(PengembalianRequest $request, SirkulasiService $service)
    {
        $result = $service->kembali($request->user(), $request->validated());
        if ($request->expectsJson()) {
            return response()->json($result, $result['status']);
        }

        return redirect()->route('staf.pengembalian', $result['berhasil'] ? [] : ['eksemplar' => $request->validated('eksemplar')])->with($result['berhasil'] ? 'berhasil' : 'gagal', $result['pesan']);
    }
}
