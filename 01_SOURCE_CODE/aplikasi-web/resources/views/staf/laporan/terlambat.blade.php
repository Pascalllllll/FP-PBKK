<x-laporan.kerangka aktif="terlambat" judul="Pinjaman terlambat" :ekspor="route('staf.laporan.ekspor', ['jenis' => 'terlambat'])" :jumlah="$terlambat->count()">
    <x-panel>
        <x-slot:aksi>
            <p class="text-sekunder">
                @if ($terlambat->isEmpty())
                    Semua pinjaman aktif masih dalam masa pinjam.
                @else
                    <span class="font-medium text-utama">{{ $terlambat->count() }} pinjaman</span> lewat jatuh tempo dan belum dikembalikan, diurutkan dari yang paling lama.
                @endif
            </p>
        </x-slot:aksi>

        @if ($terlambat->isEmpty())
            <x-kosong judul="Tidak ada pinjaman yang terlambat">
                Pinjaman yang lewat jatuh tempo akan muncul di sini, lengkap dengan nomor anggota dan jumlah hari keterlambatan.
            </x-kosong>
        @else
            <div class="gulir-x">
                <table class="tabel tabel-tumpuk">
                    <caption class="sr-only">Pinjaman aktif yang terlambat, diurutkan dari hari terlambat terbanyak</caption>
                    <thead>
                        <tr>
                            <th scope="col">Anggota</th>
                            <th scope="col">Judul dan eksemplar</th>
                            <th scope="col" class="angka">Terlambat</th>
                            <th scope="col"><span class="sr-only">Tindakan</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($terlambat as $pinjaman)
                            <tr>
                                <td class="penuh min-w-[9rem]">
                                    <a href="{{ route('staf.anggota.show', $pinjaman->nomor_anggota) }}" class="rounded-[2px] font-medium text-utama hover:underline hover:underline-offset-4">{{ $pinjaman->nama_anggota }}</a>
                                    <span class="block text-xs text-tersier tabular-nums">{{ $pinjaman->nomor_anggota }}</span>
                                </td>
                                <td data-label="Judul dan eksemplar" class="min-w-[10rem]">
                                    <a href="{{ route('staf.koleksi.show', $pinjaman->slug) }}" class="rounded-[2px] text-utama hover:underline hover:underline-offset-4">{{ $pinjaman->judul }}</a>
                                    <span class="block text-xs text-tersier tabular-nums">{{ $pinjaman->kode }}</span>
                                </td>
                                <td data-label="Terlambat" class="angka whitespace-nowrap max-sm:whitespace-normal">
                                    <span class="font-semibold text-status-bahaya">{{ $pinjaman->terlambat }} hari</span>
                                    <span class="block text-xs text-tersier">jatuh tempo {{ $pinjaman->jatuh_tempo->translatedFormat('j M Y') }}</span>
                                </td>
                                <td class="penuh text-right whitespace-nowrap max-sm:-ml-3">
                                    <x-tombol varian="hantu" ukuran="sm" :href="route('staf.pengembalian', ['eksemplar' => $pinjaman->kode])">Catat pengembalian<span class="sr-only"> {{ $pinjaman->kode }}</span></x-tombol>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-panel>
</x-laporan.kerangka>
