@php
    $daftarJenis = [
        '' => 'Semua',
        'kebijakan' => 'Kebijakan',
        'akun' => 'Akun staf',
        'blokir' => 'Blokir anggota',
        'kondisi' => 'Kondisi eksemplar',
        'arsip' => 'Arsip',
        'ekspor' => 'Ekspor laporan',
    ];
@endphp

<x-pengaturan.kerangka aktif="audit" judul="Audit">
    <div class="mb-4 space-y-2">
        <nav aria-label="Saring jenis catatan" class="-mx-1 flex flex-wrap gap-1 px-1">
            @foreach ($daftarJenis as $nilai => $label)
                <x-item-subnav :href="route('staf.pengaturan.audit', array_filter(['jenis' => $nilai]))" :aktif="$jenis === $nilai">{{ $label }}</x-item-subnav>
            @endforeach
        </nav>
        <p class="text-xs text-sekunder">Catatan hanya bisa dibaca. Tidak ada yang bisa mengubah atau menghapusnya dari panel.</p>
    </div>

    @if ($catatan->isEmpty())
        <div class="rounded-panel border border-garis bg-permukaan">
            <x-kosong judul="Belum ada catatan untuk jenis ini">
                Tindakan {{ Str::lower($daftarJenis[$jenis] ?? '') }} akan tercatat di sini lengkap dengan waktu, pelaku, dan ringkasannya.
                <x-slot:aksi>
                    <x-tombol varian="sekunder" :href="route('staf.pengaturan.audit')">Lihat semua catatan</x-tombol>
                </x-slot:aksi>
            </x-kosong>
        </div>
    @else
        <div class="gulir-x rounded-panel border border-garis bg-permukaan">
            <table class="tabel">
                <caption class="sr-only">Catatan audit{{ $jenis !== '' ? ' jenis '.Str::lower($daftarJenis[$jenis]) : '' }}, terbaru di atas</caption>
                <thead>
                    <tr>
                        <th scope="col">Waktu</th>
                        <th scope="col">Aktor</th>
                        <th scope="col">Tindakan</th>
                        <th scope="col">Objek</th>
                        <th scope="col">Ringkasan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($catatan as $baris)
                        <tr>
                            <td class="text-[13px] whitespace-nowrap text-sekunder">
                                <time datetime="{{ $baris->waktu->toIso8601String() }}">{{ $baris->waktu->translatedFormat('j M Y') }}<span class="block text-xs text-tersier">{{ $baris->waktu->format('H.i') }} WIB</span></time>
                            </td>
                            <td class="whitespace-nowrap">{{ $baris->aktor }}</td>
                            <td class="min-w-[10rem] font-medium text-utama">{{ $baris->tindakan }}</td>
                            <td class="min-w-[10rem]">{{ $baris->objek }}</td>
                            <td class="min-w-[16rem] text-[13px] leading-relaxed text-sekunder">{{ $baris->ringkasan }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-paginasi :halaman="$catatan" satuan="catatan" class="mt-4" />
    @endif
</x-pengaturan.kerangka>
