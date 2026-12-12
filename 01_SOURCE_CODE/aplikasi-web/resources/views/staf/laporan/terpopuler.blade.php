@php
    $periode = $dari->isSameDay($sampai)
        ? $dari->translatedFormat('j F Y')
        : $dari->translatedFormat('j F Y').' sampai '.$sampai->translatedFormat('j F Y');
    $tertinggi = max(1, (int) $terpopuler->max('jumlah'));
    $ekspor = route('staf.laporan.ekspor', ['jenis' => 'terpopuler', 'dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()]);
@endphp

<x-laporan.kerangka aktif="terpopuler" judul="Judul terpopuler" :ekspor="$ekspor" :jumlah="$terpopuler->count()">
    <x-laporan.periode :dari="$dari" :sampai="$sampai" :galat="$galatRentang" rute="staf.laporan.terpopuler" />

    <x-panel :judul="'Jumlah peminjaman per judul, '.$periode">
        @if ($terpopuler->isEmpty())
            <x-kosong judul="Belum ada peminjaman pada periode ini">
                Pilih rentang lain, misalnya bulan lalu, untuk melihat judul yang paling sering dipinjam.
                <x-slot:aksi>
                    <x-tombol varian="sekunder" :href="route('staf.laporan.terpopuler')">Kembali ke bulan ini</x-tombol>
                </x-slot:aksi>
            </x-kosong>
        @else
            <div class="gulir-x">
                <table class="tabel">
                    <caption class="sr-only">Judul terpopuler, {{ $periode }}, diurutkan dari jumlah peminjaman terbanyak</caption>
                    <thead>
                        <tr>
                            <th scope="col" class="angka w-16">Peringkat</th>
                            <th scope="col">Judul</th>
                            <th scope="col" class="max-md:hidden">Penulis</th>
                            <th scope="col">Jumlah peminjaman</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($terpopuler as $baris)
                            <tr>
                                <td @class(['angka', 'font-semibold text-utama' => $baris->peringkat <= 3, 'text-sekunder' => $baris->peringkat > 3])>{{ $baris->peringkat }}</td>
                                <td class="min-w-[9rem] md:min-w-[13rem]">
                                    <a href="{{ route('staf.koleksi.show', $baris->slug) }}" class="rounded-[2px] font-medium text-utama hover:underline hover:underline-offset-4">{{ $baris->judul }}</a>
                                    @if ($baris->diarsipkan)
                                        <x-status-pil class="ml-1.5">Diarsipkan</x-status-pil>
                                    @endif
                                    <span class="block text-xs text-sekunder md:hidden">{{ $baris->penulis }}</span>
                                </td>
                                <td class="min-w-[10rem] text-sekunder max-md:hidden">{{ $baris->penulis }}</td>
                                <td class="min-w-[7rem] md:min-w-[13rem]">
                                    <span class="flex items-center gap-3">
                                        <span class="w-6 shrink-0 text-right font-semibold text-utama tabular-nums">{{ $baris->jumlah }}</span>
                                        <span class="h-2 flex-1" aria-hidden="true">
                                            <span class="block h-full rounded-r-[4px] bg-grafik-dipinjam" style="width: {{ round($baris->jumlah / $tertinggi * 100, 2) }}%"></span>
                                        </span>
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-panel>
</x-laporan.kerangka>
