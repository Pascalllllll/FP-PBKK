@php
    $terbitan = array_filter([
        'Kategori' => $judul->kategori,
        'Penerbit' => $judul->penerbit,
        'Tahun terbit' => $judul->tahun,
        'Edisi' => $judul->edisi,
        'ISBN' => $judul->isbn,
    ]);
@endphp

<x-layout.publik :judul="$judul->judul" :deskripsi="Str::limit($judul->deskripsi, 155)">
    <a href="{{ route('katalog.index') }}" class="tautan area-sentuh -ml-1 inline-flex items-center gap-1 rounded-kontrol px-1 text-sm">
        <x-ikon nama="kiri" />
        Kembali ke katalog
    </a>

    <div class="mt-6 grid gap-x-14 gap-y-10 lg:grid-cols-[minmax(0,1fr)_19rem]">
        <article class="min-w-0">
            <h1 class="font-serif text-[2.375rem] leading-[1.06] font-medium sm:text-tampilan">{{ $judul->judul }}</h1>
            <p class="mt-3 text-lg text-sekunder">{{ $judul->penulis }}</p>

            @if ($judul->deskripsi)
                <p class="mt-8 max-w-[62ch] font-serif text-[1.1875rem] leading-[1.65] text-utama">{{ $judul->deskripsi }}</p>
            @endif

            <dl class="mt-10 max-w-xl divide-y divide-garis-lembut border-y border-garis-lembut">
                @foreach ($terbitan as $label => $nilai)
                    <x-data-baris :label="$label">{{ $nilai }}</x-data-baris>
                @endforeach
            </dl>
        </article>

        <aside aria-labelledby="judul-ketersediaan">
            <x-panel class="p-5 lg:sticky lg:top-8">
                <h2 id="judul-ketersediaan" class="text-sm font-semibold text-utama">Ketersediaan</h2>

                <div class="mt-4 flex items-end gap-4">
                    <x-punggung-buku ukuran="lg" :tersedia="$judul->tersedia" :dipinjam="$judul->dipinjam" :rusak="$judul->rusak" :hilang="$judul->hilang" :maks="12" />
                </div>

                <p class="mt-4 font-serif text-[2rem] leading-none font-medium tabular-nums">
                    {{ $judul->tersedia }}
                    <span class="font-sans text-sm font-normal text-sekunder">dari {{ $judul->jumlah_eksemplar }} eksemplar tersedia</span>
                </p>

                <ul class="mt-4 space-y-1.5 text-[13px] text-sekunder">
                    @if ($judul->tersedia > 0)
                        <li class="flex items-center gap-2"><span class="h-3 w-[5px] rounded-[1.5px] bg-punggung-tersedia" aria-hidden="true"></span>Tersedia di rak: {{ $judul->tersedia }}</li>
                    @endif
                    @if ($judul->dipinjam > 0)
                        <li class="flex items-center gap-2"><span class="h-3 w-[5px] rounded-[1.5px] border border-punggung-dipinjam" aria-hidden="true"></span>Sedang dipinjam: {{ $judul->dipinjam }}</li>
                    @endif
                    @if ($judul->rusak > 0)
                        <li class="flex items-center gap-2"><span class="h-3 w-[5px] rounded-[1.5px] bg-punggung-rusak" aria-hidden="true"></span>Rusak: {{ $judul->rusak }}</li>
                    @endif
                    @if ($judul->hilang > 0)
                        <li class="flex items-center gap-2"><span class="h-3 w-[5px] rounded-[1.5px] border border-dashed border-punggung-rusak" aria-hidden="true"></span>Hilang: {{ $judul->hilang }}</li>
                    @endif
                </ul>

                <div class="mt-5 border-t border-garis-lembut pt-4 text-sm leading-relaxed">
                    @if ($judul->tersedia > 0)
                        <p class="text-utama">Cari di rak <span class="font-medium text-emas">{{ $judul->rak_tersedia->implode(', ') }}</span>, lalu bawa ke meja sirkulasi bersama kartu anggota.</p>
                    @elseif ($judul->dipinjam > 0)
                        <p class="text-utama">Semua eksemplar yang bisa dipinjam sedang dibawa anggota. Tanyakan perkiraan kembalinya di meja sirkulasi.</p>
                    @else
                        <p class="text-utama">Belum ada eksemplar yang bisa dipinjam. Tanyakan ke petugas di meja sirkulasi.</p>
                    @endif
                </div>
            </x-panel>
        </aside>
    </div>

    @if ($lainnya->isNotEmpty())
        <section aria-labelledby="judul-lainnya" class="mt-16 border-t border-garis pt-8">
            <h2 id="judul-lainnya" class="font-serif text-subjudul font-medium">Karya lain {{ $judul->penulis }}</h2>
            <ul class="mt-4 divide-y divide-garis-lembut">
                @foreach ($lainnya as $karya)
                    <li class="group relative flex flex-wrap items-center justify-between gap-x-6 gap-y-2 py-3.5">
                        <a href="{{ route('katalog.show', $karya->slug) }}" class="rounded-[2px] font-serif text-lg decoration-aksen decoration-1 underline-offset-4 after:absolute after:inset-0 group-hover:underline">
                            {{ $karya->judul }}<span class="font-sans text-sm text-sekunder">{{ $karya->tahun ? ', '.$karya->tahun : '' }}</span>
                        </a>
                        <x-ketersediaan ukuran="sm" :tersedia="$karya->tersedia" :dipinjam="$karya->dipinjam" :rusak="$karya->rusak" :hilang="$karya->hilang" />
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layout.publik>
