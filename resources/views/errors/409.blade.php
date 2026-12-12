<x-layout.galat kode="409" judul="Data formulir sudah berubah">
    <p>Identitas permintaan ini sudah dipakai untuk data berbeda. Muat ulang halaman transaksi untuk memakai formulir baru dan melihat status terkini.</p>
    <x-slot:aksi>
        <x-tombol :href="request()->routeIs('staf.pengembalian.simpan') ? route('staf.pengembalian') : route('staf.peminjaman')">Buka formulir baru</x-tombol>
    </x-slot:aksi>
</x-layout.galat>
