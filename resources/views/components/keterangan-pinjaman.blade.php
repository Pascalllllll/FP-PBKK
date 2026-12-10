@props(['pinjaman', 'bentuk' => 'teks'])

@php
    $terlambat = (int) $pinjaman->terlambat;

    [$teks, $nada] = match (true) {
        ! $pinjaman->dikembalikan && $terlambat > 0 => ["Terlambat {$terlambat} hari", 'bahaya'],
        ! $pinjaman->dikembalikan => ['Sedang dipinjam', 'slate'],
        $pinjaman->kondisi === 'rusak' && $terlambat > 0 => ["Rusak, terlambat {$terlambat} hari", 'bahaya'],
        $pinjaman->kondisi === 'rusak' => ['Dikembalikan rusak', 'bahaya'],
        $terlambat > 0 => ["Terlambat {$terlambat} hari", 'bahaya'],
        default => ['Tepat waktu', 'netral'],
    };
@endphp

@if ($bentuk === 'pil')
    <x-status-pil :nada="$nada" {{ $attributes }}>{{ $teks }}</x-status-pil>
@else
    <span {{ $attributes->class([
        'text-[13px]',
        'text-status-bahaya' => $nada === 'bahaya',
        'text-status-slate' => $nada === 'slate',
        'text-tersier' => $nada === 'netral',
    ]) }}>{{ $teks }}</span>
@endif
