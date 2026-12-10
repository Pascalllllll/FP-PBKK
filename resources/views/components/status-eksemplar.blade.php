@props(['status'])

@php
    [$teks, $nada] = [
        'tersedia' => ['Tersedia', 'emas'],
        'dipinjam' => ['Dipinjam', 'slate'],
        'rusak' => ['Rusak', 'bahaya'],
        'hilang' => ['Hilang', 'bahaya'],
        'diarsipkan' => ['Diarsipkan', 'netral'],
    ][$status] ?? [Str::ucfirst($status), 'netral'];
@endphp

<x-status-pil :nada="$nada" {{ $attributes }}>{{ $teks }}</x-status-pil>
