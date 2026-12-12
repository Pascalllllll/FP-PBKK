@props(['aktif', 'judul'])

<x-layout.staf :judul="$judul.' | Pengaturan'" aktif="pengaturan">
    <x-kepala-halaman judul="Pengaturan" sub="Kebijakan sirkulasi, akun staf, dan jejak audit. Hanya admin yang bisa membuka bagian ini." />

    <nav aria-label="Bagian pengaturan" class="gulir-x mb-8 flex gap-7 border-b border-garis [--gulir-latar:var(--rp-bg-kanvas)]">
        <x-tab :href="route('staf.pengaturan.kebijakan')" :aktif="$aktif === 'kebijakan'">Kebijakan peminjaman</x-tab>
        <x-tab :href="route('staf.pengaturan.staf')" :aktif="$aktif === 'staf'">Akun staf</x-tab>
        <x-tab :href="route('staf.pengaturan.audit')" :aktif="$aktif === 'audit'">Audit</x-tab>
    </nav>

    {{ $slot }}
</x-layout.staf>
