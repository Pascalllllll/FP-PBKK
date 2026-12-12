@php
    $galatTambah = $errors->tambahStaf;
    $galatSandi = $errors->resetSandi;
    $akunSandi = old('nama_pengguna');
    $akunSaya = request()->user()?->nama_pengguna;
@endphp

<x-pengaturan.kerangka aktif="staf" judul="Akun staf">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
        <p class="max-w-2xl text-sm text-sekunder">Petugas mengurus sirkulasi, koleksi, dan anggota. Admin juga bisa mengarsipkan data, mengubah kebijakan, dan mengelola akun. Akun nonaktif tidak bisa masuk.</p>
        <x-tombol data-dialog-buka="tambah-staf">
            <x-ikon nama="tambah" />
            Tambah akun
        </x-tombol>
    </div>

    <div class="gulir-x rounded-panel border border-garis bg-permukaan">
        <table class="tabel">
            <caption class="sr-only">Akun staf perpustakaan</caption>
            <thead>
                <tr>
                    <th scope="col">Nama</th>
                    <th scope="col">Peran</th>
                    <th scope="col">Status</th>
                    <th scope="col">Terakhir masuk</th>
                    <th scope="col"><span class="sr-only">Tindakan</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($daftarAkun as $akun)
                    @php
                        $adminTerakhir = $akun->aktif && $akun->peran === 'Admin' && $adminAktif <= 1;
                    @endphp
                    <tr>
                        <td class="min-w-[12rem]">
                            <span class="font-medium text-utama">{{ $akun->nama }}</span>
                            @if ($akun->nama_pengguna === $akunSaya)
                                <span class="text-xs text-sekunder">(Anda)</span>
                            @endif
                            <span class="block text-xs text-tersier">{{ $akun->nama_pengguna }}</span>
                        </td>
                        <td>{{ $akun->peran }}</td>
                        <td>
                            @if ($akun->aktif)
                                <x-status-pil nada="emas">Aktif</x-status-pil>
                            @else
                                <x-status-pil>Nonaktif</x-status-pil>
                            @endif
                        </td>
                        <td class="text-[13px] whitespace-nowrap text-sekunder">{{ $akun->terakhir_masuk?->translatedFormat('j M Y, H.i') ?? 'Belum pernah masuk' }}</td>
                        <td class="text-right whitespace-nowrap">
                            <x-tombol varian="hantu" ukuran="sm" data-dialog-buka="reset-sandi" :data-isi-nama="$akun->nama" :data-isi-pengguna="$akun->nama_pengguna" :data-aksi="route('staf.pengaturan.staf.sandi', $akun->nama_pengguna)">Reset kata sandi<span class="sr-only"> {{ $akun->nama }}</span></x-tombol>
                            @if ($adminTerakhir)
                                <span class="ml-2 inline-block text-xs text-sekunder">Admin aktif terakhir</span>
                            @elseif ($akun->aktif)
                                <x-tombol varian="hantu" ukuran="sm" data-dialog-buka="nonaktifkan-akun" :data-isi-nama="$akun->nama" :data-aksi="route('staf.pengaturan.staf.status', $akun->nama_pengguna)">Nonaktifkan<span class="sr-only"> {{ $akun->nama }}</span></x-tombol>
                            @else
                                <form method="POST" action="{{ route('staf.pengaturan.staf.status', $akun->nama_pengguna) }}" class="inline">
                                    @csrf
                                    <x-tombol type="submit" varian="hantu" ukuran="sm" data-memuat="Mengaktifkan…"><span data-label>Aktifkan</span><span class="sr-only"> {{ $akun->nama }}</span></x-tombol>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-paginasi :halaman="$daftarAkun" satuan="akun" class="mt-4" />

    <p class="mt-4 max-w-2xl text-xs leading-relaxed text-sekunder">Admin aktif terakhir tidak bisa dinonaktifkan. Buat atau aktifkan admin lain dulu agar panel ini tetap bisa dikelola.</p>

    <x-dialog id="tambah-staf" judul="Tambah akun staf" deskripsi="Pemilik akun mengganti kata sandi sementara setelah masuk pertama kali." :buka="$galatTambah->any()">
        <form method="POST" action="{{ route('staf.pengaturan.staf.simpan') }}" data-periksa novalidate class="space-y-5">
            @csrf
            <x-bidang label="Nama lengkap" untuk="ts-nama" :galat="$galatTambah->first('nama')">
                <x-masukan id="ts-nama" name="nama" :value="$galatTambah->any() ? old('nama') : ''" :galat="$galatTambah->first('nama')" maxlength="120" autocomplete="off" required />
            </x-bidang>
            <x-bidang label="Nama pengguna" untuk="ts-pengguna" petunjuk="Huruf kecil, angka, titik, atau garis bawah. Contoh: budi.santoso" :galat="$galatTambah->first('nama_pengguna')">
                <x-masukan id="ts-pengguna" name="nama_pengguna" :value="$galatTambah->any() ? old('nama_pengguna') : ''" :galat="$galatTambah->first('nama_pengguna')" maxlength="40" autocomplete="off" autocapitalize="none" spellcheck="false" required pattern="[a-z0-9._]+" data-pesan-pola="Pakai huruf kecil, angka, titik, atau garis bawah." aria-describedby="ts-pengguna-petunjuk" />
            </x-bidang>
            <x-opsi-segmen name="peran" label="Peran" :opsi="['Petugas' => 'Petugas', 'Admin' => 'Admin']" :nilai="$galatTambah->any() ? old('peran', 'Petugas') : 'Petugas'" :galat="$galatTambah->first('peran')" wajib />
            <x-bidang label="Kata sandi sementara" untuk="ts-sandi" petunjuk="Minimal 8 karakter. Sampaikan langsung ke pemilik akun." :galat="$galatTambah->first('kata_sandi')">
                <div class="relative">
                    <x-masukan type="password" id="ts-sandi" name="kata_sandi" :galat="$galatTambah->first('kata_sandi')" minlength="8" autocomplete="new-password" required aria-describedby="ts-sandi-petunjuk" class="pr-12" />
                    <button type="button" data-tampil-sandi="ts-sandi" aria-pressed="false" aria-label="Tampilkan kata sandi" class="absolute top-1/2 right-1 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-[5px] text-tersier hover:bg-lembut hover:text-utama pointer-coarse:size-10">
                        <span data-ikon-tampil><x-ikon nama="mata" class="size-[18px]" /></span>
                        <span data-ikon-sembunyi hidden><x-ikon nama="mata-tutup" class="size-[18px]" /></span>
                    </button>
                </div>
            </x-bidang>
            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-garis-lembut pt-5">
                <x-tombol varian="hantu" data-dialog-tutup>Batal</x-tombol>
                <x-tombol type="submit" data-memuat="Menyimpan…"><span data-label>Buat akun</span></x-tombol>
            </div>
        </form>
    </x-dialog>

    <x-dialog id="reset-sandi" judul="Reset kata sandi" lebar="sm" :buka="$galatSandi->any()">
        <p class="text-sm leading-relaxed text-sekunder">Kata sandi lama <span data-isi="nama" class="font-medium text-utama">{{ $akunSandi ? \App\Support\DataPerpustakaan::akun($akunSandi)?->nama : '' }}</span> langsung tidak berlaku dan sesinya diakhiri.</p>
        <form method="POST" action="{{ $akunSandi ? route('staf.pengaturan.staf.sandi', $akunSandi) : route('staf.pengaturan.staf') }}" data-aksi-dinamis data-periksa novalidate class="mt-5 space-y-5">
            @csrf
            <input type="hidden" name="nama_pengguna" value="{{ $akunSandi }}" data-isi="pengguna">
            <x-bidang label="Kata sandi sementara" untuk="rs-sandi" petunjuk="Minimal 8 karakter." :galat="$galatSandi->first('kata_sandi')">
                <div class="relative">
                    <x-masukan type="password" id="rs-sandi" name="kata_sandi" :galat="$galatSandi->first('kata_sandi')" minlength="8" autocomplete="new-password" required aria-describedby="rs-sandi-petunjuk" class="pr-12" />
                    <button type="button" data-tampil-sandi="rs-sandi" aria-pressed="false" aria-label="Tampilkan kata sandi" class="absolute top-1/2 right-1 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-[5px] text-tersier hover:bg-lembut hover:text-utama pointer-coarse:size-10">
                        <span data-ikon-tampil><x-ikon nama="mata" class="size-[18px]" /></span>
                        <span data-ikon-sembunyi hidden><x-ikon nama="mata-tutup" class="size-[18px]" /></span>
                    </button>
                </div>
            </x-bidang>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <x-tombol varian="hantu" data-dialog-tutup>Batal</x-tombol>
                <x-tombol type="submit" data-memuat="Menyimpan…"><span data-label>Simpan kata sandi</span></x-tombol>
            </div>
        </form>
    </x-dialog>

    <x-dialog id="nonaktifkan-akun" judul="Nonaktifkan akun?" lebar="sm">
        <p class="text-sm leading-relaxed text-sekunder">Akun <span data-isi="nama" class="font-medium text-utama"></span> tidak bisa masuk lagi dan sesinya langsung berakhir. Riwayat transaksi yang dilayaninya tetap tersimpan.</p>
        <form method="POST" action="{{ route('staf.pengaturan.staf') }}" data-aksi-dinamis class="mt-6 flex flex-wrap items-center justify-end gap-2">
            @csrf
            <x-tombol varian="hantu" data-dialog-tutup>Batal</x-tombol>
            <x-tombol type="submit" varian="bahaya" data-memuat="Menonaktifkan…"><span data-label>Nonaktifkan akun</span></x-tombol>
        </form>
    </x-dialog>
</x-pengaturan.kerangka>
