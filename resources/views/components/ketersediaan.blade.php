@props(['tersedia' => 0, 'dipinjam' => 0, 'rusak' => 0, 'hilang' => 0, 'ukuran' => 'md'])

@php
    $total = $tersedia + $dipinjam + $rusak + $hilang;

    $teks = match (true) {
        $total === 0 => 'Belum ada eksemplar',
        $tersedia > 0 => "{$tersedia} dari {$total} tersedia",
        $rusak + $hilang === 0 => 'Semua sedang dipinjam',
        $dipinjam === 0 => 'Tidak bisa dipinjam saat ini',
        default => 'Tidak tersedia saat ini',
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-2.5']) }}>
    <x-punggung-buku :tersedia="$tersedia" :dipinjam="$dipinjam" :rusak="$rusak" :hilang="$hilang" :ukuran="$ukuran" />
    <span @class([
        'text-sm',
        'text-utama' => $tersedia > 0,
        'text-sekunder' => $tersedia === 0,
    ])>{{ $teks }}</span>
</span>
