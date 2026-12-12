<x-layout.dasar judul="Masuk staf">
    <div class="absolute top-4 right-4 sm:top-6 sm:right-6">
        <x-sakelar-tema />
    </div>

    <main id="konten" tabindex="-1" class="grid min-h-dvh place-items-center px-5 py-16 outline-none">
        <div class="w-full max-w-[22rem]">
            <x-logo :href="route('katalog.index')" sub="Panel staf" />

            <h1 class="mt-10 font-serif text-[2.25rem] leading-tight font-medium">Masuk ke panel staf</h1>
            <p class="mt-2 text-sm text-sekunder">Untuk petugas dan admin perpustakaan.</p>

            @if (session('keluar'))
                <x-pemberitahuan nada="info" judul="Anda sudah keluar." class="mt-6">Sesi di perangkat ini sudah diakhiri.</x-pemberitahuan>
            @endif

            <form method="POST" action="{{ route('masuk.proses') }}" data-periksa novalidate class="mt-7 space-y-5">
                @csrf
                <x-bidang label="Nama pengguna" untuk="nama_pengguna" :galat="$errors->first('nama_pengguna')">
                    <x-masukan id="nama_pengguna" name="nama_pengguna" :value="old('nama_pengguna')" :galat="$errors->first('nama_pengguna')" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="60" required autofocus />
                </x-bidang>

                <x-bidang label="Kata sandi" untuk="kata_sandi" :galat="$errors->first('kata_sandi')">
                    <div class="relative">
                        <x-masukan type="password" id="kata_sandi" name="kata_sandi" :galat="$errors->first('kata_sandi')" autocomplete="current-password" class="pr-12" required />
                        <button type="button" data-tampil-sandi="kata_sandi" aria-pressed="false" aria-label="Tampilkan kata sandi" class="absolute top-1/2 right-1 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-[5px] text-tersier hover:bg-lembut hover:text-utama pointer-coarse:size-10">
                            <span data-ikon-tampil><x-ikon nama="mata" class="size-[18px]" /></span>
                            <span data-ikon-sembunyi hidden><x-ikon nama="mata-tutup" class="size-[18px]" /></span>
                        </button>
                    </div>
                </x-bidang>

                <x-tombol type="submit" ukuran="lg" class="w-full" data-memuat="Memeriksa…"><span data-label>Masuk</span></x-tombol>
            </form>

            <p class="mt-6 text-[13px] leading-relaxed text-sekunder">Lupa kata sandi? Minta admin perpustakaan untuk menggantinya. Anggota tidak perlu masuk untuk mencari buku.</p>

            @env('local')
                <div class="mt-6 rounded-panel border border-dashed border-garis-kontrol px-4 py-3 text-[13px] leading-relaxed text-sekunder">
                    <p class="font-medium text-utama">Mode demo</p>
                    <p class="mt-0.5">Masuk sebagai <span class="font-medium text-utama">rina.wulandari</span> (Petugas) atau <span class="font-medium text-utama">admin</span> (Admin). Kata sandi demo adalah PustakaDemo2026!. Akun <span class="font-medium text-utama">dewi.anggraini</span> sudah dinonaktifkan.</p>
                </div>
            @endenv

            <a href="{{ route('katalog.index') }}" class="tautan area-sentuh mt-8 -ml-1 inline-flex items-center gap-1 rounded-kontrol px-1 text-sm">
                <x-ikon nama="kiri" />
                Kembali ke katalog
            </a>
        </div>
    </main>
</x-layout.dasar>
