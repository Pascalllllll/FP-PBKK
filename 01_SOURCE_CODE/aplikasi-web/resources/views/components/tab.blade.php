@props(['href', 'aktif' => false])

<a href="{{ $href }}" @if ($aktif) aria-current="page" @endif {{ $attributes->class([
    'group relative inline-flex h-11 shrink-0 items-center text-sm transition-colors duration-150',
    'font-medium text-utama' => $aktif,
    'text-sekunder hover:text-utama' => ! $aktif,
]) }}>
    {{ $slot }}
    <span @class([
        'absolute inset-x-0 bottom-0 h-0.5 rounded-full transition-colors duration-150',
        'bg-aksen' => $aktif,
        'bg-transparent group-hover:bg-garis-kontrol/50' => ! $aktif,
    ]) aria-hidden="true"></span>
</a>
