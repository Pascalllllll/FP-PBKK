@props(['varian' => 'primer', 'ukuran' => 'md', 'href' => null, 'type' => 'button'])

@php
    $kelas = [
        'inline-flex items-center justify-center gap-2 rounded-kontrol font-medium whitespace-nowrap transition-colors duration-150 select-none',
        'disabled:pointer-events-none disabled:opacity-45 aria-disabled:pointer-events-none aria-disabled:opacity-45 aria-busy:cursor-progress',
        [
            'sm' => 'h-8 px-3 text-[13px] pointer-coarse:h-11',
            'md' => 'h-10 px-4 text-sm pointer-coarse:h-11',
            'lg' => 'h-11 px-5 text-sm',
        ][$ukuran],
        [
            'primer' => 'bg-tombol-primer text-pada-primer hover:bg-tombol-primer-hover',
            'sekunder' => 'border border-garis bg-tombol-sekunder text-utama hover:border-garis-kontrol hover:bg-tombol-sekunder-hover',
            'bahaya' => 'border border-status-bahaya/30 bg-status-bahaya-latar text-status-bahaya hover:border-status-bahaya/60',
            'hantu' => 'text-sekunder hover:bg-lembut hover:text-utama',
        ][$varian],
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($kelas) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($kelas) }}>{{ $slot }}</button>
@endif
