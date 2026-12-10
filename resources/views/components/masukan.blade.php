@props(['ikon' => null, 'galat' => null, 'pintasan' => null, 'terhubung' => true])

@php
    $id = $attributes->get('id');
    $terkait = collect([
        $id && $terhubung ? $id.'-galat' : null,
        $attributes->get('aria-describedby'),
    ])->filter()->implode(' ');
@endphp

<div class="relative">
    @if ($ikon)
        <x-ikon :nama="$ikon" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-tersier" />
    @endif
    <input
        {{ $attributes->except('aria-describedby')->merge(['type' => 'text'])->class(['masukan', 'pl-9' => $ikon, 'pr-10' => $pintasan]) }}
        @if ($terkait) aria-describedby="{{ $terkait }}" @endif
        @if ($galat) aria-invalid="true" @endif
    >
    @if ($pintasan)
        <span class="kbd pointer-events-none absolute top-1/2 right-2.5 -translate-y-1/2 max-sm:hidden" aria-hidden="true">{{ $pintasan }}</span>
    @endif
</div>
