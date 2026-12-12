@props(['nama'])

@php
    $jalur = [
        'cari' => '<circle cx="8.75" cy="8.75" r="5.25"/><path d="m12.75 12.75 4 4"/>',
        'pindai' => '<path d="M3.5 7V5.5a2 2 0 0 1 2-2H7M13 3.5h1.5a2 2 0 0 1 2 2V7M16.5 13v1.5a2 2 0 0 1-2 2H13M7 16.5H5.5a2 2 0 0 1-2-2V13M6.5 7v6M9 7v6M11.5 7v6M13.5 7v6"/>',
        'matahari' => '<circle cx="10" cy="10" r="3.25"/><path d="M10 2.75v1.5M10 15.75v1.5M2.75 10h1.5M15.75 10h1.5M4.87 4.87l1.06 1.06M14.07 14.07l1.06 1.06M4.87 15.13l1.06-1.06M14.07 5.93l1.06-1.06"/>',
        'bulan' => '<path d="M16 12.4A6.75 6.75 0 0 1 7.6 4a6.75 6.75 0 1 0 8.4 8.4Z"/>',
        'kiri' => '<path d="M12.25 4.75 7 10l5.25 5.25"/>',
        'kanan' => '<path d="M7.75 4.75 13 10l-5.25 5.25"/>',
        'bawah' => '<path d="m5.5 7.75 4.5 4.5 4.5-4.5"/>',
        'centang' => '<path d="m4.75 10.5 3.5 3.5 7-8"/>',
        'peringatan' => '<circle cx="10" cy="10" r="7.25"/><path d="M10 6.25v4.5"/><path d="M10 13.6v.15" stroke-width="2"/>',
        'silang' => '<path d="m5.5 5.5 9 9M14.5 5.5l-9 9"/>',
        'menu' => '<path d="M3.5 6h13M3.5 10h13M3.5 14h8"/>',
        'kalender' => '<rect x="3.25" y="4.25" width="13.5" height="12.5" rx="2"/><path d="M3.25 8.25h13.5M7 2.75v3M13 2.75v3"/>',
        'mata' => '<path d="M2.25 10S5 4.75 10 4.75 17.75 10 17.75 10 15 15.25 10 15.25 2.25 10 2.25 10Z"/><circle cx="10" cy="10" r="2.5"/>',
        'mata-tutup' => '<path d="M8.2 4.95A7.9 7.9 0 0 1 10 4.75c5 0 7.75 5.25 7.75 5.25a13.6 13.6 0 0 1-2.1 2.8M12.6 13.9A6.7 6.7 0 0 1 10 15.25C5 15.25 2.25 10 2.25 10a13.3 13.3 0 0 1 3.3-3.85M3.5 3.5l13 13M8.4 8.45a2.5 2.5 0 0 0 3.2 3.15"/>',
        'salin' => '<rect x="7" y="7" width="9.75" height="9.75" rx="1.75"/><path d="M13 7V5a1.75 1.75 0 0 0-1.75-1.75h-6.5A1.75 1.75 0 0 0 3 5v6.5A1.75 1.75 0 0 0 4.75 13.25H7"/>',
        'unduh' => '<path d="M10 3.25v9.5M6.25 9 10 12.75 13.75 9M3.75 16.5h12.5"/>',
        'tambah' => '<path d="M10 4.25v11.5M4.25 10h11.5"/>',
        'keluar' => '<path d="M8 16.5H5.25a1.75 1.75 0 0 1-1.75-1.75V5.25A1.75 1.75 0 0 1 5.25 3.5H8M12.75 13.5 16.25 10l-3.5-3.5M16 10H8"/>',
    ];
@endphp

<svg {{ $attributes->class(['shrink-0', 'size-4' => ! $attributes->has('class')]) }} viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $jalur[$nama] ?? '' !!}</svg>
