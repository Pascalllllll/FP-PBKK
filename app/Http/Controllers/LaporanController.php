<?php

namespace App\Http\Controllers;

use App\Support\DataPerpustakaan;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;
use Illuminate\Validation\ValidationException;

class LaporanController extends PerpustakaanController
{
    public function index()
    {
        return redirect()->route('staf.laporan.sirkulasi');
    }

    public function sirkulasi(Request $request)
    {
        [$dari, $sampai, $galat] = $this->rentang($request);
        $rekap = DataPerpustakaan::rekapSirkulasi($dari, $sampai);
        $mingguan = $rekap->count() > 62;
        $grafik = $mingguan ? $rekap->groupBy(fn (Fluent $baris) => $baris->tanggal->startOfWeek()->toDateString())->map(fn (Collection $minggu) => new Fluent([
            'tanggal' => $minggu->first()->tanggal,
            'dipinjam' => $minggu->sum('dipinjam'),
            'kembali' => $minggu->sum('kembali'),
        ]))->values() : $rekap;

        return view('staf.laporan.sirkulasi', compact('dari', 'sampai', 'rekap', 'grafik', 'mingguan') + [
            'galatRentang' => $galat,
        ]);
    }

    public function terlambat()
    {
        return view('staf.laporan.terlambat', [
            'terlambat' => DataPerpustakaan::pinjamanTerlambat(),
        ]);
    }

    public function terpopuler(Request $request)
    {
        [$dari, $sampai, $galat] = $this->rentang($request);

        return view('staf.laporan.terpopuler', [
            'dari' => $dari,
            'sampai' => $sampai,
            'galatRentang' => $galat,
            'terpopuler' => DataPerpustakaan::terpopuler($dari, $sampai),
        ]);
    }

    public function ekspor(Request $request, string $jenis)
    {
        if ($jenis === 'terlambat') {
            return $this->csv('pinjaman-terlambat-'.DataPerpustakaan::hariIni()->format('Y-m-d-Hi').'.csv', [
                'Nomor anggota',
                'Nama anggota',
                'Judul',
                'Kode eksemplar',
                'Jatuh tempo',
                'Hari terlambat',
            ], DataPerpustakaan::pinjamanTerlambat()->map(fn (Fluent $p) => [
                $p->nomor_anggota,
                $p->nama_anggota,
                $p->judul,
                $p->kode,
                $p->jatuh_tempo->toDateString(),
                $p->terlambat,
            ]));
        }
        [$dari, $sampai, $galat] = $this->rentang($request);
        if ($galat->isNotEmpty()) {
            throw ValidationException::withMessages($galat->messages());
        }
        $periode = $dari->toDateString().'-sampai-'.$sampai->toDateString();
        if ($jenis === 'sirkulasi') {
            return $this->csv("rekap-sirkulasi-{$periode}.csv", ['Tanggal', 'Eksemplar dipinjam', 'Eksemplar kembali', 'Pengembalian terlambat'], DataPerpustakaan::rekapSirkulasi($dari, $sampai)->map(fn (Fluent $b) => [$b->tanggal->toDateString(), $b->dipinjam, $b->kembali, $b->terlambat]));
        }

        return $this->csv("judul-terpopuler-{$periode}.csv", ['Peringkat', 'Judul', 'Penulis', 'Jumlah peminjaman'], DataPerpustakaan::terpopuler($dari, $sampai)->map(fn (Fluent $b) => [$b->peringkat, $b->judul, $b->penulis, $b->jumlah]));
    }
}
