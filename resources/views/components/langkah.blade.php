@props(['nomor', 'judul', 'keadaan' => 'aktif'])

<section aria-labelledby="langkah-{{ $nomor }}" {{ $attributes->class(['min-w-0 rounded-panel border border-garis bg-permukaan shadow-panel']) }}>
    <header class="flex min-h-14 flex-wrap items-center justify-between gap-x-4 gap-y-1 border-b border-garis-lembut px-5 py-3">
        <div class="flex items-center gap-3">
            <span @class([
                'grid size-6 shrink-0 place-items-center rounded-full text-xs font-medium tabular-nums',
                'border border-aksen text-emas' => $keadaan === 'aktif',
                'bg-aksen text-permukaan' => $keadaan === 'selesai',
                'border border-garis-kontrol text-tersier' => $keadaan === 'menunggu',
            ]) aria-hidden="true">
                @if ($keadaan === 'selesai')
                    <x-ikon nama="centang" class="size-3.5" stroke-width="2" />
                @else
                    {{ $nomor }}
                @endif
            </span>
            <h2 id="langkah-{{ $nomor }}" class="text-sm font-semibold text-utama">
                {{ $judul }}
                @if ($keadaan === 'selesai')
                    <span class="sr-only">(selesai)</span>
                @endif
            </h2>
        </div>
        {{ $aksi ?? '' }}
    </header>
    <div class="p-5">
        {{ $slot }}
    </div>
</section>
