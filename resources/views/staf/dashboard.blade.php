@php
    $salam = match (true) {
        $hariIni->hour < 11 => 'pagi',
        $hariIni->hour < 15 => 'siang',
        $hariIni->hour < 18 => 'sore',
        default => 'malam',
    };
    $namaDepan = Str::before(($petugas?->nama ?? 'Staf').' ', ' ');
    $angka = 'font-serif text-[2.125rem] leading-none font-medium tabular-nums';
@endphp

<x-layout.staf judul="Dashboard" aktif="dashboard">
    <x-kepala-halaman :judul="'Selamat '.$salam.', '.$namaDepan" :sub="$hariIni->translatedFormat('l, j F Y').' · Dashboard '.($dashboardAdmin ? 'Admin' : 'Petugas')">
        <x-slot:aksi>
            <x-tombol :href="route('staf.peminjaman')">Catat peminjaman</x-tombol>
            <x-tombol varian="sekunder" :href="route('staf.pengembalian')">Catat pengembalian</x-tombol>
        </x-slot:aksi>
    </x-kepala-halaman>

    <section aria-labelledby="judul-ringkasan" class="grid rounded-panel border border-garis bg-permukaan shadow-panel md:grid-cols-3">
        <h2 id="judul-ringkasan" class="sr-only">Ringkasan sirkulasi</h2>

        <div class="border-garis-lembut px-5 py-5 max-md:border-b md:border-r">
            <p class="text-xs font-medium text-sekunder">Koleksi</p>
            <dl class="mt-4 grid grid-cols-2 gap-4">
                <div class="flex flex-col-reverse gap-1.5">
                    <dt class="text-[13px] text-sekunder">judul aktif</dt>
                    <dd class="{{ $angka }}">{{ $statistik->judul_aktif }}</dd>
                </div>
                <div class="flex flex-col-reverse gap-1.5">
                    <dt class="text-[13px] text-sekunder">eksemplar tersedia <span class="text-tersier">dari {{ $statistik->eksemplar_total }}</span></dt>
                    <dd class="{{ $angka }}">{{ $statistik->eksemplar_tersedia }}</dd>
                </div>
            </dl>
        </div>

        <div class="border-garis-lembut px-5 py-5 max-md:border-b md:border-r">
            <p class="text-xs font-medium text-sekunder">Pinjaman berjalan</p>
            <dl class="mt-4 grid grid-cols-2 gap-4">
                <div class="flex flex-col-reverse gap-1.5">
                    <dt class="text-[13px] text-sekunder">pinjaman aktif</dt>
                    <dd class="{{ $angka }}">{{ $statistik->pinjaman_aktif }}</dd>
                </div>
                <div class="relative flex flex-col-reverse gap-1.5">
                    <dt class="text-[13px]">
                        <a href="{{ route('staf.laporan.terlambat') }}" class="tautan rounded-[2px] after:absolute after:inset-0">pinjaman terlambat</a>
                    </dt>
                    <dd @class([$angka, 'text-status-bahaya' => $statistik->pinjaman_terlambat > 0])>{{ $statistik->pinjaman_terlambat }}</dd>
                </div>
            </dl>
        </div>

        <div class="px-5 py-5">
            <p class="text-xs font-medium text-sekunder">Hari ini</p>
            <dl class="mt-4 grid grid-cols-2 gap-4">
                <div class="flex flex-col-reverse gap-1.5">
                    <dt class="text-[13px] text-sekunder">transaksi peminjaman</dt>
                    <dd class="{{ $angka }}">{{ $statistik->peminjaman_hari_ini }}</dd>
                </div>
                <div class="flex flex-col-reverse gap-1.5">
                    <dt class="text-[13px] text-sekunder">transaksi pengembalian</dt>
                    <dd class="{{ $angka }}">{{ $statistik->pengembalian_hari_ini }}</dd>
                </div>
            </dl>
        </div>
    </section>

    <div class="mt-8 grid gap-6 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
        <div class="min-w-0 space-y-6">
            <x-panel judul="Pinjaman terlambat">
                <x-slot:aksi>
                    <a href="{{ route('staf.laporan.terlambat') }}" class="tautan area-sentuh rounded-[2px]">Buka laporan</a>
                </x-slot:aksi>

                @if ($terlambat->isEmpty())
                    <p class="px-5 py-8 text-sm text-sekunder">Tidak ada pinjaman yang lewat jatuh tempo. Pinjaman yang terlambat akan muncul di sini, diurutkan dari yang paling lama.</p>
                @else
                    <ul class="divide-y divide-garis-lembut">
                        @foreach ($terlambat as $pinjaman)
                            <li class="grid gap-x-5 gap-y-2.5 px-5 py-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center">
                                <div class="min-w-0">
                                    <p class="text-sm">
                                        <a href="{{ route('staf.anggota.show', $pinjaman->nomor_anggota) }}" class="area-sentuh rounded-[2px] font-medium text-utama hover:underline hover:underline-offset-4">{{ $pinjaman->nama_anggota }}</a>
                                        <span class="ml-1 text-tersier tabular-nums">{{ $pinjaman->nomor_anggota }}</span>
                                    </p>
                                    <p class="mt-0.5 text-[13px] text-sekunder">{{ $pinjaman->judul }}, {{ $pinjaman->kode }}. Jatuh tempo {{ $pinjaman->jatuh_tempo->translatedFormat('l, j F') }}.</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-3 sm:justify-end">
                                    <x-status-pil nada="bahaya">Terlambat {{ $pinjaman->terlambat }} hari</x-status-pil>
                                    <x-tombol varian="sekunder" ukuran="sm" :href="route('staf.pengembalian', ['eksemplar' => $pinjaman->kode])">Catat pengembalian</x-tombol>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>

            <x-panel judul="Jatuh tempo besok">
                @if ($jatuhTempoBesok->isEmpty())
                    <p class="px-5 py-6 text-sm text-sekunder">Tidak ada pinjaman yang jatuh tempo besok.</p>
                @else
                    <ul class="divide-y divide-garis-lembut">
                        @foreach ($jatuhTempoBesok as $pinjaman)
                            <li class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 px-5 py-3.5 text-sm">
                                <a href="{{ route('staf.anggota.show', $pinjaman->nomor_anggota) }}" class="area-sentuh rounded-[2px] font-medium text-utama hover:underline hover:underline-offset-4">{{ $pinjaman->nama_anggota }}</a>
                                <span class="text-[13px] text-sekunder">{{ $pinjaman->judul }}, {{ $pinjaman->kode }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        </div>

        <div class="min-w-0 space-y-6">
            <x-panel judul="Aktivitas hari ini">
                @if ($aktivitas->isEmpty())
                    <p class="px-5 py-6 text-sm text-sekunder">Belum ada peminjaman atau pengembalian hari ini. Transaksi yang disimpan akan tampil di sini.</p>
                @else
                    <ol class="divide-y divide-garis-lembut">
                        @foreach ($aktivitas as $item)
                            <li class="flex gap-4 px-5 py-3">
                                <time datetime="{{ $item->waktu->toIso8601String() }}" class="w-10 shrink-0 pt-px text-[13px] text-tersier tabular-nums">{{ $item->waktu->format('H.i') }}</time>
                                <p class="min-w-0 text-[13px] leading-relaxed text-sekunder">
                                    <span class="font-medium text-utama">{{ $item->pinjaman->nama_anggota }}</span>
                                    {{ $item->jenis === 'dipinjam' ? 'meminjam' : 'mengembalikan' }}
                                    <span class="text-utama">{{ $item->pinjaman->judul }}</span>
                                    ({{ $item->pinjaman->kode }}){{ $item->jenis === 'dikembalikan' && $item->pinjaman->terlambat > 0 ? ', terlambat '.$item->pinjaman->terlambat.' hari' : '' }}.
                                </p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-panel>

            <x-panel judul="Eksemplar perlu perhatian">
                @if ($bermasalah->isEmpty())
                    <p class="px-5 py-6 text-sm text-sekunder">Semua eksemplar dalam kondisi baik.</p>
                @else
                    <ul class="divide-y divide-garis-lembut">
                        @foreach ($bermasalah as $eksemplar)
                            <li class="flex items-start justify-between gap-4 px-5 py-3">
                                <div class="min-w-0">
                                    <a href="{{ route('staf.koleksi.show', $eksemplar->slug) }}" class="area-sentuh rounded-[2px] text-sm font-medium text-utama hover:underline hover:underline-offset-4">{{ $eksemplar->judul }}</a>
                                    <p class="mt-0.5 text-[13px] text-sekunder">{{ $eksemplar->kode }}. {{ $eksemplar->catatan }}</p>
                                </div>
                                <x-status-eksemplar :status="$eksemplar->status" class="mt-0.5" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        </div>
    </div>
    @if ($dashboardAdmin)
        <div class="mt-6">
            <x-panel judul="Audit terbaru">
                <x-slot:aksi>
                    <a href="{{ route('staf.pengaturan.audit') }}" class="tautan area-sentuh rounded-[2px]">Buka seluruh audit</a>
                </x-slot:aksi>
                @forelse ($auditTerbaru as $catatan)
                    <div class="border-b border-garis-lembut px-5 py-3 last:border-b-0">
                        <p class="text-sm font-medium text-utama">{{ $catatan->tindakan }} <span class="font-normal text-sekunder">oleh {{ $catatan->aktor }}</span></p>
                        <p class="mt-1 text-xs text-sekunder">{{ $catatan->waktu->translatedFormat('j M Y, H.i') }} WIB · {{ $catatan->objek }}</p>
                    </div>
                @empty
                    <p class="px-5 py-6 text-sm text-sekunder">Belum ada perubahan administratif yang dicatat.</p>
                @endforelse
            </x-panel>
        </div>
    @endif
</x-layout.staf>
