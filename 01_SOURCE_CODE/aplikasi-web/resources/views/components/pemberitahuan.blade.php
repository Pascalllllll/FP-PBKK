@props(['nada' => 'sukses', 'judul', 'tutup' => false])

@php
    $warna = [
        'sukses' => 'border-aksen/35 bg-status-emas-latar text-status-emas',
        'bahaya' => 'border-status-bahaya/30 bg-status-bahaya-latar text-status-bahaya',
        'info' => 'border-status-slate/25 bg-status-slate-latar text-status-slate',
    ][$nada];
@endphp

<div data-pemberitahuan role="{{ $nada === 'bahaya' ? 'alert' : 'status' }}" {{ $attributes->class(['flex items-start gap-3 rounded-panel border px-4 py-3', $warna]) }}>
    <x-ikon :nama="$nada === 'sukses' ? 'centang' : 'peringatan'" class="mt-0.5 size-4" />
    <div class="min-w-0 flex-1 text-sm">
        <p class="font-medium">{{ $judul }}</p>
        @if ($slot->isNotEmpty())
            <div class="mt-0.5 text-[13px] leading-relaxed opacity-90">{{ $slot }}</div>
        @endif
    </div>
    @if ($tutup)
        <button type="button" data-tutup-pemberitahuan class="-m-1.5 inline-flex size-8 items-center justify-center rounded-kontrol opacity-70 transition-opacity hover:opacity-100 pointer-coarse:size-11" aria-label="Tutup pemberitahuan">
            <x-ikon nama="silang" class="size-4" />
        </button>
    @endif
</div>
