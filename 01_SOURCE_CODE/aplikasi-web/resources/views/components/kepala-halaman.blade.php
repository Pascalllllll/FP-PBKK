@props(['judul', 'sub' => null, 'kembali' => null, 'labelKembali' => 'Kembali'])

<header {{ $attributes->class(['mb-8 flex flex-wrap items-end justify-between gap-x-6 gap-y-5']) }}>
    <div class="min-w-0">
        @if ($kembali)
            <a href="{{ $kembali }}" class="tautan area-sentuh mb-4 -ml-1 inline-flex items-center gap-1 rounded-kontrol px-1 text-sm">
                <x-ikon nama="kiri" class="size-4" />
                {{ $labelKembali }}
            </a>
        @endif
        <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
            <h1 class="font-serif text-[2rem] leading-tight font-medium sm:text-judul">{{ $judul }}</h1>
            {{ $lencana ?? '' }}
        </div>
        @if ($sub)
            <p class="mt-1.5 text-sm text-sekunder">{{ $sub }}</p>
        @endif
    </div>
    @isset($aksi)
        <div class="flex flex-wrap items-center gap-2">{{ $aksi }}</div>
    @endisset
</header>
