@props(['label', 'untuk', 'petunjuk' => null, 'galat' => null, 'catatan' => null, 'tandaWajib' => null])

<div {{ $attributes->class(['flex min-w-0 flex-col gap-1.5']) }}>
    <label for="{{ $untuk }}" class="flex flex-wrap items-baseline gap-x-2 text-[13px] font-medium text-utama">
        {{ $label }}
        @if ($catatan)
            <span @if ($tandaWajib) data-tanda-wajib="{{ $untuk }}" @endif class="text-xs font-normal text-tersier data-[aktif=true]:text-status-bahaya">{{ $catatan }}</span>
        @endif
    </label>
    {{ $slot }}
    @if ($petunjuk)
        <p id="{{ $untuk }}-petunjuk" class="text-xs leading-relaxed text-sekunder">{{ $petunjuk }}</p>
    @endif
    <p id="{{ $untuk }}-galat" data-galat-untuk="{{ $untuk }}" class="text-xs text-status-bahaya" @if (! $galat) hidden @endif>{{ $galat }}</p>
</div>
