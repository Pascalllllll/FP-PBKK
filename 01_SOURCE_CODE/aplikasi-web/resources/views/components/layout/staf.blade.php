@props(['judul', 'aktif' => null, 'petugas' => null])

@php
    $menu = [
        ['dashboard', 'Dashboard', route('staf.dashboard'), null],
        ['peminjaman', 'Peminjaman', route('staf.peminjaman'), 'Sirkulasi'],
        ['pengembalian', 'Pengembalian', route('staf.pengembalian'), 'Sirkulasi'],
        ['koleksi', 'Koleksi', route('staf.koleksi.index'), 'Pengelolaan'],
        ['anggota', 'Anggota', route('staf.anggota.index'), 'Pengelolaan'],
        ['laporan', 'Laporan', route('staf.laporan.sirkulasi'), 'Pengelolaan'],
    ];

    if ($petugas?->peran === 'Admin') {
        $menu[] = ['pengaturan', 'Pengaturan', route('staf.pengaturan.kebijakan'), 'Admin'];
    }

    $berhasil = session('berhasil');
    $gagal = session('gagal');
@endphp

<x-layout.dasar :judul="$judul" class="lg:pl-60">
    <aside
        id="sidebar"
        data-sidebar
        aria-label="Navigasi panel staf"
        class="rp-sidebar fixed inset-y-0 left-0 z-40 flex w-[min(17rem,85vw)] flex-col bg-sidebar text-sidebar-teks transition-transform duration-300 ease-out max-lg:-translate-x-full max-lg:data-terbuka:translate-x-0 max-lg:data-terbuka:shadow-dialog lg:w-60"
    >
        <div class="flex items-center justify-between gap-2 px-5 pt-6 pb-7">
            <x-logo :href="route('staf.dashboard')" sub="Panel staf" konteks="sidebar" />
            <button type="button" data-sidebar-tutup class="-mr-2 inline-flex size-11 items-center justify-center rounded-kontrol text-sidebar-redup hover:bg-sidebar-hover hover:text-sidebar-teks lg:hidden" aria-label="Tutup menu">
                <x-ikon nama="silang" class="size-5" />
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 pb-6" aria-label="Menu utama">
            @php $kelompokSebelumnya = null; @endphp
            @foreach ($menu as [$kunci, $label, $tautan, $kelompok])
                @if ($kelompok !== $kelompokSebelumnya && $kelompok)
                    <p class="mt-6 mb-1.5 px-3 text-xs text-sidebar-redup">{{ $kelompok }}</p>
                @endif
                @php $kelompokSebelumnya = $kelompok; @endphp
                <x-item-navigasi :href="$tautan" :aktif="$aktif === $kunci">{{ $label }}</x-item-navigasi>
            @endforeach
        </nav>

        <div class="space-y-4 border-t border-garis-sidebar px-5 pt-5 pb-[max(1.25rem,env(safe-area-inset-bottom))]">
            <x-sakelar-tema konteks="sidebar" />
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0 leading-tight">
                    <p class="truncate text-sm text-sidebar-teks">{{ $petugas?->nama }}</p>
                    <p class="text-xs text-sidebar-redup">{{ $petugas?->peran }}</p>
                </div>
                <form method="POST" action="{{ route('keluar') }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-kontrol px-1 text-sm text-sidebar-emas hover:underline hover:underline-offset-4 pointer-coarse:min-h-11">
                        <x-ikon nama="keluar" class="size-4" />
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div data-sidebar-tirai hidden class="fixed inset-0 z-30 bg-scrim lg:hidden"></div>

    <header class="sticky top-0 z-20 flex items-center justify-between gap-3 border-b border-garis bg-kanvas px-4 py-2 lg:hidden" data-tanpa-cetak>
        <button type="button" data-sidebar-buka aria-controls="sidebar" aria-expanded="false" class="-ml-1 inline-flex h-11 items-center gap-2 rounded-kontrol px-2 text-sm font-medium text-utama hover:bg-lembut">
            <x-ikon nama="menu" class="size-5" />
            Menu
        </button>
        <a href="{{ route('staf.dashboard') }}" class="inline-flex h-11 items-center rounded-kontrol px-2 font-serif text-lg font-medium whitespace-nowrap">Ruang Pustaka</a>
        <span class="w-[4.5rem] max-[22.5rem]:hidden" aria-hidden="true"></span>
    </header>

    <main id="konten" tabindex="-1" {{ $attributes->class(['mx-auto max-w-[72rem] px-5 pt-8 pb-20 outline-none sm:px-8 lg:px-12 lg:pt-12']) }}>
        @if ($errors->getBag('default')->any())
            <x-pemberitahuan nada="bahaya" :judul="$errors->getBag('default')->first()" class="mb-6">
                Periksa isian formulir dan status data terbaru sebelum mencoba kembali.
            </x-pemberitahuan>
        @endif
        @if ($berhasil)
            <x-pemberitahuan nada="sukses" :judul="is_array($berhasil) ? $berhasil['judul'] : $berhasil" tutup class="mb-6">
                {{ is_array($berhasil) ? ($berhasil['rinci'] ?? '') : '' }}
            </x-pemberitahuan>
        @endif
        @if ($gagal)
            <x-pemberitahuan nada="bahaya" :judul="is_array($gagal) ? $gagal['judul'] : $gagal" tutup class="mb-6">
                {{ is_array($gagal) ? ($gagal['rinci'] ?? '') : '' }}
            </x-pemberitahuan>
        @endif

        {{ $slot }}
    </main>
</x-layout.dasar>
