<x-layout.galat kode="403" judul="Bagian ini khusus admin">
    <p>Akun Anda masuk sebagai petugas. Kebijakan peminjaman, akun staf, audit, dan pengarsipan hanya bisa dibuka oleh admin.</p>
    <p>Kalau ada yang perlu diubah di bagian ini, minta admin perpustakaan untuk mengerjakannya.</p>

    <x-slot:aksi>
        <x-tombol :href="route('staf.dashboard')">Kembali ke dashboard</x-tombol>
    </x-slot:aksi>
</x-layout.galat>
