@props(['status'])

@php
    [$teks, $nada] = [
        'aktif' => ['Aktif', 'emas'],
        'diblokir' => ['Diblokir', 'bahaya'],
        'kedaluwarsa' => ['Kedaluwarsa', 'slate'],
        'diarsipkan' => ['Diarsipkan', 'netral'],
    ][$status] ?? [Str::ucfirst($status), 'netral'];
@endphp

<x-status-pil :nada="$nada" {{ $attributes }}>{{ $teks }}</x-status-pil>
