<?php

namespace App\Http\Controllers;

use App\Models\Eksemplar;
use App\Support\DataPerpustakaan;

class DashboardController extends PerpustakaanController
{
    public function index()
    {
        $hariIni = DataPerpustakaan::hariIni();

        $admin = request()->user()->isAdmin();

        return view($admin ? 'staf.dashboard.admin' : 'staf.dashboard.petugas', [
            'hariIni' => $hariIni,
            'statistik' => DataPerpustakaan::statistik(),
            'terlambat' => DataPerpustakaan::queryPinjaman()->whereNull('dikembalikan_pada_utc')->where('jatuh_tempo', '<', $hariIni->toDateString())
                ->orderBy('jatuh_tempo')->orderBy('id')->limit(10)->get()->map(fn ($loan) => DataPerpustakaan::pinjamanDto($loan)),
            'jatuhTempoBesok' => DataPerpustakaan::queryPinjaman()->whereNull('dikembalikan_pada_utc')->where('jatuh_tempo', $hariIni->addDay()->toDateString())
                ->orderBy('id')->limit(10)->get()->map(fn ($loan) => DataPerpustakaan::pinjamanDto($loan)),
            'aktivitas' => DataPerpustakaan::aktivitasHariIni(20),
            'bermasalah' => Eksemplar::with(['judul', 'pinjamanAktif'])->whereIn('status', ['rusak', 'hilang'])->orderBy('id')->limit(10)->get()
                ->map(fn ($copy) => DataPerpustakaan::eksemplarDto($copy)),
            'auditTerbaru' => $admin ? DataPerpustakaan::auditQuery()->limit(5)->get()->map(fn ($audit) => DataPerpustakaan::auditDto($audit)) : collect(),
        ]);
    }
}
