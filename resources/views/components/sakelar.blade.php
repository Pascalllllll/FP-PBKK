@props(['name', 'checked' => false, 'value' => '1', 'deskripsi' => null])

@php
    $id = $attributes->get('id', 'sakelar-'.$name);
@endphp

<div class="flex items-start gap-3">
    <span class="relative mt-0.5 inline-flex shrink-0">
        <input
            type="checkbox"
            role="switch"
            id="{{ $id }}"
            name="{{ $name }}"
            value="{{ $value }}"
            @checked($checked)
            @if ($deskripsi) aria-describedby="{{ $id }}-deskripsi" @endif
            {{ $attributes->except('id')->class(['peer absolute inset-0 z-10 size-full cursor-pointer appearance-none rounded-full']) }}
        >
        <span class="h-5 w-9 rounded-full border border-garis-kontrol bg-lembut transition-colors duration-150 peer-checked:border-aksen peer-checked:bg-aksen peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-fokus" aria-hidden="true"></span>
        <span class="pointer-events-none absolute top-[3px] left-[3px] size-3.5 rounded-full bg-garis-kontrol transition-[translate,background-color] duration-200 ease-out peer-checked:translate-x-4 peer-checked:bg-permukaan" aria-hidden="true"></span>
    </span>
    <span class="min-w-0">
        <label for="{{ $id }}" class="block text-sm text-utama">{{ $slot }}</label>
        @if ($deskripsi)
            <span id="{{ $id }}-deskripsi" class="mt-1 block text-xs leading-relaxed text-sekunder">{{ $deskripsi }}</span>
        @endif
    </span>
</div>
