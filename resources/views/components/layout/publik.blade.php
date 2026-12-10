@props(['judul' => null, 'deskripsi' => null])

<x-layout.dasar :judul="$judul" :deskripsi="$deskripsi">
    <header class="border-b border-garis" data-tanpa-cetak>
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-4 sm:px-8">
            <x-logo :href="route('katalog.index')" sub="Katalog perpustakaan" ringkas />
            <div class="flex items-center gap-2 sm:gap-3">
                <x-sakelar-tema />
                <x-tombol varian="sekunder" ukuran="sm" :href="route('masuk')" class="sm:h-9">Masuk staf</x-tombol>
            </div>
        </div>
    </header>

    <main id="konten" tabindex="-1" {{ $attributes->class(['mx-auto max-w-6xl px-5 pt-8 pb-20 outline-none sm:px-8 sm:pt-12']) }}>
        {{ $slot }}
    </main>
</x-layout.dasar>
