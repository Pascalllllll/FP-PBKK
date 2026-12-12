@php
    $sebelumnya = url()->previous();
    $kembali = parse_url($sebelumnya, PHP_URL_HOST) === request()->getHost() ? $sebelumnya : route('katalog.index');
@endphp

<x-layout.galat kode="419" judul="Formulir ini sudah kedaluwarsa">
    <p>Halaman dibiarkan terbuka terlalu lama, jadi tanda keamanan formulirnya sudah tidak berlaku. Isian yang tadi dikirim belum tersimpan.</p>
    <p>Buka lagi formulirnya, isi ulang, lalu kirim.</p>

    <x-slot:aksi>
        <x-tombol :href="$kembali">Buka lagi formulirnya</x-tombol>
    </x-slot:aksi>
</x-layout.galat>
