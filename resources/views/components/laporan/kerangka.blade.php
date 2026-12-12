@props(['aktif', 'judul', 'ekspor', 'jumlah'])

@php
    $acuan = \App\Support\DataPerpustakaan::hariIni();
@endphp

<x-layout.staf :judul="$judul.' | Laporan'" aktif="laporan">
    <x-kepala-halaman judul="Laporan" :sub="'Data per '.$acuan->translatedFormat('l, j F Y').', '.$acuan->format('H.i').' WIB'">
        <x-slot:aksi>
            @if ($jumlah > 0)
                <x-tombol varian="sekunder" :href="$ekspor" data-tanpa-prefetch>
                    <x-ikon nama="unduh" />
                    Unduh CSV
                </x-tombol>
            @else
                <x-tombol varian="sekunder" disabled aria-describedby="ekspor-kosong">
                    <x-ikon nama="unduh" />
                    Unduh CSV
                </x-tombol>
                <span id="ekspor-kosong" class="sr-only">Tidak ada baris untuk diunduh.</span>
            @endif
        </x-slot:aksi>
    </x-kepala-halaman>

    <nav aria-label="Jenis laporan" class="gulir-x mb-8 flex gap-7 border-b border-garis [--gulir-latar:var(--rp-bg-kanvas)]">
        <x-tab :href="route('staf.laporan.sirkulasi')" :aktif="$aktif === 'sirkulasi'">Sirkulasi</x-tab>
        <x-tab :href="route('staf.laporan.terlambat')" :aktif="$aktif === 'terlambat'">Terlambat</x-tab>
        <x-tab :href="route('staf.laporan.terpopuler')" :aktif="$aktif === 'terpopuler'">Terpopuler</x-tab>
    </nav>

    {{ $slot }}

    <p class="mt-6 max-w-3xl text-xs leading-relaxed text-sekunder">
        Unduhan CSV memuat semua baris laporan ini, setiap data di kolomnya sendiri. Saat membuka di Excel atau Google Sheets, impor kolom nomor anggota dan kode eksemplar sebagai Teks agar angka nol di depannya tetap ada. Setiap unduhan dicatat di audit atas nama akun Anda.
    </p>
</x-layout.staf>
