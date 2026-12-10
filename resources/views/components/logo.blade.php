@props(['href', 'sub', 'konteks' => 'permukaan', 'ringkas' => false])

@php
    $sidebar = $konteks === 'sidebar';
@endphp

<a href="{{ $href }}" {{ $attributes->class(['group inline-flex min-h-11 items-center gap-3 rounded-kontrol']) }}>
    <span @class([
        'grid size-9 shrink-0 place-items-center rounded-[5px] border font-serif text-[15px] leading-none tracking-[0.06em] transition-colors',
        'max-sm:hidden' => $ringkas,
        'border-sidebar-emas/70 text-sidebar-emas group-hover:border-sidebar-emas' => $sidebar,
        'border-aksen text-emas group-hover:bg-aksen-latar' => ! $sidebar,
    ]) aria-hidden="true">RP</span>
    <span class="leading-tight">
        <span @class(['block font-serif text-[21px] font-medium', 'text-sidebar-teks' => $sidebar, 'text-utama' => ! $sidebar])>Ruang Pustaka</span>
        <span @class(['block text-xs', 'text-sidebar-redup' => $sidebar, 'text-sekunder' => ! $sidebar])>{{ $sub }}</span>
    </span>
</a>
