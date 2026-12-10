@props(['id', 'judul', 'deskripsi' => null, 'buka' => false, 'lebar' => 'md'])

@php
    $ukuran = [
        'sm' => 'sm:w-[min(100%-2rem,26rem)]',
        'md' => 'sm:w-[min(100%-2rem,34rem)]',
        'lg' => 'sm:w-[min(100%-2rem,42rem)]',
    ][$lebar];
@endphp

<dialog
    id="{{ $id }}"
    aria-labelledby="{{ $id }}-judul"
    @if ($deskripsi) aria-describedby="{{ $id }}-deskripsi" @endif
    @if ($buka) data-buka-otomatis @endif
    {{ $attributes->class([
        'rp-dialog m-auto max-h-[calc(100dvh-2rem)] w-full overflow-y-auto rounded-panel border border-garis bg-permukaan p-0 text-utama shadow-dialog',
        'max-sm:mb-0 max-sm:max-w-none max-sm:rounded-b-none max-sm:border-b-0',
        $ukuran,
    ]) }}
>
    <div class="flex items-start justify-between gap-4 px-6 pt-6 pb-1">
        <div class="min-w-0">
            <h2 id="{{ $id }}-judul" class="font-serif text-subjudul font-medium">{{ $judul }}</h2>
            @if ($deskripsi)
                <p id="{{ $id }}-deskripsi" class="mt-1 text-sm text-sekunder">{{ $deskripsi }}</p>
            @endif
        </div>
        <button type="button" data-dialog-tutup class="-mt-1 -mr-2 inline-flex size-9 shrink-0 items-center justify-center rounded-kontrol text-sekunder transition-colors hover:bg-lembut hover:text-utama pointer-coarse:size-11" aria-label="Tutup">
            <x-ikon nama="silang" class="size-[18px]" />
        </button>
    </div>
    <div class="px-6 pt-4 pb-6">
        {{ $slot }}
    </div>
</dialog>
