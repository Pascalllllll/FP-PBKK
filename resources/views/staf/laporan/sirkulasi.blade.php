@php
    $total = [
        'dipinjam' => $rekap->sum('dipinjam'),
        'kembali' => $rekap->sum('kembali'),
        'terlambat' => $rekap->sum('terlambat'),
    ];
    $seri = ['dipinjam' => ['Dipinjam', 'bg-grafik-dipinjam'], 'kembali' => ['Kembali', 'bg-grafik-kembali']];
    $titik = $grafik->values();
    $jumlahSlot = $titik->count();
    $puncakData = max(1, (int) $titik->max('dipinjam'), (int) $titik->max('kembali'));
    $langkah = collect([1, 2, 5, 10, 20, 50, 100, 200, 500])->first(fn ($nilai) => $puncakData / $nilai <= 4) ?? 1000;
    $puncak = (int) (ceil($puncakData / $langkah) * $langkah);
    $garis = range(0, $puncak, $langkah);
    $persen = fn ($nilai) => round($nilai / $puncak * 100, 2);
    $jarak = $jumlahSlot <= 14 ? 1 : ($mingguan ? (int) ceil($jumlahSlot / 10) : 7);
    $periode = $dari->isSameDay($sampai)
        ? $dari->translatedFormat('j F Y')
        : $dari->translatedFormat('j F Y').' sampai '.$sampai->translatedFormat('j F Y');
    $ekspor = route('staf.laporan.ekspor', ['jenis' => 'sirkulasi', 'dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()]);
    $angka = 'text-[1.75rem] leading-none font-semibold text-utama';
@endphp

<x-laporan.kerangka aktif="sirkulasi" judul="Sirkulasi harian" :ekspor="$ekspor" :jumlah="$rekap->count()">
    <x-laporan.periode :dari="$dari" :sampai="$sampai" :galat="$galatRentang" rute="staf.laporan.sirkulasi" />

    <dl class="mb-6 grid gap-px overflow-hidden rounded-panel border border-garis bg-garis-lembut sm:grid-cols-3">
        <div class="flex flex-col-reverse gap-1.5 bg-permukaan px-5 py-4">
            <dt class="flex items-center gap-2 text-[13px] text-sekunder"><span class="size-2.5 rounded-[2px] bg-grafik-dipinjam" aria-hidden="true"></span>eksemplar dipinjam</dt>
            <dd class="{{ $angka }}">{{ $total['dipinjam'] }}</dd>
        </div>
        <div class="flex flex-col-reverse gap-1.5 bg-permukaan px-5 py-4">
            <dt class="flex items-center gap-2 text-[13px] text-sekunder"><span class="size-2.5 rounded-[2px] bg-grafik-kembali" aria-hidden="true"></span>eksemplar kembali</dt>
            <dd class="{{ $angka }}">{{ $total['kembali'] }}</dd>
        </div>
        <div class="flex flex-col-reverse gap-1.5 bg-permukaan px-5 py-4">
            <dt class="text-[13px] text-sekunder">pengembalian terlambat <span class="text-tersier">dari {{ $total['kembali'] }}</span></dt>
            <dd @class([$angka, 'text-status-bahaya' => $total['terlambat'] > 0])>{{ $total['terlambat'] }}</dd>
        </div>
    </dl>

    <section data-grafik aria-labelledby="judul-grafik" class="group/grafik rounded-panel border border-garis bg-permukaan shadow-panel">
        <header class="flex flex-wrap items-start justify-between gap-x-6 gap-y-3 border-b border-garis-lembut px-5 py-4">
            <div class="min-w-0">
                <h2 id="judul-grafik" class="text-sm font-semibold text-utama">Eksemplar dipinjam dan kembali per {{ $mingguan ? 'minggu' : 'hari' }}</h2>
                <p class="mt-0.5 text-[13px] text-sekunder">{{ $periode }}.{{ $mingguan ? ' Rentang lebih dari dua bulan diringkas per minggu.' : '' }}</p>
            </div>
            <div role="group" aria-label="Seri yang ditampilkan" class="flex flex-wrap gap-2">
                @foreach ($seri as $kunci => [$label, $warna])
                    <button type="button" data-seri-tombol="{{ $kunci }}" aria-pressed="true" class="group/tombol inline-flex h-8 items-center gap-2 rounded-kontrol border border-garis px-2.5 text-[13px] text-utama transition-colors duration-150 hover:bg-lembut aria-[pressed=false]:text-tersier pointer-coarse:h-11">
                        <span class="size-2.5 rounded-[2px] {{ $warna }} transition-opacity duration-150 group-aria-[pressed=false]/tombol:opacity-25" aria-hidden="true"></span>
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </header>

        @if ($total['dipinjam'] + $total['kembali'] === 0)
            <p class="px-5 py-10 text-sm text-sekunder">Tidak ada peminjaman atau pengembalian pada {{ $periode }}. Pilih rentang lain untuk melihat grafiknya.</p>
        @else
            <div class="grid grid-cols-[auto_minmax(0,1fr)] gap-x-3 px-5 pt-8 pb-4">
                <div class="relative h-56 min-w-4" aria-hidden="true">
                    @foreach ($garis as $nilai)
                        <span class="absolute right-0 translate-y-1/2 text-[11px] leading-none text-tersier tabular-nums" style="bottom: {{ $persen($nilai) }}%">{{ $nilai }}</span>
                    @endforeach
                </div>

                <div class="relative h-56">
                    @foreach ($garis as $nilai)
                        <span class="absolute inset-x-0 h-px bg-grafik-kisi" style="bottom: {{ $persen($nilai) }}%" aria-hidden="true"></span>
                    @endforeach
                    <ol class="relative flex h-full" aria-label="Grafik per {{ $mingguan ? 'minggu' : 'tanggal' }}. Pakai panah kiri dan kanan untuk berpindah.">
                        @foreach ($titik as $urutan => $baris)
                            @php
                                $labelTanggal = $mingguan ? 'Minggu mulai '.$baris->tanggal->translatedFormat('j M') : $baris->tanggal->translatedFormat('l, j M');
                                $posisi = $urutan < $jumlahSlot * 0.2 ? 'left-0' : ($urutan >= $jumlahSlot * 0.8 ? 'right-0' : 'left-1/2 -translate-x-1/2');
                                $tunda = round($urutan * min(1, 14 / max(1, $jumlahSlot)), 2);
                            @endphp
                            <li data-slot tabindex="{{ $urutan === 0 ? 0 : -1 }}" class="group/slot relative flex h-full min-w-0 flex-1 items-end justify-center gap-[2px] rounded-t-[3px] px-px transition-colors duration-100 hover:bg-lembut/70 focus-visible:bg-lembut/70">
                                <span class="sr-only">{{ $labelTanggal }}: {{ $baris->dipinjam }} dipinjam, {{ $baris->kembali }} kembali.</span>
                                @foreach ($seri as $kunci => [$label, $warna])
                                    <span class="batang w-full max-w-6 rounded-t-[4px] {{ $warna }} {{ $kunci === 'dipinjam' ? 'group-data-[sembunyi-dipinjam]/grafik:hidden' : 'group-data-[sembunyi-kembali]/grafik:hidden' }}" style="height: {{ $persen($baris->{$kunci}) }}%; --urutan: {{ $tunda }}" aria-hidden="true"></span>
                                @endforeach
                                <span class="pointer-events-none absolute z-10 mb-2 hidden w-max min-w-36 rounded-kontrol border border-garis bg-permukaan px-3 py-2 shadow-dialog group-hover/slot:block group-focus-visible/slot:block {{ $posisi }}" style="bottom: calc({{ $persen(max($baris->dipinjam, $baris->kembali)) }}% + 0.25rem)" aria-hidden="true">
                                    <span class="block text-xs text-sekunder">{{ $labelTanggal }}</span>
                                    @foreach ($seri as $kunci => [$label, $warna])
                                        <span class="mt-1 flex items-center gap-2 text-[13px] {{ $kunci === 'dipinjam' ? 'group-data-[sembunyi-dipinjam]/grafik:hidden' : 'group-data-[sembunyi-kembali]/grafik:hidden' }}">
                                            <span class="h-0.5 w-3 rounded-full {{ $warna }}"></span>
                                            <span class="font-semibold text-utama tabular-nums">{{ $baris->{$kunci} }}</span>
                                            <span class="text-sekunder">{{ Str::lower($label) }}</span>
                                        </span>
                                    @endforeach
                                </span>
                            </li>
                        @endforeach
                    </ol>
                </div>

                <span aria-hidden="true"></span>
                <ol class="mt-2 flex" aria-hidden="true">
                    @foreach ($titik as $urutan => $baris)
                        @php
                            $awalBulan = $urutan === 0 || ! $baris->tanggal->isSameMonth($titik[$urutan - 1]->tanggal);
                            $sembunyiKecil = $jarak > 1 ? $urutan % ($jarak * 2) !== 0 : ($jumlahSlot > 8 && $urutan % 2 === 1);
                        @endphp
                        <li class="relative h-4 min-w-0 flex-1">
                            @if ($urutan % $jarak === 0)
                                <span @class(['absolute top-0 left-1/2 -translate-x-1/2 text-[11px] leading-4 whitespace-nowrap text-tersier', 'max-sm:hidden' => $sembunyiKecil])>{{ $jarak === 1 && ! $awalBulan ? $baris->tanggal->format('j') : $baris->tanggal->translatedFormat('j M') }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif
    </section>

    <x-panel judul="Rekap per tanggal" class="mt-6">
        <x-slot:aksi>
            <span class="text-sekunder">{{ $rekap->count() }} hari</span>
        </x-slot:aksi>
        <div class="gulir-x">
            <table class="tabel">
                <caption class="sr-only">Rekap sirkulasi per tanggal, {{ $periode }}</caption>
                <thead>
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col" class="angka">Eksemplar dipinjam</th>
                        <th scope="col" class="angka">Eksemplar kembali</th>
                        <th scope="col" class="angka">Pengembalian terlambat</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rekap as $baris)
                        <tr @class(['text-tersier' => $baris->dipinjam + $baris->kembali === 0])>
                            <td class="whitespace-nowrap">{{ $baris->tanggal->translatedFormat('l, j M Y') }}</td>
                            <td class="angka">{{ $baris->dipinjam }}</td>
                            <td class="angka">{{ $baris->kembali }}</td>
                            <td @class(['angka', 'font-medium text-status-bahaya' => $baris->terlambat > 0])>{{ $baris->terlambat }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td>Total</td>
                        <td class="angka">{{ $total['dipinjam'] }}</td>
                        <td class="angka">{{ $total['kembali'] }}</td>
                        <td class="angka">{{ $total['terlambat'] }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-panel>
</x-laporan.kerangka>
