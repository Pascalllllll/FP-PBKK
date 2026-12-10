@props(['href', 'aktif' => false])

<a href="{{ $href }}" @if ($aktif) aria-current="page" @endif {{ $attributes->class([
    'flex h-9 shrink-0 items-center rounded-kontrol px-3 text-sm whitespace-nowrap transition-colors duration-150 pointer-coarse:h-11',
    'bg-aksen-latar font-medium text-utama' => $aktif,
    'text-sekunder hover:bg-lembut hover:text-utama' => ! $aktif,
]) }}>{{ $slot }}</a>
