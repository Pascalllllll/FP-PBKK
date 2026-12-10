@props(['kode', 'judul'])

@php
    $staf = request()->is('staf', 'staf/*');
@endphp

<x-layout.dasar :judul="$judul">
    <div class="absolute top-4 right-4 sm:top-6 sm:right-6">
        <x-sakelar-tema />
    </div>

    <main id="konten" tabindex="-1" class="grid min-h-dvh place-items-center px-5 py-16 outline-none">
        <div class="w-full max-w-[30rem]">
            <x-logo :href="$staf ? route('staf.dashboard') : route('katalog.index')" :sub="$staf ? 'Panel staf' : 'Katalog perpustakaan'" />

            @isset($ilustrasi)
                <div class="mt-14">{{ $ilustrasi }}</div>
            @endisset

            <h1 @class(['font-serif text-[2.25rem] leading-tight font-medium', 'mt-5' => isset($ilustrasi), 'mt-14' => ! isset($ilustrasi)])>{{ $judul }}</h1>
            <div class="mt-4 space-y-3 text-[15px] leading-relaxed text-sekunder">{{ $slot }}</div>

            <div class="mt-8 flex flex-wrap gap-2">
                {{ $aksi }}
            </div>

            <p class="mt-12 border-t border-garis-lembut pt-4 text-xs text-sekunder">Kode galat {{ $kode }}</p>
        </div>
    </main>
</x-layout.dasar>
