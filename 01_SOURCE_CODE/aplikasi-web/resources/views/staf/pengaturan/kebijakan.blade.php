<x-pengaturan.kerangka aktif="kebijakan" judul="Kebijakan peminjaman">
    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,34rem)_minmax(0,1fr)]">
        <x-panel judul="Aturan untuk pinjaman baru">
            <form id="form-kebijakan" method="POST" action="{{ route('staf.pengaturan.kebijakan.simpan') }}" data-periksa data-konfirmasi="konfirmasi-kebijakan" novalidate class="space-y-6 p-5">
                @csrf
                <x-bidang label="Batas pinjaman aktif per anggota" untuk="batas_pinjaman" petunjuk="Jumlah eksemplar yang boleh dipegang satu anggota pada saat yang sama, 1 sampai 20." :galat="$errors->first('batas_pinjaman')">
                    <div class="flex items-center gap-3">
                        <x-masukan type="number" id="batas_pinjaman" name="batas_pinjaman" :value="old('batas_pinjaman', $kebijakan->batas_pinjaman)" :galat="$errors->first('batas_pinjaman')" min="1" max="20" step="1" inputmode="numeric" required aria-describedby="batas_pinjaman-petunjuk" class="w-24" />
                        <span class="text-sm text-sekunder">eksemplar</span>
                    </div>
                </x-bidang>

                <x-bidang label="Lama pinjam" untuk="lama_pinjam" petunjuk="Jatuh tempo dihitung dari tanggal pinjam, 1 sampai 90 hari." :galat="$errors->first('lama_pinjam')">
                    <div class="flex items-center gap-3">
                        <x-masukan type="number" id="lama_pinjam" name="lama_pinjam" :value="old('lama_pinjam', $kebijakan->lama_pinjam)" :galat="$errors->first('lama_pinjam')" min="1" max="90" step="1" inputmode="numeric" required aria-describedby="lama_pinjam-petunjuk" class="w-24" />
                        <span class="text-sm text-sekunder">hari</span>
                    </div>
                </x-bidang>

                <div class="flex flex-wrap items-center gap-x-4 gap-y-3 border-t border-garis-lembut pt-5">
                    <x-tombol type="submit" data-memuat="Menyimpan…"><span data-label>Simpan kebijakan</span></x-tombol>
                    <p class="text-xs text-sekunder">Terakhir diubah {{ $kebijakan->diubah_pada->translatedFormat('j F Y, H.i') }} oleh {{ $kebijakan->diubah_oleh }}.</p>
                </div>
            </form>
        </x-panel>

        <x-panel judul="Yang terjadi setelah disimpan">
            <ul class="space-y-3 px-5 py-4 text-[13px] leading-relaxed text-sekunder">
                <li>Hanya pinjaman baru yang memakai aturan ini. <span class="font-medium text-utama">{{ $pinjamanAktif }} pinjaman berjalan</span> tetap memakai jatuh tempo lamanya.</li>
                <li>Anggota yang sudah memegang lebih banyak dari batas baru tidak kehilangan pinjamannya, tetapi tidak bisa meminjam lagi sampai jumlahnya turun.</li>
                <li>Perubahan dicatat di <a href="{{ route('staf.pengaturan.audit', ['jenis' => 'kebijakan']) }}" class="tautan rounded-[2px]">audit</a> lengkap dengan nilai lama dan nilai baru.</li>
            </ul>
        </x-panel>
    </div>

    <x-dialog id="konfirmasi-kebijakan" judul="Simpan kebijakan baru?" lebar="sm">
        <dl class="divide-y divide-garis-lembut rounded-panel border border-garis px-4">
            <x-data-baris label="Batas pinjaman"><span class="font-medium" data-nilai-dari="batas_pinjaman">{{ $kebijakan->batas_pinjaman }}</span> eksemplar</x-data-baris>
            <x-data-baris label="Lama pinjam"><span class="font-medium" data-nilai-dari="lama_pinjam">{{ $kebijakan->lama_pinjam }}</span> hari</x-data-baris>
        </dl>
        <p class="mt-4 text-sm leading-relaxed text-sekunder">Berlaku untuk pinjaman yang dicatat setelah ini. {{ $pinjamanAktif }} pinjaman berjalan tidak berubah.</p>
        <div class="mt-6 flex flex-wrap items-center justify-end gap-2">
            <x-tombol varian="hantu" data-dialog-tutup>Periksa lagi</x-tombol>
            <x-tombol data-konfirmasi-lanjut="form-kebijakan">Ya, simpan</x-tombol>
        </div>
    </x-dialog>
</x-pengaturan.kerangka>
