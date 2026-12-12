@props(['judul' => null, 'tingkat' => 'h2'])

<section {{ $attributes->class(['min-w-0 rounded-panel border border-garis bg-permukaan shadow-panel']) }}>
    @if ($judul || isset($aksi))
        <header class="flex min-h-14 flex-wrap items-center justify-between gap-x-4 gap-y-1 border-b border-garis-lembut px-5 py-3">
            @if ($judul)
                <{{ $tingkat }} class="text-sm font-semibold text-utama">{{ $judul }}</{{ $tingkat }}>
            @endif
            @isset($aksi)
                <div {{ $aksi->attributes->class(['flex items-center gap-3 text-sm']) }}>{{ $aksi }}</div>
            @endisset
        </header>
    @endif
    {{ $slot }}
</section>
