@props(['name', 'value', 'checked' => false, 'jumlah' => null, 'wilayahJumlah' => null])

<label class="flex min-h-8 items-center gap-2.5 text-sm text-utama pointer-coarse:min-h-11">
    <span class="relative inline-flex size-4 shrink-0">
        <input
            type="checkbox"
            name="{{ $name }}"
            value="{{ $value }}"
            @checked($checked)
            {{ $attributes->class(['peer size-4 cursor-pointer appearance-none rounded-[4px] border border-garis-kontrol bg-permukaan transition-colors duration-150 checked:border-aksen checked:bg-aksen hover:border-tersier']) }}
        >
        <x-ikon nama="centang" class="pointer-events-none absolute inset-0 size-4 scale-75 text-permukaan opacity-0 transition-opacity duration-150 peer-checked:opacity-100" stroke-width="2.25" />
    </span>
    <span class="flex-1">{{ $slot }}</span>
    @if (! is_null($jumlah))
        <span @if ($wilayahJumlah) data-wilayah="{{ $wilayahJumlah }}" @endif class="text-xs text-tersier tabular-nums">{{ $jumlah }}</span>
    @endif
</label>
