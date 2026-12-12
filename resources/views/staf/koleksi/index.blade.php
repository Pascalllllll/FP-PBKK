@php
    $opsiStatus = [
        '' => 'Semua judul aktif',
        'tersedia' => 'Ada di rak',
        'habis' => 'Tidak ada di rak',
        'bermasalah' => 'Ada yang rusak atau hilang',
        'kosong' => 'Belum punya eksemplar',
        'diarsipkan' => 'Judul diarsipkan',
    ];
    $adaSaringan = $q !== '' || $kategori !== '' || $status !== '';
    $ringkasan = $hasil->total() > 0 ? $hasil->total().' judul ditemukan' : 'Tidak ada judul yang cocok';
    $galatTambah = $errors->tambahJudul;
    $isbnGanda = session('isbnGanda');
@endphp

<x-layout.staf judul="Koleksi" aktif="koleksi">
    <x-kepala-halaman judul="Koleksi" sub="Judul buku dan eksemplar fisiknya. Cari berdasarkan judul, penulis, atau ISBN.">
        <x-slot:aksi>
            <x-tombol data-dialog-buka="tambah-judul">
                <x-ikon nama="tambah" />
                Tambah judul
            </x-tombol>
        </x-slot:aksi>
    </x-kepala-halaman>

    <x-koleksi.tab aktif="judul" />

    <form id="saring-koleksi" method="GET" action="{{ route('staf.koleksi.index') }}" role="search" data-saring class="grid gap-3 md:grid-cols-[minmax(0,1fr)_11rem_14rem]">
        <div>
            <label for="q" class="sr-only">Cari judul, penulis, atau ISBN</label>
            <x-masukan id="q" name="q" type="search" :value="$q" ikon="cari" pintasan="/" :terhubung="false" placeholder="Cari judul, penulis, atau ISBN" autocomplete="off" enterkeyhint="search" data-pintasan-cari />
        </div>
        <div>
            <label for="kategori" class="sr-only">Kategori</label>
            <x-pilihan id="kategori" name="kategori">
                <option value="">Semua kategori</option>
                @foreach ($daftarKategori as $pilihan)
                    <option value="{{ $pilihan->nama }}" @selected($kategori === $pilihan->nama)>{{ $pilihan->nama }}{{ $pilihan->diarsipkan_pada ? ' (diarsipkan)' : '' }}</option>
                @endforeach
            </x-pilihan>
        </div>
        <div>
            <label for="status" class="sr-only">Keadaan eksemplar</label>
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
            <span class="font-medium text-utama tabular-nums">{{ $hasil->total() }}</span> judul
        </p>
        <p data-saring-memuat="saring-koleksi" hidden class="text-xs text-tersier">Memuat daftar…</p>
    </div>

    <div data-saring-galat="saring-koleksi" hidden class="mb-4">
        <x-pemberitahuan nada="bahaya" judul="Daftar judul belum bisa dimuat.">
            Periksa koneksi, lalu <button type="submit" form="saring-koleksi" class="font-medium underline underline-offset-2">coba lagi</button>.
        </x-pemberitahuan>
    </div>

    <div data-wilayah="hasil">
        @if ($hasil->isEmpty())
            <div class="rounded-panel border border-garis bg-permukaan">
                <x-kosong :judul="$adaSaringan ? 'Tidak ada judul yang cocok' : 'Koleksi masih kosong'">
                    @if ($q !== '')
                        Tidak ada judul, penulis, atau ISBN yang memuat “{{ $q }}”{{ $kategori !== '' || $status !== '' ? ' dengan saringan ini' : '' }}.
                    @elseif ($adaSaringan)
                        Tidak ada judul dengan saringan ini.
                    @else
                        Tambahkan judul pertama, lalu daftarkan eksemplarnya agar muncul di katalog.
                    @endif
                    <x-slot:aksi>
                        @if ($adaSaringan)
                            <x-tombol varian="sekunder" :href="route('staf.koleksi.index')">Hapus saringan</x-tombol>
                        @else
                            <x-tombol data-dialog-buka="tambah-judul">Tambah judul</x-tombol>
                        @endif
                    </x-slot:aksi>
                </x-kosong>
            </div>
        @else
            <div class="gulir-x rounded-panel border border-garis bg-permukaan">
                <table class="tabel">
                    <caption class="sr-only">Daftar judul, halaman {{ $hasil->currentPage() }} dari {{ $hasil->lastPage() }}</caption>
                    <thead>
                        <tr>
                            <th scope="col">Judul</th>
                            <th scope="col" class="max-md:hidden">Kategori</th>
                            <th scope="col">Eksemplar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($hasil as $judul)
                            <tr>
                                <td class="min-w-[9rem] sm:min-w-[15rem]">
                                    <a href="{{ route('staf.koleksi.show', $judul->slug) }}" class="rounded-[2px] font-medium text-utama hover:underline hover:underline-offset-4">{{ \App\Support\Sorot::teks($judul->judul, $q) }}</a>
                                    <p class="mt-0.5 text-[13px] text-sekunder">{{ \App\Support\Sorot::teks($judul->penulis, $q) }}{{ $judul->tahun ? ', '.$judul->tahun : '' }}</p>
                                    @if ($judul->isbn)
                                        <p class="mt-0.5 text-xs text-tersier tabular-nums">ISBN {{ \App\Support\Sorot::teks($judul->isbn, $q) }}</p>
                                    @endif
                                    <p class="mt-0.5 text-xs text-tersier md:hidden">{{ $judul->kategori }}</p>
                                </td>
                                <td class="text-sekunder max-md:hidden">{{ $judul->kategori }}</td>
                                <td class="sm:min-w-[12rem]">
                                    @if ($judul->diarsipkan)
                                        <span class="flex flex-wrap items-center gap-2">
                                            <x-status-pil>Diarsipkan</x-status-pil>
                                            <span class="text-xs text-sekunder">{{ $judul->diarsipkan_pada->translatedFormat('j M Y') }}</span>
                                        </span>
                                    @else
                                        <x-ketersediaan ukuran="sm" :tersedia="$judul->tersedia" :dipinjam="$judul->dipinjam" :rusak="$judul->rusak" :hilang="$judul->hilang" />
                                        @if ($judul->rusak + $judul->hilang > 0)
                                            <span class="mt-1.5 flex flex-wrap gap-1.5">
                                                @if ($judul->rusak > 0)
                                                    <x-status-pil nada="bahaya">{{ $judul->rusak }} rusak</x-status-pil>
                                                @endif
                                                @if ($judul->hilang > 0)
                                                    <x-status-pil nada="bahaya">{{ $judul->hilang }} hilang</x-status-pil>
                                                @endif
                                            </span>
                                        @elseif ($judul->jumlah_eksemplar === 0)
                                            <span class="mt-1 block text-xs text-sekunder">Belum tampil di katalog</span>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-paginasi :halaman="$hasil" satuan="judul" class="mt-4" />
        @endif
    </div>

    <p data-saring-status="saring-koleksi" role="status" aria-live="polite" class="sr-only"></p>

    <x-dialog id="tambah-judul" judul="Tambah judul" deskripsi="Data bibliografis satu judul. Eksemplar fisiknya didaftarkan setelah judul tersimpan." lebar="lg" :buka="$galatTambah->any()">
        <form method="POST" action="{{ route('staf.koleksi.simpan') }}" data-periksa novalidate class="space-y-5">
            @csrf
            <x-bidang label="Judul" untuk="tj-judul" :galat="$galatTambah->first('judul')">
                <x-masukan id="tj-judul" name="judul" :value="old('judul')" :galat="$galatTambah->first('judul')" maxlength="200" required />
            </x-bidang>

            <x-bidang label="Penulis" untuk="tj-penulis" petunjuk="Pisahkan beberapa penulis dengan koma." :galat="$galatTambah->first('penulis')">
                <x-masukan id="tj-penulis" name="penulis" :value="old('penulis')" :galat="$galatTambah->first('penulis')" maxlength="150" required aria-describedby="tj-penulis-petunjuk" />
            </x-bidang>

            <div class="grid gap-5 sm:grid-cols-2">
                <x-bidang label="Kategori" untuk="tj-kategori" :galat="$galatTambah->first('kategori')">
                    <x-pilihan id="tj-kategori" name="kategori" :galat="$galatTambah->first('kategori')" required aria-describedby="tj-kategori-galat">
                        <option value="" disabled @selected(old('kategori') === null)>Pilih kategori</option>
                        @foreach ($kategoriAktif as $nama)
                            <option value="{{ $nama }}" @selected(old('kategori') === $nama)>{{ $nama }}</option>
                        @endforeach
                    </x-pilihan>
                </x-bidang>
                <x-bidang label="Tahun terbit" untuk="tj-tahun" catatan="opsional" :galat="$galatTambah->first('tahun')">
                    <x-masukan id="tj-tahun" name="tahun" type="number" inputmode="numeric" min="1500" :max="\App\Support\DataPerpustakaan::hariIni()->year" :value="old('tahun')" :galat="$galatTambah->first('tahun')" />
                </x-bidang>
                <x-bidang label="Penerbit" untuk="tj-penerbit" catatan="opsional" :galat="$galatTambah->first('penerbit')">
                    <x-masukan id="tj-penerbit" name="penerbit" :value="old('penerbit')" :galat="$galatTambah->first('penerbit')" maxlength="150" />
                </x-bidang>
                <x-bidang label="Edisi" untuk="tj-edisi" catatan="opsional" :galat="$galatTambah->first('edisi')">
                    <x-masukan id="tj-edisi" name="edisi" :value="old('edisi')" :galat="$galatTambah->first('edisi')" maxlength="60" placeholder="Misalnya cetakan ke-3" />
                </x-bidang>
            </div>

            <x-bidang label="ISBN" untuk="tj-isbn" catatan="opsional" petunjuk="Boleh dengan tanda hubung atau spasi. ISBN yang sama dengan judul lain akan diperiksa dulu." :galat="$galatTambah->first('isbn')">
                <x-masukan id="tj-isbn" name="isbn" :value="old('isbn')" :galat="$galatTambah->first('isbn')" inputmode="numeric" maxlength="20" pattern="[0-9Xx\s\-]+" data-pesan-pola="Isi dengan angka, huruf X, tanda hubung, atau spasi." aria-describedby="tj-isbn-petunjuk" />
            </x-bidang>

            @if ($isbnGanda && $galatTambah->has('isbn'))
                <div class="rounded-panel border border-garis bg-lembut px-4 py-3">
                    <p class="text-[13px] text-sekunder">Buka <a href="{{ route('staf.koleksi.show', $isbnGanda['slug']) }}" class="tautan rounded-[2px]">{{ $isbnGanda['judul'] }}</a> untuk membandingkan. Bila ini memang judul berbeda, centang lalu simpan lagi.</p>
                    <x-kotak-centang name="konfirmasi_isbn" value="1" class="mt-1">Simpan sebagai judul terpisah</x-kotak-centang>
                </div>
            @endif

            <x-bidang label="Deskripsi" untuk="tj-deskripsi" catatan="opsional" petunjuk="Ringkasan singkat yang tampil di katalog publik." :galat="$galatTambah->first('deskripsi')">
                <textarea id="tj-deskripsi" name="deskripsi" rows="3" maxlength="2000" aria-describedby="tj-deskripsi-petunjuk tj-deskripsi-galat" @if ($galatTambah->has('deskripsi')) aria-invalid="true" @endif class="masukan">{{ old('deskripsi') }}</textarea>
            </x-bidang>

            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-garis-lembut pt-5">
                <x-tombol varian="hantu" data-dialog-tutup>Batal</x-tombol>
                <x-tombol type="submit" data-memuat="Menyimpan…"><span data-label>Simpan judul</span></x-tombol>
            </div>
        </form>
    </x-dialog>
</x-layout.staf>
