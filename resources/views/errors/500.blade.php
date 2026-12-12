@php
    $baca = request()->isMethod('GET');
    $sebelumnya = url()->previous();
    $ulang = $baca ? request()->fullUrl() : (parse_url($sebelumnya, PHP_URL_HOST) === request()->getHost() ? $sebelumnya : route('katalog.index'));
@endphp

<x-layout.galat kode="500" judul="Server gagal memproses permintaan ini">
    @if ($baca)
        <p>Halaman ini tidak bisa ditampilkan. Muat ulang untuk mencoba sekali lagi.</p>
    @else
        <p>Perubahan yang baru dikirim belum tentu tersimpan. Periksa datanya dulu sebelum mengirim ulang.</p>
    @endif
    <p>Kalau galat ini terus muncul, sampaikan ke admin perpustakaan beserta waktu kejadiannya {{ \App\Support\DataPerpustakaan::hariIni()->translatedFormat('j F Y, H.i') }} WIB.</p>
    @if (request()->attributes->get('request_id'))
        <p>Nomor penelusuran {{ request()->attributes->get('request_id') }}</p>
    @endif

    <x-slot:aksi>
        <x-tombol :href="$ulang">{{ $baca ? 'Muat ulang' : 'Kembali ke halaman sebelumnya' }}</x-tombol>
    </x-slot:aksi>
</x-layout.galat>
