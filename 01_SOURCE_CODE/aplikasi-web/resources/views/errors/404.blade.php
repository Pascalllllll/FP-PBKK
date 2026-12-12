@php
    $staf = request()->is('staf', 'staf/*');
@endphp

<x-layout.galat kode="404" judul="Halaman ini tidak ada di rak">
    <x-slot:ilustrasi>
        <x-punggung-buku ukuran="lg" :tersedia="4" :hilang="1" />
    </x-slot:ilustrasi>

    @if ($staf)
        <p>Alamatnya mungkin salah ketik, atau data yang dicari sudah diarsipkan. Cari lagi lewat daftar koleksi atau daftar anggota.</p>
    @else
        <p>Alamatnya mungkin salah ketik, atau judul ini sudah tidak dipajang di katalog. Cari judulnya lewat kotak pencarian katalog.</p>
    @endif

    <x-slot:aksi>
        @if ($staf)
            <x-tombol :href="route('staf.dashboard')">Ke dashboard</x-tombol>
            <x-tombol varian="sekunder" :href="route('staf.koleksi.index')">Buka koleksi</x-tombol>
        @else
            <x-tombol :href="route('katalog.index')">Cari di katalog</x-tombol>
        @endif
    </x-slot:aksi>
</x-layout.galat>
