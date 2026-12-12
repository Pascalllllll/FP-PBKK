<?php

namespace App\Http\Controllers;

use App\Support\DataPerpustakaan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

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

        return view('staf.peminjaman', [
            'kueriAnggota' => $kueriAnggota,
            'kueriEksemplar' => $kueriEksemplar,
            'calonAnggota' => $calonAnggota,
            'anggota' => $anggota,
            'hambatan' => $hambatan,
            'calonEksemplar' => $calonEksemplar,
            'eksemplar' => $eksemplar,
            'statusEksemplar' => $eksemplar ? $this->statusEksemplarTeks($eksemplar) : '',
            'alternatif' => $eksemplar && $eksemplar->status !== 'tersedia' ? DataPerpustakaan::cariJudul($eksemplar->slug)->eksemplar->where('status', 'tersedia')->values() : collect(),
            'kebijakan' => DataPerpustakaan::kebijakan(),
            'jatuhTempo' => DataPerpustakaan::hariIni()->addDays(DataPerpustakaan::kebijakan()->lama_pinjam),
            'idPermintaan' => (string) Str::uuid(),
        ]);
    }

    public function simpanPeminjaman(Request $request)
    {
        $data = $request->validate([
            'anggota' => ['required', 'string', 'max:30'],
            'eksemplar' => ['required', 'string', 'max:30'],
            'id_permintaan' => ['required', 'uuid'],
        ]);
        if ($this->sudahDiproses($request)) {
            return redirect()->route('staf.peminjaman', [
                'anggota' => $data['anggota'],
            ])->with('berhasil', [
                'judul' => 'Peminjaman ini sudah tersimpan sebelumnya.',
                'rinci' => 'Formulir yang sama terkirim dua kali. Tidak ada transaksi ganda yang dicatat.',
            ]);
        }
        $anggota = DataPerpustakaan::cariAnggota($data['anggota']);
        $eksemplar = DataPerpustakaan::cariEksemplar($data['eksemplar']);
        $terbaru = 'Data di bawah sudah memakai status terbaru.';
        if (! $anggota) {
            return redirect()->route('staf.peminjaman')->with('gagal', [
                'judul' => "Nomor anggota {$data['anggota']} tidak ditemukan.",
                'rinci' => 'Periksa nomornya lalu cari ulang.',
            ]);
        }
        if (DataPerpustakaan::hambatanPinjam($anggota)) {
            return redirect()->route('staf.peminjaman', [
                'anggota' => $anggota->nomor,
            ])->with('gagal', [
                'judul' => $this->hambatanTeks($anggota),
                'rinci' => $terbaru,
            ]);
        }
        if (! $eksemplar) {
            return redirect()->route('staf.peminjaman', [
                'anggota' => $anggota->nomor,
            ])->with('gagal', [
                'judul' => "Kode {$data['eksemplar']} tidak ditemukan.",
                'rinci' => 'Periksa kodenya lalu pindai ulang.',
            ]);
        }
        if ($eksemplar->status !== 'tersedia') {
            return redirect()->route('staf.peminjaman', [
                'anggota' => $anggota->nomor,
                'eksemplar' => $eksemplar->kode,
            ])->with('gagal', [
                'judul' => $this->statusEksemplarTeks($eksemplar),
                'rinci' => $terbaru,
            ]);
        }
        $this->tandaiDiproses($request);
        $jatuhTempo = DataPerpustakaan::hariIni()->addDays(DataPerpustakaan::kebijakan()->lama_pinjam);

        return redirect()->route('staf.peminjaman', [
            'anggota' => $anggota->nomor,
        ])->with('berhasil', [
            'judul' => "{$eksemplar->judul} ({$eksemplar->kode}) dipinjam {$anggota->nama}.",
            'rinci' => 'Jatuh tempo '.$jatuhTempo->translatedFormat('l, j F Y').'. Pindai buku berikutnya untuk anggota yang sama.',
        ]);
    }

    public function pengembalian(Request $request)
    {
        $kueri = trim((string) $request->query('eksemplar', ''));
        $calon = $kueri === '' ? collect() : DataPerpustakaan::cariEksemplarDengan($kueri);
        $eksemplar = $calon->count() === 1 ? $calon->first() : null;

        return view('staf.pengembalian', [
            'kueri' => $kueri,
            'calon' => $calon,
            'eksemplar' => $eksemplar,
            'anggota' => $eksemplar?->pinjaman ? DataPerpustakaan::cariAnggota($eksemplar->pinjaman->nomor_anggota) : null,
            'dikembalikanHariIni' => DataPerpustakaan::aktivitasHariIni()->where('jenis', 'dikembalikan')->pluck('pinjaman')->values(),
            'idPermintaan' => (string) Str::uuid(),
        ]);
    }

    public function simpanPengembalian(Request $request)
    {
        $data = $request->validate([
            'eksemplar' => ['required', 'string', 'max:30'],
            'kondisi' => ['required', Rule::in(['normal', 'rusak'])],
            'catatan' => ['nullable', 'required_if:kondisi,rusak', 'string', 'max:500'],
            'id_permintaan' => ['required', 'uuid'],
        ]);
        if ($this->sudahDiproses($request)) {
            return redirect()->route('staf.pengembalian')->with('berhasil', [
                'judul' => 'Pengembalian ini sudah tercatat sebelumnya.',
                'rinci' => 'Formulir yang sama terkirim dua kali. Tidak ada transaksi ganda yang dicatat.',
            ]);
        }
        $eksemplar = DataPerpustakaan::cariEksemplar($data['eksemplar']);
        if (! $eksemplar?->pinjaman) {
            return redirect()->route('staf.pengembalian', [
                'eksemplar' => $data['eksemplar'],
            ])->with('gagal', [
                'judul' => 'Tidak ada pengembalian yang dicatat.',
                'rinci' => 'Eksemplar ini tidak punya pinjaman aktif. Mungkin sudah dikembalikan sebelumnya.',
            ]);
        }
        $this->tandaiDiproses($request);
        $pinjaman = $eksemplar->pinjaman;
        $statusBaru = $data['kondisi'] === 'rusak' ? 'Rusak' : 'Tersedia';

        return redirect()->route('staf.pengembalian')->with('berhasil', [
            'judul' => "{$pinjaman->judul} ({$pinjaman->kode}) diterima dari {$pinjaman->nama_anggota}.",
            'rinci' => "Status eksemplar sekarang {$statusBaru}. ".($pinjaman->terlambat > 0 ? "Dikembalikan terlambat {$pinjaman->terlambat} hari." : 'Dikembalikan tepat waktu.'),
        ]);
    }
}
