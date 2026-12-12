@props(['href', 'aktif' => false])

<a href="{{ $href }}" @if ($aktif) aria-current="page" @endif {{ $attributes->class([
    'relative flex h-9 items-center gap-3 rounded-kontrol px-3 text-sm transition-colors duration-150 pointer-coarse:h-11',
    'bg-sidebar-aktif text-sidebar-emas' => $aktif,
    'text-sidebar-teks/85 hover:bg-sidebar-hover hover:text-sidebar-teks' => ! $aktif,
]) }}>
    @if ($aktif)
        <span class="absolute inset-y-2 left-0 w-0.5 rounded-full bg-sidebar-emas" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</a>
