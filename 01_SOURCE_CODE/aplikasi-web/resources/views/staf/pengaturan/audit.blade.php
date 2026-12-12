@php
    $daftarJenis = [
        '' => 'Semua',
        'kebijakan' => 'Kebijakan',
        'akun' => 'Akun staf',
        'blokir' => 'Blokir anggota',
        'kondisi' => 'Kondisi eksemplar',
        'arsip' => 'Arsip',
        'ekspor' => 'Ekspor laporan',
        'koleksi' => 'Data koleksi',
        'anggota' => 'Data anggota',
    ];
@endphp

<x-pengaturan.kerangka aktif="audit" judul="Audit">
    <div class="mb-4 space-y-2">
        <nav aria-label="Saring jenis catatan" class="-mx-1 flex flex-wrap gap-1 px-1">
            @foreach ($daftarJenis as $nilai => $label)
                <x-item-subnav :href="route('staf.pengaturan.audit', array_filter([...request()->except('halaman'), 'jenis' => $nilai]))" :aktif="$jenis === $nilai">{{ $label }}</x-item-subnav>
            @endforeach
        </nav>
        <form method="GET" action="{{ route('staf.pengaturan.audit') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <input type="hidden" name="jenis" value="{{ $jenis }}">
            <x-bidang label="Pelaku" untuk="audit-aktor">
                <x-pilihan id="audit-aktor" name="aktor">
                    <option value="">Semua pelaku</option>
                    @foreach ($daftarAktor as $akun)
                        <option value="{{ $akun->id }}" @selected(($filters['aktor'] ?? '') == $akun->id)>{{ $akun->name }}</option>
                    @endforeach
                </x-pilihan>
            </x-bidang>
            <x-bidang label="Tipe atau ID objek" untuk="audit-objek">
                <x-masukan id="audit-objek" name="objek" :value="$filters['objek'] ?? ''" placeholder="Contoh anggota atau 12" />
            </x-bidang>
            <x-bidang label="Dari tanggal" untuk="audit-dari">
                <x-masukan type="date" id="audit-dari" name="dari" :value="$filters['dari'] ?? ''" />
            </x-bidang>
            <x-bidang label="Sampai tanggal" untuk="audit-sampai">
                <x-masukan type="date" id="audit-sampai" name="sampai" :value="$filters['sampai'] ?? ''" />
            </x-bidang>
            <div class="flex items-end gap-2">
                <x-tombol type="submit">Terapkan</x-tombol>
                <x-tombol varian="sekunder" :href="route('staf.pengaturan.audit')">Reset</x-tombol>
            </div>
        </form>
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
            <table class="tabel tabel-tumpuk">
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
                            <td data-label="Waktu" class="text-[13px] whitespace-nowrap text-sekunder">
                                <time datetime="{{ $baris->waktu->toIso8601String() }}">{{ $baris->waktu->translatedFormat('j M Y') }}<span class="block text-xs text-tersier">{{ $baris->waktu->format('H.i') }} WIB</span></time>
                            </td>
                            <td data-label="Aktor" class="whitespace-nowrap max-sm:whitespace-normal">{{ $baris->aktor }}</td>
                            <td class="penuh min-w-[10rem] font-medium text-utama max-sm:order-first">{{ $baris->tindakan }}</td>
                            <td data-label="Objek" class="penuh min-w-[10rem]">{{ $baris->objek }}</td>
                            <td data-label="Ringkasan" class="penuh min-w-[16rem] text-[13px] leading-relaxed text-sekunder">{{ $baris->ringkasan }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-paginasi :halaman="$catatan" satuan="catatan" class="mt-4" />
    @endif
</x-pengaturan.kerangka>
