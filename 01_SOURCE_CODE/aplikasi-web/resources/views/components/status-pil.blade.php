@props(['nada' => 'netral'])

@php
    $warna = [
        'emas' => 'bg-status-emas-latar text-status-emas',
        'slate' => 'bg-status-slate-latar text-status-slate',
        'bahaya' => 'bg-status-bahaya-latar text-status-bahaya',
        'netral' => 'bg-status-netral-latar text-status-netral',
    ][$nada] ?? 'bg-status-netral-latar text-status-netral';
@endphp

<span {{ $attributes->class(['inline-flex items-center rounded-pil px-1.5 py-0.5 text-xs leading-4 font-medium whitespace-nowrap', $warna]) }}>{{ $slot }}</span>
