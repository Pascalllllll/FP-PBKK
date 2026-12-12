<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\MutasiPerpustakaan;
use App\Support\DataPerpustakaan;
use App\Support\Waktu;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PengaturanController extends PerpustakaanController
{
    public function index()
    {
        return redirect()->route('staf.pengaturan.kebijakan');
    }

    public function kebijakan()
    {
        return view('staf.pengaturan.kebijakan', [
            'kebijakan' => DataPerpustakaan::kebijakan(),
            'pinjamanAktif' => DataPerpustakaan::pinjamanAktif()->count(),
        ]);
    }

    public function simpanKebijakan(Request $request)
    {
        $data = $request->validate([
            'batas_pinjaman' => ['required', 'integer', 'between:1,20'],
            'lama_pinjam' => ['required', 'integer', 'between:1,90'],
        ]);
        app(MutasiPerpustakaan::class)->kebijakan($request->user(), $data);

        return redirect()->route('staf.pengaturan.kebijakan')->with('berhasil', [
            'judul' => 'Kebijakan peminjaman disimpan.',
            'rinci' => "Pinjaman baru memakai batas {$data['batas_pinjaman']} eksemplar dan durasi {$data['lama_pinjam']} hari. Pinjaman berjalan tetap memakai jatuh tempo lamanya.",
        ]);
    }

    public function staf(Request $request)
    {
        return view('staf.pengaturan.staf', [
            'daftarAkun' => $this->halaman(DataPerpustakaan::akunStaf()->values(), $request, 10),
            'adminAktif' => DataPerpustakaan::akunStaf()->where('peran', 'Admin')->where('aktif', true)->count(),
        ]);
    }

    public function simpanStaf(Request $request)
    {
        $data = $request->validateWithBag('tambahStaf', [
            'nama' => ['required', 'string', 'max:120'],
            'nama_pengguna' => [
                'required',
                'string',
                'max:40',
                'regex:/^[a-z0-9._]+$/',
                function (string $atribut, mixed $nilai, Closure $gagal) {
                    if (DataPerpustakaan::akun((string) $nilai)) {
                        $gagal('Nama pengguna ini sudah dipakai.');
                    }
                },
            ],
            'peran' => ['required', Rule::in(['Petugas', 'Admin'])],
            'kata_sandi' => ['required', 'string', 'min:8'],
        ]);
        app(MutasiPerpustakaan::class)->staf($request->user(), $data);

        return redirect()->route('staf.pengaturan.staf')->with('berhasil', [
            'judul' => "Akun {$data['nama_pengguna']} dibuat.",
            'rinci' => 'Sampaikan kata sandi sementara secara langsung, lalu minta pemilik akun menggantinya.',
        ]);
    }

    public function sandi(Request $request, string $akun)
    {
        $target = DataPerpustakaan::akun($akun) ?? abort(404);
        $request->validateWithBag('resetSandi', [
            'nama_pengguna' => ['required'],
            'kata_sandi' => ['required', 'string', 'min:8'],
        ]);
        app(MutasiPerpustakaan::class)->sandi($request->user(), $akun, $request->input('kata_sandi'));

        return redirect()->route('staf.pengaturan.staf')->with('berhasil', [
            'judul' => "Kata sandi {$target->nama} diganti.",
            'rinci' => 'Sesi lama akun ini ikut diakhiri. Sampaikan kata sandi sementara secara langsung.',
        ]);
    }

    public function status(string $akun)
    {
        $target = DataPerpustakaan::akun($akun) ?? abort(404);
        $adminAktif = DataPerpustakaan::akunStaf()->where('peran', 'Admin')->where('aktif', true)->count();
        if ($target->aktif && $target->peran === 'Admin' && $adminAktif <= 1) {
            return back()->with('gagal', [
                'judul' => 'Akun tidak dinonaktifkan.',
                'rinci' => 'Ini admin aktif terakhir. Buat atau aktifkan admin lain dulu.',
            ]);
        }
        app(MutasiPerpustakaan::class)->statusStaf(request()->user(), $akun);

        return redirect()->route('staf.pengaturan.staf')->with('berhasil', $target->aktif ? "Akun {$target->nama} dinonaktifkan. Sesinya berakhir dan riwayat transaksinya tetap tersimpan." : "Akun {$target->nama} diaktifkan kembali.");
    }

    public function audit(Request $request)
    {
        $filters = $request->validate([
            'jenis' => ['nullable', Rule::in(['kebijakan', 'akun', 'blokir', 'kondisi', 'arsip', 'ekspor', 'koleksi', 'anggota'])],
            'aktor' => ['nullable', 'integer'], 'objek' => ['nullable', 'string', 'max:100'],
            'dari' => ['nullable', 'date_format:Y-m-d'], 'sampai' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $query = DataPerpustakaan::auditQuery();
        if (! empty($filters['jenis'])) {
            $query->where('jenis_aksi', $filters['jenis']);
        }
        if (! empty($filters['aktor'])) {
            $query->where('aktor_id', $filters['aktor']);
        }
        if (! empty($filters['objek'])) {
            $query->where(fn ($objects) => $objects->where('objek_tipe', $filters['objek'])->orWhere('objek_id', $filters['objek']));
        }
        if (! empty($filters['dari'])) {
            $query->where('terjadi_pada_utc', '>=', Waktu::lokal($filters['dari'])->startOfDay()->utc());
        }
        if (! empty($filters['sampai'])) {
            $query->where('terjadi_pada_utc', '<', Waktu::lokal($filters['sampai'])->startOfDay()->addDay()->utc());
        }

        return view('staf.pengaturan.audit', [
            'jenis' => $filters['jenis'] ?? '', 'filters' => $filters,
            'daftarAktor' => User::orderBy('name')->get(['id', 'name']),
            'catatan' => $query->paginate(10, ['*'], 'halaman')->withQueryString()->through(fn ($audit) => DataPerpustakaan::auditDto($audit)),
        ]);
    }
}
