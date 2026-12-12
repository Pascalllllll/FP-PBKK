<?php

namespace App\Http\Controllers;

use App\Support\DataPerpustakaan;
use Illuminate\Support\Fluent;

class DashboardController extends PerpustakaanController
{
    public function index()
    {
        $hariIni = DataPerpustakaan::hariIni();

        return view('staf.dashboard', [
            'hariIni' => $hariIni,
            'statistik' => DataPerpustakaan::statistik(),
            'terlambat' => DataPerpustakaan::pinjamanTerlambat(),
            'jatuhTempoBesok' => DataPerpustakaan::pinjamanAktif()->filter(fn (Fluent $p) => $p->jatuh_tempo->isSameDay($hariIni->addDay()))->sortBy('nama_anggota')->values(),
            'aktivitas' => DataPerpustakaan::aktivitasHariIni(),
            'bermasalah' => DataPerpustakaan::semuaEksemplar()->whereIn('status', ['rusak', 'hilang'])->values(),
        ]);
    }
}
