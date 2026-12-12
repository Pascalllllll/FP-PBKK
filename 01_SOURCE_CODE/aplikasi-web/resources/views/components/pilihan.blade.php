@props(['galat' => null])

<div class="relative">
    <select {{ $attributes->class(['masukan']) }} @if ($galat) aria-invalid="true" @endif>
        {{ $slot }}
    </select>
    <x-ikon nama="bawah" class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-tersier" />
</div>
