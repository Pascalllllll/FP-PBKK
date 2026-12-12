@php
    $galatUbah = $errors->ubahAnggota;
    $galatBlokir = $errors->blokir;
    $galatBuka = $errors->bukaBlokir;
    $galatArsip = $errors->arsipAnggota;
    $diarsipkan = $anggota->status === 'diarsipkan';
    $diblokir = $anggota->status === 'diblokir';
    $riwayatUrut = $anggota->riwayat->sortByDesc(fn ($pinjaman) => $pinjaman->dipinjam->timestamp)->values();
    $riwayatAwal = $riwayatUrut->take(10);
    $riwayatLain = $riwayatUrut->slice(10);
    $isian = fn (string $kolom) => $galatUbah->any() ? old($kolom) : $anggota->{$kolom};
    $hariIni = \App\Support\DataPerpustakaan::hariIni();
@endphp

<x-layout.staf :judul="$anggota->nama.' | Anggota'" aktif="anggota">
    <x-kepala-halaman :judul="$anggota->nama" :sub="'Nomor anggota '.$anggota->nomor" :kembali="route('staf.anggota.index')" label-kembali="Semua anggota">
        <x-slot:lencana>
            <x-status-anggota :status="$anggota->status" />
        </x-slot:lencana>
        @unless ($diarsipkan)
            <x-slot:aksi>
                <x-tombol :href="route('staf.peminjaman', ['anggota' => $anggota->nomor])">Pinjamkan buku</x-tombol>
                <x-tombol varian="sekunder" data-dialog-buka="ubah-anggota">Ubah data</x-tombol>
                @if ($diblokir)
                    <x-tombol varian="sekunder" data-dialog-buka="buka-blokir">Buka blokir</x-tombol>
                @else
                    <x-tombol varian="bahaya" data-dialog-buka="blokir-anggota">Blokir</x-tombol>
                @endif
            </x-slot:aksi>
        @endunless
    </x-kepala-halaman>

    @if ($diarsipkan)
        <x-pemberitahuan nada="info" :judul="'Diarsipkan pada '.$anggota->diarsipkan_pada->translatedFormat('j F Y').'.'" class="mb-6">
            {{ $anggota->alasan_arsip ? $anggota->alasan_arsip.' ' : '' }}Anggota ini tidak bisa meminjam lagi. Riwayat pinjamannya tetap tersimpan.
        </x-pemberitahuan>
    @elseif ($diblokir)
        <x-pemberitahuan nada="bahaya" :judul="'Diblokir sejak '.$anggota->diblokir_pada->translatedFormat('j F Y').' oleh '.$anggota->diblokir_oleh.'.'" class="mb-6">
            {{ $anggota->alasan_blokir }} Peminjaman baru ditolak sampai blokir dibuka. Pengembalian tetap bisa dicatat.
        </x-pemberitahuan>
    @elseif ($anggota->status === 'kedaluwarsa')
        <x-pemberitahuan nada="info" :judul="'Keanggotaan berakhir '.$anggota->berlaku_sampai->translatedFormat('j F Y').'.'" class="mb-6">
            Perpanjang masa berlaku lewat Ubah data agar anggota bisa meminjam lagi.
        </x-pemberitahuan>
    @endif

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_19rem]">
        <div class="min-w-0 space-y-6">
            <x-panel judul="Pinjaman aktif">
                <x-slot:aksi>
                    <span class="text-sekunder tabular-nums">{{ $anggota->pinjaman_aktif->count() }} dari {{ $kebijakan->batas_pinjaman }}</span>
                </x-slot:aksi>

                @if ($anggota->pinjaman_aktif->isEmpty())
                    <p class="px-5 py-6 text-sm text-sekunder">Tidak ada buku yang sedang dipinjam{{ $diarsipkan ? '.' : '. Anggota ini bisa meminjam sampai '.$kebijakan->batas_pinjaman.' eksemplar sekaligus.' }}</p>
                @else
                    <ul class="divide-y divide-garis-lembut">
                        @foreach ($anggota->pinjaman_aktif as $pinjaman)
                            <li class="grid gap-x-5 gap-y-2.5 px-5 py-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center">
                                <div class="min-w-0">
                                    <a href="{{ route('staf.koleksi.show', $pinjaman->slug) }}" class="area-sentuh rounded-[2px] text-sm font-medium text-utama hover:underline hover:underline-offset-4">{{ $pinjaman->judul }}</a>
                                    <p class="mt-0.5 text-[13px] text-sekunder">{{ $pinjaman->kode }}, dipinjam {{ $pinjaman->dipinjam->translatedFormat('j M') }}, jatuh tempo {{ $pinjaman->jatuh_tempo->translatedFormat('l, j M') }}</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-3 sm:justify-end">
                                    <x-keterangan-pinjaman :pinjaman="$pinjaman" bentuk="pil" />
                                    <x-tombol varian="sekunder" ukuran="sm" :href="route('staf.pengembalian', ['eksemplar' => $pinjaman->kode])">Catat pengembalian</x-tombol>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>

            <x-panel judul="Riwayat peminjaman">
                <x-slot:aksi>
                    <span class="text-sekunder">{{ $anggota->total_pinjaman }} pinjaman, {{ $anggota->pernah_terlambat }} terlambat</span>
                </x-slot:aksi>

                @if ($riwayatUrut->isEmpty())
                    <p class="px-5 py-6 text-sm text-sekunder">Belum pernah meminjam. Setiap transaksi akan tercatat di sini beserta petugas yang melayani.</p>
                @else
                    <div class="gulir-x">
                        <table class="tabel tabel-tumpuk">
                            <caption class="sr-only">Riwayat peminjaman {{ $anggota->nama }}, terbaru di atas</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Judul</th>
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
                                                <td class="penuh min-w-[10rem]">
                                                    <a href="{{ route('staf.koleksi.show', $pinjaman->slug) }}" class="rounded-[2px] text-utama hover:underline hover:underline-offset-4">{{ $pinjaman->judul }}</a>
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
                                <span class="group-aria-expanded:hidden">Tampilkan {{ $riwayatLain->count() }} pinjaman sebelumnya</span>
                                <span class="hidden group-aria-expanded:inline">Sembunyikan pinjaman sebelumnya</span>
                                <x-ikon nama="bawah" class="size-4 transition-transform duration-200 group-aria-expanded:rotate-180" />
                            </button>
                        </div>
                    @endif
                @endif
            </x-panel>
        </div>

        <aside class="min-w-0">
            <x-panel judul="Data anggota">
                <dl class="divide-y divide-garis-lembut px-5 py-2">
                    <x-data-baris label="Nomor anggota"><span class="tabular-nums">{{ $anggota->nomor }}</span></x-data-baris>
                    <x-data-baris label="Email">
                        @if ($anggota->email)
                            {{ Str::before($anggota->email, '@') }}@<wbr>{{ Str::after($anggota->email, '@') }}
                        @else
                            Belum diisi
                        @endif
                    </x-data-baris>
                    <x-data-baris label="Telepon">{{ $anggota->telepon ?? 'Belum diisi' }}</x-data-baris>
                    <x-data-baris label="Terdaftar">{{ $anggota->terdaftar->translatedFormat('j F Y') }}</x-data-baris>
                    <x-data-baris label="Berlaku sampai">
                        <span @class(['font-medium text-status-bahaya' => $anggota->status === 'kedaluwarsa'])>{{ $anggota->berlaku_sampai->translatedFormat('j F Y') }}</span>
                    </x-data-baris>
                </dl>
                @admin
                    @unless ($diarsipkan)
                        <div class="border-t border-garis-lembut px-5 py-4">
                            @if ($anggota->pinjaman_aktif->isEmpty())
                                <x-tombol varian="sekunder" ukuran="sm" data-dialog-buka="arsip-anggota">Arsipkan anggota</x-tombol>
                            @else
                                <p class="text-xs leading-relaxed text-sekunder">Anggota bisa diarsipkan setelah {{ $anggota->pinjaman_aktif->count() }} pinjaman aktifnya dikembalikan.</p>
                            @endif
                        </div>
                    @endunless
                @endadmin
            </x-panel>
        </aside>
    </div>

    @unless ($diarsipkan)
        <x-dialog id="ubah-anggota" judul="Ubah data anggota" :deskripsi="'Nomor anggota '.$anggota->nomor.' tidak bisa diubah.'" :buka="$galatUbah->any()">
            <form method="POST" action="{{ route('staf.anggota.ubah', $anggota->nomor) }}" data-periksa novalidate class="space-y-5">
                @csrf
                @method('PUT')
                <x-bidang label="Nama lengkap" untuk="ua-nama" :galat="$galatUbah->first('nama')">
                    <x-masukan id="ua-nama" name="nama" :value="$isian('nama')" :galat="$galatUbah->first('nama')" maxlength="120" autocomplete="off" required />
                </x-bidang>
                <x-bidang label="Berlaku sampai" untuk="ua-berlaku" petunjuk="Memperpanjang tanggal ini mengembalikan status Kedaluwarsa menjadi Aktif." :galat="$galatUbah->first('berlaku_sampai')">
                    <x-masukan id="ua-berlaku" name="berlaku_sampai" type="date" :value="$galatUbah->any() ? old('berlaku_sampai') : $anggota->berlaku_sampai->toDateString()" :galat="$galatUbah->first('berlaku_sampai')" required aria-describedby="ua-berlaku-petunjuk" class="sm:max-w-[13rem]" />
                </x-bidang>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-bidang label="Email" untuk="ua-email" catatan="opsional" :galat="$galatUbah->first('email')">
                        <x-masukan id="ua-email" name="email" type="email" :value="$isian('email')" :galat="$galatUbah->first('email')" maxlength="120" autocomplete="off" />
                    </x-bidang>
                    <x-bidang label="Telepon" untuk="ua-telepon" catatan="opsional" :galat="$galatUbah->first('telepon')">
                        <x-masukan id="ua-telepon" name="telepon" type="tel" :value="$isian('telepon')" :galat="$galatUbah->first('telepon')" maxlength="20" autocomplete="off" pattern="[0-9+\s\-]+" data-pesan-pola="Pakai angka, spasi, tanda tambah, atau tanda hubung." />
                    </x-bidang>
                </div>
                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-garis-lembut pt-5">
                    <x-tombol varian="hantu" data-dialog-tutup>Batal</x-tombol>
                    <x-tombol type="submit" data-memuat="Menyimpan…"><span data-label>Simpan perubahan</span></x-tombol>
                </div>
            </form>
        </x-dialog>

        @if ($diblokir)
            <x-dialog id="buka-blokir" judul="Buka blokir?" :deskripsi="'Status '.$anggota->nama.' dihitung ulang dari masa berlaku dan pinjaman terlambat.'" lebar="sm" :buka="$galatBuka->any()">
                <form method="POST" action="{{ route('staf.anggota.blokir', $anggota->nomor) }}" data-periksa novalidate class="space-y-5">
                    @csrf
                    @method('PATCH')
                    <x-bidang label="Alasan" untuk="bb-alasan" petunjuk="Tercatat di audit atas nama Anda." :galat="$galatBuka->first('alasan')">
                        <textarea id="bb-alasan" name="alasan" rows="3" maxlength="300" required aria-describedby="bb-alasan-petunjuk bb-alasan-galat" @if ($galatBuka->has('alasan')) aria-invalid="true" @endif class="masukan" placeholder="Misalnya buku yang rusak sudah diganti.">{{ $galatBuka->any() ? old('alasan') : '' }}</textarea>
                    </x-bidang>
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <x-tombol varian="hantu" data-dialog-tutup>Batal</x-tombol>
                        <x-tombol type="submit" data-memuat="Menyimpan…"><span data-label>Buka blokir</span></x-tombol>
                    </div>
                </form>
            </x-dialog>
        @else
            <x-dialog id="blokir-anggota" judul="Blokir anggota?" :deskripsi="$anggota->nama.' tidak bisa meminjam sampai blokir dibuka. Pengembalian tetap bisa dicatat.'" lebar="sm" :buka="$galatBlokir->any()">
                <form method="POST" action="{{ route('staf.anggota.blokir', $anggota->nomor) }}" data-periksa novalidate class="space-y-5">
                    @csrf
                    @method('PATCH')
                    <x-bidang label="Alasan" untuk="bl-alasan" petunjuk="Tampil di halaman anggota dan tercatat di audit atas nama Anda." :galat="$galatBlokir->first('alasan')">
                        <textarea id="bl-alasan" name="alasan" rows="3" maxlength="300" required aria-describedby="bl-alasan-petunjuk bl-alasan-galat" @if ($galatBlokir->has('alasan')) aria-invalid="true" @endif class="masukan" placeholder="Misalnya buku dikembalikan rusak dan belum diganti.">{{ $galatBlokir->any() ? old('alasan') : '' }}</textarea>
                    </x-bidang>
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <x-tombol varian="hantu" data-dialog-tutup>Batal</x-tombol>
                        <x-tombol type="submit" varian="bahaya" data-memuat="Menyimpan…"><span data-label>Blokir anggota</span></x-tombol>
                    </div>
                </form>
            </x-dialog>
        @endif

        @admin
            @if ($anggota->pinjaman_aktif->isEmpty())
                <x-dialog id="arsip-anggota" judul="Arsipkan anggota?" :deskripsi="$anggota->nama.' tidak bisa meminjam lagi dan hilang dari daftar utama. Riwayatnya tetap tersimpan.'" lebar="sm" :buka="$galatArsip->any()">
                    <form method="POST" action="{{ route('staf.anggota.arsip', $anggota->nomor) }}" data-periksa novalidate class="space-y-5">
                        @csrf
                        <x-bidang label="Alasan" untuk="aa-alasan" petunjuk="Tercatat di audit atas nama Anda." :galat="$galatArsip->first('alasan')">
                            <textarea id="aa-alasan" name="alasan" rows="2" maxlength="300" required aria-describedby="aa-alasan-petunjuk aa-alasan-galat" @if ($galatArsip->has('alasan')) aria-invalid="true" @endif class="masukan" placeholder="Misalnya lulus dan tidak memperpanjang.">{{ $galatArsip->any() ? old('alasan') : '' }}</textarea>
                        </x-bidang>
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <x-tombol varian="hantu" data-dialog-tutup>Batal</x-tombol>
                            <x-tombol type="submit" varian="bahaya" data-memuat="Mengarsipkan…"><span data-label>Arsipkan anggota</span></x-tombol>
                        </div>
                    </form>
                </x-dialog>
            @endif
        @endadmin
    @endunless
</x-layout.staf>
