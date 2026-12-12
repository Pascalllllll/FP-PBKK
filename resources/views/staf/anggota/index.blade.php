@php
    $opsiStatus = [
        '' => 'Semua, kecuali arsip',
        'aktif' => 'Aktif',
        'terlambat' => 'Memegang buku terlambat',
        'diblokir' => 'Diblokir',
        'kedaluwarsa' => 'Kedaluwarsa',
        'diarsipkan' => 'Diarsipkan',
    ];
    $adaSaringan = $q !== '' || $status !== '';
    $ringkasan = $hasil->total() > 0 ? $hasil->total().' anggota ditemukan' : 'Tidak ada anggota yang cocok';
    $galatTambah = $errors->tambahAnggota;
    $hariIni = \App\Support\DataPerpustakaan::hariIni();
@endphp

<x-layout.staf judul="Anggota" aktif="anggota">
    <x-kepala-halaman judul="Anggota" sub="Status dihitung dari masa berlaku, blokir, dan buku yang lewat jatuh tempo.">
        <x-slot:aksi>
            <x-tombol data-dialog-buka="tambah-anggota">
                <x-ikon nama="tambah" />
                Daftarkan anggota
            </x-tombol>
        </x-slot:aksi>
    </x-kepala-halaman>

    <form id="saring-anggota" method="GET" action="{{ route('staf.anggota.index') }}" role="search" data-saring class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_15rem]">
        <div>
            <label for="q" class="sr-only">Cari nomor atau nama anggota</label>
            <x-masukan id="q" name="q" type="search" :value="$q" ikon="cari" pintasan="/" :terhubung="false" placeholder="Nomor atau nama anggota" autocomplete="off" enterkeyhint="search" data-pintasan-cari />
        </div>
        <div>
            <label for="status" class="sr-only">Status anggota</label>
            <x-pilihan id="status" name="status">
                @foreach ($opsiStatus as $nilai => $teks)
                    <option value="{{ $nilai }}" @selected($status === $nilai)>{{ $teks }}</option>
                @endforeach
            </x-pilihan>
        </div>
        <noscript>
            <x-tombol type="submit" varian="sekunder">Terapkan saringan</x-tombol>
        </noscript>
    </form>

    <div class="mt-6 mb-3 flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
        <p data-wilayah="jumlah" data-ringkasan="{{ $ringkasan }}" class="text-sm text-sekunder">
            <span class="font-medium text-utama tabular-nums">{{ $hasil->total() }}</span> anggota
        </p>
        <p data-saring-memuat="saring-anggota" hidden class="text-xs text-tersier">Memuat daftar…</p>
    </div>

    <div data-saring-galat="saring-anggota" hidden class="mb-4">
        <x-pemberitahuan nada="bahaya" judul="Daftar anggota belum bisa dimuat.">
            Periksa koneksi, lalu <button type="submit" form="saring-anggota" class="font-medium underline underline-offset-2">coba lagi</button>.
        </x-pemberitahuan>
    </div>

    <div data-wilayah="hasil">
        @if ($hasil->isEmpty())
            <div class="rounded-panel border border-garis bg-permukaan">
                <x-kosong :judul="$adaSaringan ? 'Tidak ada anggota yang cocok' : 'Belum ada anggota'">
                    @if ($q !== '')
                        Tidak ada nomor atau nama yang memuat “{{ $q }}”{{ $status !== '' ? ' dengan status ini' : '' }}.
                    @elseif ($adaSaringan)
                        Tidak ada anggota dengan status ini.
                    @else
                        Daftarkan anggota pertama agar peminjaman bisa dicatat.
                    @endif
                    <x-slot:aksi>
                        @if ($adaSaringan)
                            <x-tombol varian="sekunder" :href="route('staf.anggota.index')">Hapus saringan</x-tombol>
                        @else
                            <x-tombol data-dialog-buka="tambah-anggota">Daftarkan anggota</x-tombol>
                        @endif
                    </x-slot:aksi>
                </x-kosong>
            </div>
        @else
            <div class="gulir-x rounded-panel border border-garis bg-permukaan">
                <table class="tabel">
                    <caption class="sr-only">Daftar anggota, halaman {{ $hasil->currentPage() }} dari {{ $hasil->lastPage() }}</caption>
                    <thead>
                        <tr>
                            <th scope="col">Anggota</th>
                            <th scope="col" class="max-sm:hidden">Status</th>
                            <th scope="col" class="angka">Pinjaman aktif</th>
                            <th scope="col" class="max-md:hidden">Berlaku sampai</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($hasil as $anggota)
                            <tr>
                                <td class="sm:min-w-[13rem]">
                                    <a href="{{ route('staf.anggota.show', $anggota->nomor) }}" class="rounded-[2px] font-medium text-utama hover:underline hover:underline-offset-4">{{ \App\Support\Sorot::teks($anggota->nama, $q) }}</a>
                                    <span class="block text-xs text-tersier tabular-nums">{{ \App\Support\Sorot::teks($anggota->nomor, $q) }}</span>
                                    <span class="mt-1.5 flex flex-wrap items-center gap-1.5 sm:hidden">
                                        <x-status-anggota :status="$anggota->status" />
                                        @if ($anggota->terlambat_sekarang->isNotEmpty())
                                            <x-status-pil nada="bahaya">{{ $anggota->terlambat_sekarang->count() }} terlambat</x-status-pil>
                                        @endif
                                    </span>
                                </td>
                                <td class="min-w-[10rem] max-sm:hidden">
                                    <span class="flex flex-wrap items-center gap-1.5">
                                        <x-status-anggota :status="$anggota->status" />
                                        @if ($anggota->terlambat_sekarang->isNotEmpty())
                                            <x-status-pil nada="bahaya">{{ $anggota->terlambat_sekarang->count() }} terlambat</x-status-pil>
                                        @endif
                                    </span>
                                </td>
                                <td class="angka whitespace-nowrap">
                                    <span @class(['text-tersier' => $anggota->pinjaman_aktif->isEmpty()])>{{ $anggota->pinjaman_aktif->count() }}</span>
                                    <span class="text-tersier">dari {{ $kebijakan->batas_pinjaman }}</span>
                                </td>
                                <td class="whitespace-nowrap max-md:hidden">
                                    <span @class(['text-status-bahaya' => $anggota->status === 'kedaluwarsa', 'text-sekunder' => $anggota->status !== 'kedaluwarsa'])>{{ $anggota->berlaku_sampai->translatedFormat('j M Y') }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-paginasi :halaman="$hasil" satuan="anggota" class="mt-4" />
        @endif
    </div>

    <p data-saring-status="saring-anggota" role="status" aria-live="polite" class="sr-only"></p>

    <x-dialog id="tambah-anggota" judul="Daftarkan anggota" deskripsi="Nomor anggota dipakai untuk mencari dan memindai kartu di meja sirkulasi." :buka="$galatTambah->any()">
        <form method="POST" action="{{ route('staf.anggota.simpan') }}" data-periksa novalidate class="space-y-5">
            @csrf
            <div class="grid gap-5 sm:grid-cols-[10rem_minmax(0,1fr)]">
                <x-bidang label="Nomor anggota" untuk="ta-nomor" petunjuk="Untuk mahasiswa pakai NRP, misalnya 5025241177. Nol di depan tetap tersimpan." :galat="$galatTambah->first('nomor')">
                    <x-masukan id="ta-nomor" name="nomor" :value="old('nomor')" :galat="$galatTambah->first('nomor')" maxlength="20" autocomplete="off" spellcheck="false" required pattern="[A-Za-z0-9.\-]+" data-pesan-pola="Pakai huruf, angka, titik, atau tanda hubung." aria-describedby="ta-nomor-petunjuk" />
                </x-bidang>
                <x-bidang label="Nama lengkap" untuk="ta-nama" :galat="$galatTambah->first('nama')">
                    <x-masukan id="ta-nama" name="nama" :value="old('nama')" :galat="$galatTambah->first('nama')" maxlength="120" autocomplete="off" required />
                </x-bidang>
            </div>
            <x-bidang label="Berlaku sampai" untuk="ta-berlaku" petunjuk="Anggota tidak bisa meminjam setelah tanggal ini sampai diperpanjang." :galat="$galatTambah->first('berlaku_sampai')">
                <x-masukan id="ta-berlaku" name="berlaku_sampai" type="date" :min="$hariIni->toDateString()" :value="old('berlaku_sampai', $hariIni->addYear()->toDateString())" :galat="$galatTambah->first('berlaku_sampai')" required data-pesan-min="Tanggal tidak boleh sebelum hari ini." aria-describedby="ta-berlaku-petunjuk" class="sm:max-w-[13rem]" />
            </x-bidang>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-bidang label="Email" untuk="ta-email" catatan="opsional" :galat="$galatTambah->first('email')">
                    <x-masukan id="ta-email" name="email" type="email" :value="old('email')" :galat="$galatTambah->first('email')" maxlength="120" autocomplete="off" placeholder="nama@contoh.id" />
                </x-bidang>
                <x-bidang label="Telepon" untuk="ta-telepon" catatan="opsional" :galat="$galatTambah->first('telepon')">
                    <x-masukan id="ta-telepon" name="telepon" type="tel" :value="old('telepon')" :galat="$galatTambah->first('telepon')" maxlength="20" autocomplete="off" pattern="[0-9+\s\-]+" data-pesan-pola="Pakai angka, spasi, tanda tambah, atau tanda hubung." />
                </x-bidang>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-garis-lembut pt-5">
                <x-tombol varian="hantu" data-dialog-tutup>Batal</x-tombol>
                <x-tombol type="submit" data-memuat="Menyimpan…"><span data-label>Daftarkan anggota</span></x-tombol>
            </div>
        </form>
    </x-dialog>
</x-layout.staf>
