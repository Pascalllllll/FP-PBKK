@props(['judul'])

<div {{ $attributes->class(['flex flex-col items-start gap-3 px-5 py-12 sm:items-center sm:text-center']) }}>
    <x-punggung-buku :dipinjam="4" ukuran="lg" class="opacity-70" />
    <div class="space-y-1">
        <p class="font-serif text-xl text-utama">{{ $judul }}</p>
        @if ($slot->isNotEmpty())
            <p class="max-w-md text-sm leading-relaxed text-sekunder">{{ $slot }}</p>
        @endif
    </div>
    @isset($aksi)
        <div class="mt-1 flex flex-wrap gap-2">{{ $aksi }}</div>
    @endisset
</div>
