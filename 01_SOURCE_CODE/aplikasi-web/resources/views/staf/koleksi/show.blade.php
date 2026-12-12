@php
    $labelStatus = ['tersedia' => 'Tersedia', 'rusak' => 'Rusak', 'hilang' => 'Hilang'];
    $galatUbah = $errors->ubahJudul;
    $galatEksemplar = $errors->tambahEksemplar;
    $galatKondisi = $errors->ubahKondisi;
    $galatArsipEksemplar = $errors->arsipEksemplar;
    $galatArsipJudul = $errors->arsipJudul;
    $isbnGanda = session('isbnGanda');
    $kodeArsip = old('kode');
    $riwayatUrut = $riwayat->sortByDesc(fn ($pinjaman) => $pinjaman->dipinjam->timestamp)->values();
    $riwayatAwal = $riwayatUrut->take(10);
    $riwayatLain = $riwayatUrut->slice(10);
    $isian = fn (string $kolom) => $galatUbah->any() ? old($kolom) : $judul->{$kolom};
    $terbitan = array_filter([
        'Kategori' => $judul->kategori,
        'Penerbit' => $judul->penerbit,
        'Tahun terbit' => $judul->tahun,
        'Edisi' => $judul->edisi,
        'ISBN' => $judul->isbn,
    ]);
@endphp

<x-layout.staf :judul="$judul->judul.' | Koleksi'" aktif="koleksi">
    <x-kepala-halaman :judul="$judul->judul" :sub="$judul->penulis" :kembali="route('staf.koleksi.index')" label-kembali="Semua judul">
        @if ($judul->diarsipkan)
            <x-slot:lencana>
                <x-status-pil>Diarsipkan</x-status-pil>
            </x-slot:lencana>
        @endif
        @unless ($judul->diarsipkan)
            <x-slot:aksi>
                <x-tombol varian="sekunder" data-dialog-buka="ubah-judul">Ubah data</x-tombol>
                <x-tombol data-dialog-buka="tambah-eksemplar">
                    <x-ikon nama="tambah" />
                    Tambah eksemplar
                </x-tombol>
            </x-slot:aksi>
        @endunless
    </x-kepala-halaman>

    @if ($judul->diarsipkan)
        <x-pemberitahuan nada="info" :judul="'Judul ini diarsipkan pada '.$judul->diarsipkan_pada->translatedFormat('j F Y').'.'" class="mb-6">
            Tidak tampil di katalog publik dan tidak bisa dipinjam. Riwayat peminjamannya tetap tersimpan.
        </x-pemberitahuan>
    @endif

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0 space-y-6">
            <x-panel judul="Eksemplar">
                <x-slot:aksi>
                    @if ($judul->jumlah_eksemplar > 0)
                        <x-ketersediaan :tersedia="$judul->tersedia" :dipinjam="$judul->dipinjam" :rusak="$judul->rusak" :hilang="$judul->hilang" />
                    @endif
                </x-slot:aksi>

                @if ($judul->eksemplar->isEmpty())
                    <x-kosong judul="Belum ada eksemplar">
                        Judul ini belum tampil di katalog publik. Daftarkan buku fisiknya dengan kode dari label barcode.
                        @unless ($judul->diarsipkan)
                            <x-slot:aksi>
                                <x-tombol data-dialog-buka="tambah-eksemplar">Tambah eksemplar</x-tombol>
                            </x-slot:aksi>
                        @endunless
                    </x-kosong>
                @else
                    <ul aria-label="Eksemplar {{ $judul->judul }}" class="divide-y divide-garis-lembut sm:grid sm:grid-cols-[auto_minmax(0,1fr)_auto] sm:gap-x-6">
                        @foreach ($judul->eksemplar as $eksemplar)
                            @php
                                $bisaDiubah = in_array($eksemplar->status, ['tersedia', 'rusak', 'hilang'], true);
                            @endphp
                            <li @class(['grid gap-y-2 px-5 py-4 sm:col-span-full sm:grid-cols-subgrid sm:items-center', 'text-sekunder' => $eksemplar->status === 'diarsipkan'])>
                                <div class="flex flex-wrap items-baseline gap-x-3 sm:block">
                                    <p class="text-sm font-medium tabular-nums">{{ $eksemplar->kode }}</p>
                                    <p class="text-xs text-sekunder">{{ $eksemplar->lokasi ?? 'Lokasi tidak diketahui' }}</p>
                                </div>
                                <div class="min-w-0">
                                    <x-status-eksemplar :status="$eksemplar->status" />
                                    @if ($eksemplar->pinjaman)
                                        <p class="mt-1 text-[13px] leading-relaxed text-sekunder">
                                            <a href="{{ route('staf.anggota.show', $eksemplar->pinjaman->nomor_anggota) }}" class="rounded-[2px] text-utama hover:underline hover:underline-offset-4">{{ $eksemplar->pinjaman->nama_anggota }}</a>,
                                            jatuh tempo {{ $eksemplar->pinjaman->jatuh_tempo->translatedFormat('j M Y') }}
                                            @if ($eksemplar->pinjaman->terlambat > 0)
                                                <span class="block font-medium text-status-bahaya">Terlambat {{ $eksemplar->pinjaman->terlambat }} hari</span>
                                            @endif
                                        </p>
                                    @elseif ($eksemplar->catatan)
                                        <p class="mt-1 text-[13px] leading-relaxed text-sekunder">
                                            {{ $eksemplar->catatan }}
                                            @if ($eksemplar->sejak)
                                                <span class="block text-tersier">Sejak {{ $eksemplar->sejak->translatedFormat('j M Y') }}</span>
                                            @endif
                                        </p>
                                    @endif
                                </div>
                                @if ($bisaDiubah || $eksemplar->status === 'dipinjam')
                                    <div class="-ml-3 flex flex-wrap gap-1 sm:ml-0 sm:justify-end">
                                        @if ($bisaDiubah)
                                            <x-tombol varian="hantu" ukuran="sm" :data-dialog-buka="'kondisi-'.$eksemplar->kode">Ubah kondisi<span class="sr-only"> {{ $eksemplar->kode }}</span></x-tombol>
                                            @admin
                                                <x-tombol varian="hantu" ukuran="sm" data-dialog-buka="arsip-eksemplar" :data-isi-kode="$eksemplar->kode" :data-aksi="route('staf.eksemplar.arsip', $eksemplar->kode)">Arsipkan<span class="sr-only"> {{ $eksemplar->kode }}</span></x-tombol>
                                            @endadmin
                                        @else
                                            <x-tombol varian="hantu" ukuran="sm" :href="route('staf.pengembalian', ['eksemplar' => $eksemplar->kode])">Catat pengembalian<span class="sr-only"> {{ $eksemplar->kode }}</span></x-tombol>
                                        @endif
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>

            <x-panel judul="Riwayat peminjaman">
                <x-slot:aksi>
                    <span class="text-sekunder">{{ $riwayat->count() }} kali dipinjam</span>
                </x-slot:aksi>

                @if ($riwayatUrut->isEmpty())
                    <p class="px-5 py-6 text-sm text-sekunder">Judul ini belum pernah dipinjam. Setiap peminjaman dan pengembalian akan tercatat di sini beserta petugas yang melayani.</p>
                @else
                    <div class="gulir-x">
                        <table class="tabel tabel-tumpuk">
                            <caption class="sr-only">Riwayat peminjaman {{ $judul->judul }}, terbaru di atas</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Peminjam</th>
                                    <th scope="col">Dipinjam</th>
                                    <th scope="col">Dikembalikan</th>
                                    <th scope="col">Keterangan</th>
                                </tr>
                            </thead>
                            @foreach ([$riwayatAwal, $riwayatLain] as $kelompok => $daftar)
                                @if ($daftar->isNotEmpty())
                                    <tbody @if ($kelompok === 1) id="riwayat-lain" class="hidden data-terbuka:table-row-group max-sm:data-terbuka:block" @endif>
                                        @foreach ($daftar as $pinjaman)
                                            <tr>
                                                <td class="penuh min-w-[9rem]">
                                                    <a href="{{ route('staf.anggota.show', $pinjaman->nomor_anggota) }}" class="rounded-[2px] text-utama hover:underline hover:underline-offset-4">{{ $pinjaman->nama_anggota }}</a>
                                                    <span class="block text-xs text-tersier tabular-nums">{{ $pinjaman->kode }}</span>
                                                </td>
                                                <td data-label="Dipinjam" class="text-[13px]">
                                                    <span class="whitespace-nowrap">{{ $pinjaman->dipinjam->translatedFormat('j M Y') }}</span>
                                                    <span class="block text-xs text-tersier">oleh {{ $pinjaman->dilayani }}</span>
                                                </td>
                                                <td data-label="Dikembalikan" class="text-[13px]">
                                                    @if ($pinjaman->dikembalikan)
                                                        <span class="whitespace-nowrap">{{ $pinjaman->dikembalikan->translatedFormat('j M Y') }}</span>
                                                        <span class="block text-xs text-tersier">diterima {{ $pinjaman->diterima }}</span>
                                                    @else
                                                        <span class="text-sekunder">Belum</span>
                                                    @endif
                                                </td>
                                                <td data-label="Keterangan" class="penuh min-w-[9.5rem]">
                                                    <x-keterangan-pinjaman :pinjaman="$pinjaman" />
                                                    @if ($pinjaman->catatan)
                                                        <span class="block text-xs text-sekunder">{{ $pinjaman->catatan }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                @endif
                            @endforeach
                        </table>
                    </div>
                    @if ($riwayatLain->isNotEmpty())
                        <div class="border-t border-garis-lembut px-5 py-3">
                            <button type="button" data-lipat-tombol aria-controls="riwayat-lain" aria-expanded="false" class="group tautan inline-flex items-center gap-1.5 rounded-kontrol text-sm pointer-coarse:min-h-11">
                                <span class="group-aria-expanded:hidden">Tampilkan {{ $riwayatLain->count() }} peminjaman sebelumnya</span>
                                <span class="hidden group-aria-expanded:inline">Sembunyikan peminjaman sebelumnya</span>
                                <x-ikon nama="bawah" class="size-4 transition-transform duration-200 group-aria-expanded:rotate-180" />
                            </button>
                        </div>
                    @endif
                @endif
            </x-panel>
        </div>

        <aside class="min-w-0 space-y-6">
            <x-panel judul="Data judul">
                <dl class="divide-y divide-garis-lembut px-5 py-2">
                    @foreach ($terbitan as $label => $nilai)
                        <x-data-baris :label="$label">{{ $nilai }}</x-data-baris>
                    @endforeach
                </dl>
                @if ($judul->deskripsi)
                    <p class="border-t border-garis-lembut px-5 py-4 text-[13px] leading-relaxed text-sekunder">{{ $judul->deskripsi }}</p>
                @endif
                <div class="border-t border-garis-lembut px-5 py-4 text-[13px] leading-relaxed">
                    @if ($judul->diarsipkan)
                        <p class="text-sekunder">Tidak tampil di katalog publik.</p>
                    @elseif ($judul->jumlah_eksemplar === 0)
                        <p class="text-sekunder">Belum tampil di katalog publik. Judul muncul setelah punya minimal satu eksemplar.</p>
                    @else
                        <a href="{{ route('katalog.show', $judul->slug) }}" class="tautan area-sentuh rounded-[2px]">Lihat halaman katalog publik</a>
                    @endif
                </div>
                @admin
                    @unless ($judul->diarsipkan)
                        <div class="border-t border-garis-lembut px-5 py-4">
                            @if ($judul->jumlah_eksemplar === 0)
                                <x-tombol varian="sekunder" ukuran="sm" data-dialog-buka="arsip-judul">Arsipkan judul</x-tombol>
                            @else
                                <p class="text-xs leading-relaxed text-sekunder">Judul bisa diarsipkan setelah {{ $judul->jumlah_eksemplar }} eksemplarnya diarsipkan.</p>
                            @endif
                        </div>
                    @endunless
                @endadmin
            </x-panel>
        </aside>
    </div>

    @unless ($judul->diarsipkan)
        <x-dialog id="ubah-judul" judul="Ubah data judul" lebar="lg" :buka="$galatUbah->any()">
            <form method="POST" action="{{ route('staf.koleksi.ubah', $judul->slug) }}" data-periksa novalidate class="space-y-5">
                @csrf
                @method('PUT')
                <x-bidang label="Judul" untuk="uj-judul" :galat="$galatUbah->first('judul')">
                    <x-masukan id="uj-judul" name="judul" :value="$isian('judul')" :galat="$galatUbah->first('judul')" maxlength="200" required />
                </x-bidang>
                <x-bidang label="Penulis" untuk="uj-penulis" :galat="$galatUbah->first('penulis')">
                    <x-masukan id="uj-penulis" name="penulis" :value="$isian('penulis')" :galat="$galatUbah->first('penulis')" maxlength="150" required />
                </x-bidang>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-bidang label="Kategori" untuk="uj-kategori" :galat="$galatUbah->first('kategori')">
                        <x-pilihan id="uj-kategori" name="kategori" :galat="$galatUbah->first('kategori')" required aria-describedby="uj-kategori-galat">
                            @unless ($kategoriAktif->contains($isian('kategori')))
                                <option value="" disabled selected>Pilih kategori aktif</option>
                            @endunless
                            @foreach ($kategoriAktif as $nama)
                                <option value="{{ $nama }}" @selected($isian('kategori') === $nama)>{{ $nama }}</option>
                            @endforeach
                        </x-pilihan>
                    </x-bidang>
                    <x-bidang label="Tahun terbit" untuk="uj-tahun" catatan="opsional" :galat="$galatUbah->first('tahun')">
                        <x-masukan id="uj-tahun" name="tahun" type="number" inputmode="numeric" min="1500" :max="\App\Support\DataPerpustakaan::hariIni()->year" :value="$isian('tahun')" :galat="$galatUbah->first('tahun')" />
                    </x-bidang>
                    <x-bidang label="Penerbit" untuk="uj-penerbit" catatan="opsional" :galat="$galatUbah->first('penerbit')">
                        <x-masukan id="uj-penerbit" name="penerbit" :value="$isian('penerbit')" :galat="$galatUbah->first('penerbit')" maxlength="150" />
                    </x-bidang>
                    <x-bidang label="Edisi" untuk="uj-edisi" catatan="opsional" :galat="$galatUbah->first('edisi')">
                        <x-masukan id="uj-edisi" name="edisi" :value="$isian('edisi')" :galat="$galatUbah->first('edisi')" maxlength="60" />
                    </x-bidang>
                </div>
                <x-bidang label="ISBN" untuk="uj-isbn" catatan="opsional" petunjuk="Boleh dengan tanda hubung atau spasi." :galat="$galatUbah->first('isbn')">
                    <x-masukan id="uj-isbn" name="isbn" :value="$isian('isbn')" :galat="$galatUbah->first('isbn')" inputmode="numeric" maxlength="20" pattern="[0-9Xx\s\-]+" data-pesan-pola="Isi dengan angka, huruf X, tanda hubung, atau spasi." aria-describedby="uj-isbn-petunjuk" />
                </x-bidang>
                @if ($isbnGanda && $galatUbah->has('isbn'))
                    <div class="rounded-panel border border-garis bg-lembut px-4 py-3">
                        <p class="text-[13px] text-sekunder">Buka <a href="{{ route('staf.koleksi.show', $isbnGanda['slug']) }}" class="tautan rounded-[2px]">{{ $isbnGanda['judul'] }}</a> untuk membandingkan. Bila memang judul berbeda, centang lalu simpan lagi.</p>
                        <x-kotak-centang name="konfirmasi_isbn" value="1" class="mt-1">Tetap simpan dengan ISBN ini</x-kotak-centang>
                    </div>
                @endif
                <x-bidang label="Deskripsi" untuk="uj-deskripsi" catatan="opsional" :galat="$galatUbah->first('deskripsi')">
                    <textarea id="uj-deskripsi" name="deskripsi" rows="4" maxlength="2000" aria-describedby="uj-deskripsi-galat" @if ($galatUbah->has('deskripsi')) aria-invalid="true" @endif class="masukan">{{ $isian('deskripsi') }}</textarea>
                </x-bidang>
                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-garis-lembut pt-5">
                    <x-tombol varian="hantu" data-dialog-tutup>Batal</x-tombol>
                    <x-tombol type="submit" data-memuat="Menyimpan…"><span data-label>Simpan perubahan</span></x-tombol>
                </div>
            </form>
        </x-dialog>

        <x-dialog id="tambah-eksemplar" judul="Tambah eksemplar" :deskripsi="'Buku fisik baru untuk '.$judul->judul.'.'" lebar="sm" :buka="$galatEksemplar->any()">
            <form method="POST" action="{{ route('staf.eksemplar.simpan', $judul->slug) }}" data-periksa novalidate class="space-y-5">
                @csrf
                <x-bidang label="Kode eksemplar" untuk="te-kode" petunjuk="Kode di label barcode, misalnya BP-0420. Satu kode hanya untuk satu buku." :galat="$galatEksemplar->first('kode')">
                    <x-masukan id="te-kode" name="kode" :value="$galatEksemplar->any() ? old('kode') : ''" :galat="$galatEksemplar->first('kode')" ikon="pindai" maxlength="30" autocomplete="off" spellcheck="false" required aria-describedby="te-kode-petunjuk" />
                </x-bidang>
                <x-bidang label="Lokasi rak" untuk="te-lokasi" petunjuk="Contoh: A-12 atau Rak sejarah, baris 3." :galat="$galatEksemplar->first('lokasi')">
                    <x-masukan id="te-lokasi" name="lokasi" :value="$galatEksemplar->any() ? old('lokasi') : $judul->eksemplar->whereNotNull('lokasi')->where('status', 'tersedia')->first()?->lokasi" :galat="$galatEksemplar->first('lokasi')" maxlength="60" required aria-describedby="te-lokasi-petunjuk" />
                </x-bidang>
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <x-tombol varian="hantu" data-dialog-tutup>Batal</x-tombol>
                    <x-tombol type="submit" data-memuat="Menyimpan…"><span data-label>Simpan eksemplar</span></x-tombol>
                </div>
            </form>
        </x-dialog>
    @endunless

    @foreach ($judul->eksemplar->whereIn('status', ['tersedia', 'rusak', 'hilang']) as $eksemplar)
        @php
            $dialogIni = $galatKondisi->any() && old('kode') === $eksemplar->kode;
            $awalan = 'kondisi-'.$eksemplar->kode;
            $pilihanStatus = $eksemplar->status === 'tersedia' ? ['rusak' => 'Rusak', 'hilang' => 'Hilang'] : ['tersedia' => 'Tersedia'];
            $lokasiRak = $judul->eksemplar->where('status', 'tersedia')->whereNotNull('lokasi')->first()?->lokasi ?? $eksemplar->lokasi;
        @endphp
        <x-dialog :id="$awalan" :judul="'Ubah kondisi '.$eksemplar->kode" :deskripsi="'Status sekarang '.$labelStatus[$eksemplar->status].($eksemplar->lokasi ? ', lokasi '.$eksemplar->lokasi : '').'.'" lebar="sm" :buka="$dialogIni">
            <form method="POST" action="{{ route('staf.eksemplar.kondisi', $eksemplar->kode) }}" data-periksa novalidate class="group space-y-5">
                @csrf
                @method('PATCH')
                <input type="hidden" name="kode" value="{{ $eksemplar->kode }}">
                <x-opsi-segmen name="status_baru" label="Kondisi baru" :opsi="$pilihanStatus" :nilai="$dialogIni ? old('status_baru') : (count($pilihanStatus) === 1 ? 'tersedia' : null)" :galat="$dialogIni ? $galatKondisi->first('status_baru') : null" wajib />
                <div class="hidden group-has-[[name=status\_baru][value=tersedia]:checked]:block">
                    <x-bidang label="Lokasi rak" :untuk="$awalan.'-lokasi'" catatan="wajib bila tersedia" tanda-wajib :galat="$dialogIni ? $galatKondisi->first('lokasi') : null">
                        <x-masukan :id="$awalan.'-lokasi'" name="lokasi" :value="$dialogIni ? old('lokasi') : $lokasiRak" :galat="$dialogIni ? $galatKondisi->first('lokasi') : null" maxlength="60" data-wajib-jika="status_baru:tersedia" />
                    </x-bidang>
                </div>
                <x-bidang label="Alasan" :untuk="$awalan.'-alasan'" petunjuk="Tercatat di audit dan riwayat eksemplar." :galat="$dialogIni ? $galatKondisi->first('alasan') : null">
                    <textarea id="{{ $awalan }}-alasan" name="alasan" rows="3" maxlength="300" required aria-describedby="{{ $awalan }}-alasan-petunjuk {{ $awalan }}-alasan-galat" @if ($dialogIni && $galatKondisi->has('alasan')) aria-invalid="true" @endif class="masukan" placeholder="Misalnya sampul sudah diganti, atau tidak ditemukan saat cek rak.">{{ $dialogIni ? old('alasan') : '' }}</textarea>
                </x-bidang>
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <x-tombol varian="hantu" data-dialog-tutup>Batal</x-tombol>
                    <x-tombol type="submit" data-memuat="Menyimpan…"><span data-label>Simpan kondisi</span></x-tombol>
                </div>
            </form>
        </x-dialog>
    @endforeach

    @admin
        <x-dialog id="arsip-eksemplar" judul="Arsipkan eksemplar?" lebar="sm" :buka="$galatArsipEksemplar->any()">
            <p class="text-sm leading-relaxed text-sekunder">Eksemplar <span data-isi="kode" class="font-medium text-utama">{{ $kodeArsip }}</span> keluar dari koleksi aktif. Kodenya tidak bisa dipakai lagi, dan riwayat peminjamannya tetap tersimpan.</p>
            <form method="POST" action="{{ $kodeArsip ? route('staf.eksemplar.arsip', $kodeArsip) : route('staf.koleksi.show', $judul->slug) }}" data-aksi-dinamis data-periksa novalidate class="mt-5 space-y-5">
                @csrf
                <input type="hidden" name="kode" value="{{ $kodeArsip }}" data-isi="kode">
                <x-bidang label="Alasan" untuk="ae-alasan" petunjuk="Tercatat di audit atas nama Anda." :galat="$galatArsipEksemplar->first('alasan')">
                    <textarea id="ae-alasan" name="alasan" rows="2" maxlength="300" required aria-describedby="ae-alasan-petunjuk ae-alasan-galat" @if ($galatArsipEksemplar->has('alasan')) aria-invalid="true" @endif class="masukan" placeholder="Misalnya rusak berat dan tidak bisa diperbaiki.">{{ $galatArsipEksemplar->any() ? old('alasan') : '' }}</textarea>
                </x-bidang>
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <x-tombol varian="hantu" data-dialog-tutup>Batal</x-tombol>
                    <x-tombol type="submit" varian="bahaya" data-memuat="Mengarsipkan…"><span data-label>Arsipkan eksemplar</span></x-tombol>
                </div>
            </form>
        </x-dialog>

        @if (! $judul->diarsipkan && $judul->jumlah_eksemplar === 0)
            <x-dialog id="arsip-judul" judul="Arsipkan judul?" lebar="sm" :buka="$galatArsipJudul->any()">
                <p class="text-sm leading-relaxed text-sekunder">{{ $judul->judul }} tidak akan tampil di katalog dan tidak bisa diberi eksemplar baru. Riwayatnya tetap tersimpan untuk laporan.</p>
                <form method="POST" action="{{ route('staf.koleksi.arsip', $judul->slug) }}" data-periksa novalidate class="mt-5 space-y-5">
                    @csrf
                    <x-bidang label="Alasan" untuk="aj-alasan" petunjuk="Tercatat di audit atas nama Anda." :galat="$galatArsipJudul->first('alasan')">
                        <textarea id="aj-alasan" name="alasan" rows="2" maxlength="300" required aria-describedby="aj-alasan-petunjuk aj-alasan-galat" @if ($galatArsipJudul->has('alasan')) aria-invalid="true" @endif class="masukan" placeholder="Misalnya edisi lama, diganti cetakan baru.">{{ $galatArsipJudul->any() ? old('alasan') : '' }}</textarea>
                    </x-bidang>
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <x-tombol varian="hantu" data-dialog-tutup>Batal</x-tombol>
                        <x-tombol type="submit" varian="bahaya" data-memuat="Mengarsipkan…"><span data-label>Arsipkan judul</span></x-tombol>
                    </div>
                </form>
            </x-dialog>
        @endif
    @endadmin
</x-layout.staf>
