@props(['konteks' => 'permukaan'])

@php
    $sidebar = $konteks === 'sidebar';

    $wadah = $sidebar
        ? 'border-garis-sidebar bg-sidebar-hover'
        : 'border-garis bg-lembut';

    $tombol = 'inline-flex h-7 items-center gap-1.5 rounded-[5px] px-2.5 text-xs font-medium transition-colors duration-150 pointer-coarse:h-11';

    $terang = $sidebar
        ? 'text-sidebar-redup hover:text-sidebar-teks terang:bg-sidebar-aktif terang:text-sidebar-emas'
        : 'text-sekunder hover:text-utama terang:bg-permukaan terang:text-utama terang:shadow-panel';

    $gelap = $sidebar
        ? 'text-sidebar-redup hover:text-sidebar-teks dark:bg-sidebar-aktif dark:text-sidebar-emas'
        : 'text-sekunder hover:text-utama dark:bg-permukaan dark:text-utama';
@endphp

<div {{ $attributes->class(['flex shrink-0']) }}>
    <div role="group" aria-label="Tema tampilan" @class(['inline-flex items-center gap-0.5 rounded-kontrol border p-0.5', $wadah, 'max-sm:hidden' => ! $sidebar])>
        <button type="button" data-tema-pilih="terang" aria-pressed="false" class="{{ $tombol }} {{ $terang }}">
            <x-ikon nama="matahari" class="size-3.5" />
            <span>Terang</span>
        </button>
        <button type="button" data-tema-pilih="gelap" aria-pressed="false" class="{{ $tombol }} {{ $gelap }}">
            <x-ikon nama="bulan" class="size-3.5" />
            <span>Gelap</span>
        </button>
    </div>
    @unless ($sidebar)
        <button type="button" data-tema-ganti aria-pressed="false" aria-label="Tema gelap" class="grid size-8 place-items-center rounded-kontrol border border-garis bg-tombol-sekunder text-utama transition-colors duration-150 hover:border-garis-kontrol hover:bg-tombol-sekunder-hover pointer-coarse:size-11 sm:hidden">
            <x-ikon nama="matahari" class="size-4 dark:hidden" />
            <x-ikon nama="bulan" class="hidden size-4 dark:block" />
        </button>
    @endunless
</div>
