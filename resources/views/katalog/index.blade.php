@php
    $adaSaringan = $kategoriDipilih !== [] || $hanyaTersedia;
    $jumlahSaringan = count($kategoriDipilih) + ($hanyaTersedia ? 1 : 0);
    $ringkasan = $hasil->total() > 0 ? $hasil->total().' judul ditemukan' : 'Tidak ada judul yang cocok';
@endphp

<x-layout.publik judul="Katalog" deskripsi="Cari buku di Ruang Pustaka berdasarkan judul, penulis, atau ISBN, lalu lihat eksemplar yang tersedia di rak.">
    <div class="max-w-2xl">
        <h1 class="font-serif text-[2.375rem] leading-[1.06] font-medium sm:text-tampilan">Cari buku, lihat apakah ada di rak.</h1>
        <p class="mt-4 max-w-xl text-[15px] leading-relaxed text-sekunder">Ketik judul, nama penulis, atau ISBN. Setiap judul menunjukkan jumlah eksemplar yang sedang tersedia dan rak tempat mencarinya.</p>
    </div>

    <form id="saring-katalog" method="GET" action="{{ route('katalog.index') }}" role="search" data-saring class="mt-8 max-w-2xl">
        <label for="q" class="sr-only">Cari judul, penulis, atau ISBN</label>
        <x-masukan id="q" name="q" type="search" :value="$q" ikon="cari" pintasan="/" :terhubung="false" placeholder="Judul, penulis, atau ISBN" autocomplete="off" enterkeyhint="search" data-pintasan-cari class="h-12 text-base" />
    </form>

    <div class="mt-10 grid gap-x-12 gap-y-6 lg:grid-cols-[13rem_minmax(0,1fr)]">
        <div>
            <button type="button" data-lipat-tombol aria-controls="panel-saring" aria-expanded="false" class="group inline-flex h-11 items-center gap-2 rounded-kontrol border border-garis bg-permukaan px-4 text-sm font-medium text-utama hover:border-garis-kontrol lg:hidden">
                Saring
                <span data-wilayah="jumlah-saringan" class="text-emas">@if ($jumlahSaringan > 0)({{ $jumlahSaringan }} aktif)@endif</span>
                <x-ikon nama="bawah" class="size-4 text-tersier transition-transform duration-200 group-aria-expanded:rotate-180" />
            </button>

            <div id="panel-saring" class="max-lg:mt-3 max-lg:hidden max-lg:rounded-panel max-lg:border max-lg:border-garis max-lg:bg-permukaan max-lg:p-5 max-lg:data-terbuka:block">
                <fieldset>
                    <legend class="text-[13px] font-medium text-utama">Kategori</legend>
                    <div class="mt-2 space-y-0.5">
                        @foreach ($jumlahKategori as $nama => $jumlah)
                            <x-kotak-centang name="kategori[]" :value="$nama" :checked="in_array($nama, $kategoriDipilih, true)" :jumlah="$jumlah" :wilayah-jumlah="'kategori-'.Str::slug($nama)" form="saring-katalog">{{ $nama }}</x-kotak-centang>
                        @endforeach
                    </div>
                </fieldset>

                <div class="mt-6 border-t border-garis-lembut pt-5">
                    <x-sakelar name="tersedia" :checked="$hanyaTersedia" form="saring-katalog" deskripsi="Sembunyikan judul yang tidak punya eksemplar di rak saat ini.">Hanya yang tersedia</x-sakelar>
                </div>

                <noscript>
                    <x-tombol type="submit" varian="sekunder" form="saring-katalog" class="mt-6 w-full">Terapkan saringan</x-tombol>
                </noscript>
            </div>
        </div>

        <section aria-labelledby="judul-hasil" class="min-w-0">
            <h2 id="judul-hasil" class="sr-only">Hasil pencarian</h2>

            <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 border-b border-garis pb-3">
                <div class="flex items-baseline gap-3">
                    <p data-wilayah="jumlah" data-ringkasan="{{ $ringkasan }}" class="text-sm text-sekunder">
                        <span class="font-medium text-utama tabular-nums">{{ $hasil->total() }}</span> judul
                        @if ($q !== '' || $adaSaringan)
                            cocok dari {{ $totalJudul }}
                        @endif
                    </p>
                    <p data-saring-memuat="saring-katalog" hidden class="text-xs text-tersier">Memuat hasil…</p>
                </div>
                <div class="flex items-center gap-2">
                    <label for="urut" class="text-[13px] text-sekunder">Urutkan</label>
                    <x-pilihan id="urut" name="urut" form="saring-katalog" class="h-9 min-h-9 w-auto py-1 text-[13px] pointer-coarse:h-11 pointer-coarse:min-h-11 pointer-coarse:text-base">
                        <option value="judul" @selected($urut === 'judul')>Judul (A–Z)</option>
                        <option value="terbaru" @selected($urut === 'terbaru')>Terbitan terbaru</option>
                    </x-pilihan>
                </div>
            </div>

            <div data-saring-galat="saring-katalog" hidden class="mt-4">
                <x-pemberitahuan nada="bahaya" judul="Hasil pencarian belum bisa dimuat.">
                    Periksa koneksi internet, lalu <button type="submit" form="saring-katalog" class="font-medium underline underline-offset-2">coba lagi</button>.
                </x-pemberitahuan>
            </div>

            <div data-wilayah="hasil">
                @if ($hasil->isEmpty())
                    <x-kosong judul="Tidak ada judul yang cocok">
                        @if ($q !== '')
                            Belum ada judul, penulis, atau ISBN yang memuat “{{ $q }}”{{ $adaSaringan ? ' dengan saringan yang dipilih' : '' }}. Periksa ejaannya atau coba kata yang lebih pendek.
                        @else
                            Tidak ada judul dengan saringan yang dipilih.
                        @endif
                        <x-slot:aksi>
                            @if ($adaSaringan)
                                <x-tombol varian="sekunder" :href="route('katalog.index', array_filter(['q' => $q, 'urut' => $urut === 'terbaru' ? 'terbaru' : null]))">Hapus saringan</x-tombol>
                            @else
                                <x-tombol varian="sekunder" :href="route('katalog.index')">Hapus pencarian</x-tombol>
                            @endif
                        </x-slot:aksi>
                    </x-kosong>
                @else
                    <ul class="divide-y divide-garis-lembut">
                        @foreach ($hasil as $judul)
                            <li class="group relative grid gap-x-8 gap-y-3 py-5 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-start">
                                <div class="min-w-0">
                                    <h3 class="font-serif text-[1.375rem] leading-snug font-medium text-utama">
                                        <a href="{{ route('katalog.show', $judul->slug) }}" class="rounded-[2px] decoration-aksen decoration-1 underline-offset-4 after:absolute after:inset-0 group-hover:underline">{{ \App\Support\Sorot::teks($judul->judul, $q) }}</a>
                                    </h3>
                                    <p class="mt-1 text-sm text-sekunder">{{ \App\Support\Sorot::teks($judul->penulis, $q) }}{{ $judul->tahun ? ', '.$judul->tahun : '' }}</p>
                                    <p class="mt-1.5 text-xs text-tersier">{{ $judul->kategori }}{{ $judul->penerbit ? ', '.$judul->penerbit : '' }}</p>
                                </div>
                                <div class="flex flex-col gap-1 sm:items-end">
                                    <x-ketersediaan :tersedia="$judul->tersedia" :dipinjam="$judul->dipinjam" :rusak="$judul->rusak" :hilang="$judul->hilang" />
                                    @if ($judul->rak_tersedia->isNotEmpty())
                                        <p class="text-xs text-sekunder">Rak {{ $judul->rak_tersedia->implode(', ') }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <x-paginasi :halaman="$hasil" satuan="judul" class="mt-6 border-t border-garis-lembut pt-4" />
                @endif
            </div>
        </section>
    </div>

    <p data-saring-status="saring-katalog" role="status" aria-live="polite" class="sr-only"></p>
</x-layout.publik>
