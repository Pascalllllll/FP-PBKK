@props(['label'])

<div {{ $attributes->class(['grid grid-cols-[7rem_minmax(0,1fr)] items-baseline gap-x-4 py-1.5 text-sm']) }}>
    <dt class="text-sekunder">{{ $label }}</dt>
    <dd class="min-w-0 text-utama wrap-break-word">{{ $slot }}</dd>
</div>
