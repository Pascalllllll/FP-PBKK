@props(['aktif'])

<nav aria-label="Bagian koleksi" {{ $attributes->class(['mb-8 flex gap-7 border-b border-garis']) }}>
    <x-tab :href="route('staf.koleksi.index')" :aktif="$aktif === 'judul'">Judul</x-tab>
    <x-tab :href="route('staf.kategori.index')" :aktif="$aktif === 'kategori'">Kategori</x-tab>
</nav>
