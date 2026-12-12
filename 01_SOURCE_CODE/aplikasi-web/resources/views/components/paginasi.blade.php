@props(['halaman', 'satuan' => 'baris'])

@if ($halaman->hasPages())
    @php
        $tautan = 'inline-flex h-9 min-w-9 items-center justify-center gap-1 rounded-kontrol px-2.5 text-sm transition-colors duration-150 pointer-coarse:h-11 pointer-coarse:min-w-11';
    @endphp

    <nav aria-label="Pindah halaman" {{ $attributes->class(['flex flex-wrap items-center justify-between gap-x-4 gap-y-2']) }}>
        <p class="text-[13px] text-sekunder tabular-nums">
            {{ $halaman->firstItem() }} sampai {{ $halaman->lastItem() }} dari {{ $halaman->total() }} {{ $satuan }}
        </p>
        <div class="flex items-center gap-1">
            @if ($halaman->onFirstPage())
                <span class="{{ $tautan }} text-tersier opacity-60" aria-disabled="true">
                    <x-ikon nama="kiri" />
                    <span class="max-sm:sr-only">Sebelumnya</span>
                </span>
            @else
                <a href="{{ $halaman->previousPageUrl() }}" rel="prev" class="{{ $tautan }} text-utama hover:bg-lembut">
                    <x-ikon nama="kiri" />
                    <span class="max-sm:sr-only">Sebelumnya</span>
                </a>
            @endif

            @foreach ($halaman->linkCollection()->slice(1, -1) as $item)
                @if ($item['url'] === null)
                    <span class="{{ $tautan }} text-tersier" aria-hidden="true">…</span>
                @elseif ($item['active'])
                    <span class="{{ $tautan }} bg-aksen-latar font-medium text-utama tabular-nums" aria-current="page">
                        <span class="sr-only">Halaman</span> {{ $item['label'] }}
                    </span>
                @else
                    <a href="{{ $item['url'] }}" class="{{ $tautan }} text-sekunder tabular-nums hover:bg-lembut hover:text-utama">
                        <span class="sr-only">Halaman</span> {{ $item['label'] }}
                    </a>
                @endif
            @endforeach

            @if ($halaman->hasMorePages())
                <a href="{{ $halaman->nextPageUrl() }}" rel="next" class="{{ $tautan }} text-utama hover:bg-lembut">
                    <span class="max-sm:sr-only">Berikutnya</span>
                    <x-ikon nama="kanan" />
                </a>
            @else
                <span class="{{ $tautan }} text-tersier opacity-60" aria-disabled="true">
                    <span class="max-sm:sr-only">Berikutnya</span>
                    <x-ikon nama="kanan" />
                </span>
            @endif
        </div>
    </nav>
@endif
