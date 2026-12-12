@php
    $galatTambah = $errors->tambahKategori;
    $galatUbah = $errors->ubahKategori;
    $galatArsip = $errors->arsipKategori;
    $slugUbah = $galatUbah->any() ? old('slug') : null;
    $kategoriArsip = $galatArsip->any() && old('slug') ? \App\Support\DataPerpustakaan::cariKategori(old('slug')) : null;
@endphp

<x-layout.staf judul="Kategori koleksi" aktif="koleksi">
    <x-kepala-halaman judul="Koleksi" sub="Kategori dipakai untuk menyaring katalog publik dan laporan.">
        <x-slot:aksi>
            <x-tombol data-dialog-buka="tambah-kategori">
                <x-ikon nama="tambah" />
                Tambah kategori
            </x-tombol>
        </x-slot:aksi>
    </x-kepala-halaman>

    <x-koleksi.tab aktif="kategori" />

    @if ($daftarKategori->isEmpty())
        <div class="rounded-panel border border-garis bg-permukaan">
            <x-kosong judul="Belum ada kategori">
                Buat kategori pertama sebelum menambahkan judul. Setiap judul wajib punya satu kategori.
                <x-slot:aksi>
                    <x-tombol data-dialog-buka="tambah-kategori">Tambah kategori</x-tombol>
                </x-slot:aksi>
            </x-kosong>
        </div>
    @else
        <div class="gulir-x rounded-panel border border-garis bg-permukaan">
            <table class="tabel">
                <caption class="sr-only">Daftar kategori koleksi</caption>
                <thead>
                    <tr>
                        <th scope="col">Kategori</th>
                        <th scope="col" class="angka">Judul aktif</th>
                        <th scope="col" class="angka max-sm:hidden">Judul diarsipkan</th>
                        <th scope="col" class="max-sm:hidden">Keadaan</th>
                        <th scope="col"><span class="sr-only">Tindakan</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daftarKategori as $item)
                        <tr>
                            <th scope="row" class="border-t border-garis-lembut bg-transparent py-3.5 text-sm font-medium whitespace-normal text-utama">
                                {{ $item->nama }}
                                <span class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs font-normal text-sekunder sm:hidden">
                                    @if ($item->diarsipkan_pada)
                                        <x-status-pil>Diarsipkan</x-status-pil>
                                    @else
                                        <x-status-pil nada="emas">Aktif</x-status-pil>
                                    @endif
                                    @if ($item->judul_arsip > 0)
                                        <a href="{{ route('staf.koleksi.index', ['kategori' => $item->nama, 'status' => 'diarsipkan']) }}" class="tautan area-sentuh rounded-[2px]">{{ $item->judul_arsip }} judul diarsipkan</a>
                                    @endif
                                </span>
                            </th>
                            <td class="angka">
                                @if ($item->judul_aktif > 0)
                                    <a href="{{ route('staf.koleksi.index', ['kategori' => $item->nama]) }}" class="tautan rounded-[2px]">{{ $item->judul_aktif }}</a>
                                @else
                                    <span class="text-tersier">0</span>
                                @endif
                            </td>
                            <td class="angka max-sm:hidden">
                                @if ($item->judul_arsip > 0)
                                    <a href="{{ route('staf.koleksi.index', ['kategori' => $item->nama, 'status' => 'diarsipkan']) }}" class="tautan rounded-[2px]">{{ $item->judul_arsip }}</a>
                                @else
                                    <span class="text-tersier">0</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap max-sm:hidden">
                                @if ($item->diarsipkan_pada)
                                    <x-status-pil>Diarsipkan</x-status-pil>
                                    <span class="ml-1.5 text-xs text-sekunder">{{ $item->diarsipkan_pada->translatedFormat('j M Y') }}</span>
                                @else
                                    <x-status-pil nada="emas">Aktif</x-status-pil>
                                @endif
                            </td>
                            <td>
                                @unless ($item->diarsipkan_pada)
                                    <div class="flex flex-wrap justify-end gap-1">
                                        <x-tombol varian="hantu" ukuran="sm" data-dialog-buka="ubah-kategori" :data-isi-slug="$item->slug" :data-isi-nama="$item->nama" :data-aksi="route('staf.kategori.ubah', $item->slug)">Ganti nama<span class="sr-only"> {{ $item->nama }}</span></x-tombol>
                                        @admin
                                            @if ($item->judul_aktif === 0)
                                                <x-tombol varian="hantu" ukuran="sm" data-dialog-buka="arsip-kategori" :data-isi-slug="$item->slug" :data-isi-nama="$item->nama" :data-aksi="route('staf.kategori.arsip', $item->slug)">Arsipkan<span class="sr-only"> {{ $item->nama }}</span></x-tombol>
                                            @endif
                                        @endadmin
                                    </div>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-paginasi :halaman="$daftarKategori" satuan="kategori" class="mt-4" />
    @endif

    <p class="mt-4 max-w-2xl text-xs leading-relaxed text-sekunder">
        Kategori hanya bisa diarsipkan oleh admin, dan hanya bila tidak ada lagi judul aktif di dalamnya. Judul lama di kategori yang diarsipkan tetap tercatat dan tetap muncul di laporan.
    </p>

    <x-dialog id="tambah-kategori" judul="Tambah kategori" lebar="sm" :buka="$galatTambah->any()">
        <form method="POST" action="{{ route('staf.kategori.simpan') }}" data-periksa novalidate class="space-y-5">
            @csrf
            <x-bidang label="Nama kategori" untuk="tk-nama" petunjuk="Harus berbeda dari kategori lain, termasuk yang sudah diarsipkan." :galat="$galatTambah->first('nama')">
                <x-masukan id="tk-nama" name="nama" :value="$galatTambah->any() ? old('nama') : ''" :galat="$galatTambah->first('nama')" maxlength="50" required aria-describedby="tk-nama-petunjuk" />
            </x-bidang>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <x-tombol varian="hantu" data-dialog-tutup>Batal</x-tombol>
                <x-tombol type="submit" data-memuat="Menyimpan…"><span data-label>Simpan kategori</span></x-tombol>
            </div>
        </form>
    </x-dialog>

    <x-dialog id="ubah-kategori" judul="Ganti nama kategori" deskripsi="Semua judul di kategori ini ikut memakai nama baru." lebar="sm" :buka="$galatUbah->any()">
        <form method="POST" action="{{ $slugUbah ? route('staf.kategori.ubah', $slugUbah) : route('staf.kategori.index') }}" data-aksi-dinamis data-periksa novalidate class="space-y-5">
            @csrf
            @method('PUT')
            <input type="hidden" name="slug" value="{{ $slugUbah }}" data-isi="slug">
            <x-bidang label="Nama baru" untuk="uk-nama" :galat="$galatUbah->first('nama')">
                <x-masukan id="uk-nama" name="nama" :value="$galatUbah->any() ? old('nama') : ''" :galat="$galatUbah->first('nama')" maxlength="50" required data-isi="nama" />
            </x-bidang>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <x-tombol varian="hantu" data-dialog-tutup>Batal</x-tombol>
                <x-tombol type="submit" data-memuat="Menyimpan…"><span data-label>Simpan nama</span></x-tombol>
            </div>
        </form>
    </x-dialog>

    @admin
        <x-dialog id="arsip-kategori" judul="Arsipkan kategori?" lebar="sm" :buka="$galatArsip->any()">
            <p class="text-sm leading-relaxed text-sekunder">Kategori <span data-isi="nama" class="font-medium text-utama">{{ $kategoriArsip?->nama }}</span> tidak bisa dipilih lagi untuk judul baru dan hilang dari saringan katalog. Judul lama di dalamnya tetap tercatat.</p>
            <form method="POST" action="{{ $kategoriArsip ? route('staf.kategori.arsip', $kategoriArsip->slug) : route('staf.kategori.index') }}" data-aksi-dinamis data-periksa novalidate class="mt-5 space-y-5">
                @csrf
                <input type="hidden" name="slug" value="{{ $kategoriArsip?->slug }}" data-isi="slug">
                <x-bidang label="Alasan" untuk="ak-alasan" petunjuk="Tercatat di audit atas nama Anda." :galat="$galatArsip->first('alasan')">
                    <textarea id="ak-alasan" name="alasan" rows="2" maxlength="300" required aria-describedby="ak-alasan-petunjuk ak-alasan-galat" @if ($galatArsip->has('alasan')) aria-invalid="true" @endif class="masukan" placeholder="Misalnya digabung ke kategori Sejarah.">{{ $galatArsip->any() ? old('alasan') : '' }}</textarea>
                </x-bidang>
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <x-tombol varian="hantu" data-dialog-tutup>Batal</x-tombol>
                    <x-tombol type="submit" varian="bahaya" data-memuat="Mengarsipkan…"><span data-label>Arsipkan kategori</span></x-tombol>
                </div>
            </form>
        </x-dialog>
    @endadmin
</x-layout.staf>
