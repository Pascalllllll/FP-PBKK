@php
    $detik = isset($exception) && method_exists($exception, 'getHeaders') ? (int) ($exception->getHeaders()['Retry-After'] ?? 0) : 0;
    $masuk = request()->routeIs('masuk.proses');
    $sebelumnya = url()->previous();
    $kembali = $masuk ? route('masuk') : (parse_url($sebelumnya, PHP_URL_HOST) === request()->getHost() ? $sebelumnya : route('katalog.index'));
@endphp

<x-layout.galat kode="429" :judul="$masuk ? 'Terlalu banyak percobaan masuk' : 'Terlalu banyak permintaan'">
    @if ($masuk)
        <p>Untuk melindungi akun staf, percobaan masuk dibatasi 10 kali per menit dari satu perangkat.</p>
    @else
        <p>Perangkat ini mengirim terlalu banyak permintaan dalam waktu singkat.</p>
    @endif
    <p>{{ $detik > 0 ? 'Tunggu '.$detik.' detik, lalu coba lagi.' : 'Tunggu sebentar, lalu coba lagi.' }}</p>

    <x-slot:aksi>
        <x-tombol :href="$kembali">{{ $masuk ? 'Kembali ke halaman masuk' : 'Coba lagi' }}</x-tombol>
    </x-slot:aksi>
</x-layout.galat>
