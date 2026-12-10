@php
    $siap = $anggota && ! $hambatan;
    $keadaanAnggota = $anggota ? 'selesai' : 'aktif';
    $keadaanEksemplar = $siap ? 'aktif' : 'menunggu';
@endphp

<x-layout.staf judul="Peminjaman" aktif="peminjaman">
    <x-kepala-halaman judul="Peminjaman" :sub="'Pindai kartu anggota, lalu pindai buku. Jatuh tempo otomatis '.$kebijakan->lama_pinjam.' hari, paling banyak '.$kebijakan->batas_pinjaman.' buku per anggota.'" />

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0 space-y-6">
            <x-langkah nomor="1" judul="Anggota" :keadaan="$keadaanAnggota">
                @if ($anggota)
                    <x-slot:aksi>
                        <a href="{{ route('staf.peminjaman') }}" class="tautan area-sentuh rounded-[2px] text-sm">Ganti anggota</a>
                    </x-slot:aksi>
                @endif

                @if ($anggota)
                    <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-3">
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <a href="{{ route('staf.anggota.show', $anggota->nomor) }}" class="area-sentuh rounded-[2px] font-serif text-[1.625rem] leading-tight font-medium text-utama hover:underline hover:underline-offset-4">{{ $anggota->nama }}</a>
                                <x-status-anggota :status="$anggota->status" />
                            </p>
                            <p class="mt-1 text-sm text-sekunder tabular-nums">{{ $anggota->nomor }}, berlaku sampai {{ $anggota->berlaku_sampai->translatedFormat('j F Y') }}</p>
                        </div>
                        <p class="text-sm text-sekunder">
                            <span class="font-serif text-[1.625rem] leading-none font-medium text-utama tabular-nums">{{ $anggota->pinjaman_aktif->count() }}</span>
                            dari {{ $kebijakan->batas_pinjaman }} pinjaman aktif
                        </p>
                    </div>

                    @if ($hambatan)
                        <x-pemberitahuan nada="bahaya" judul="Peminjaman tidak bisa dilanjutkan." class="mt-5">{{ $hambatan }}</x-pemberitahuan>
                    @endif
                @else
                    <form method="GET" action="{{ route('staf.peminjaman') }}" class="flex flex-col gap-3 sm:flex-row sm:items-start">
                        <div class="min-w-0 flex-1">
                            <label for="anggota" class="sr-only">Nomor anggota atau nama</label>
                            <x-masukan id="anggota" name="anggota" :value="$kueriAnggota" ikon="pindai" :terhubung="false" placeholder="Nomor anggota atau nama" autocomplete="off" spellcheck="false" enterkeyhint="search" maxlength="60" required autofocus data-pilih-isi aria-describedby="anggota-petunjuk" class="h-11" />
                            <p id="anggota-petunjuk" class="mt-1.5 text-xs text-sekunder">Pindai kartu atau ketik nomor anggota. Nama boleh sebagian.</p>
                        </div>
                        <x-tombol type="submit" class="h-11">Cari anggota</x-tombol>
                    </form>

                    @if ($kueriAnggota !== '' && $calonAnggota->isEmpty())
                        <div class="mt-5 border-t border-garis-lembut pt-4 text-sm">
                            <p class="text-utama">Tidak ada anggota dengan nomor atau nama “{{ $kueriAnggota }}”.</p>
                            <p class="mt-1 text-sekunder">Periksa nomornya, atau <a href="{{ route('staf.anggota.index') }}" class="tautan rounded-[2px]">daftarkan anggota baru</a> bila belum terdaftar.</p>
                        </div>
                    @elseif ($calonAnggota->count() > 1)
                        <div class="mt-5 border-t border-garis-lembut pt-4">
                            <p class="text-sm text-sekunder">{{ $calonAnggota->count() }} anggota cocok dengan “{{ $kueriAnggota }}”. Pilih salah satu.</p>
                            <ul class="mt-3 divide-y divide-garis-lembut overflow-hidden rounded-kontrol border border-garis">
                                @foreach ($calonAnggota as $calon)
                                    <li>
                                        <a href="{{ route('staf.peminjaman', ['anggota' => $calon->nomor]) }}" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 px-4 py-3 text-sm transition-colors hover:bg-lembut pointer-coarse:min-h-11">
                                            <span>
                                                <span class="font-medium text-utama">{{ \App\Support\Sorot::teks($calon->nama, $kueriAnggota) }}</span>
                                                <span class="ml-1 text-tersier tabular-nums">{{ $calon->nomor }}</span>
                                            </span>
                                            <x-status-anggota :status="$calon->status" />
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endif
            </x-langkah>

            <x-langkah nomor="2" judul="Eksemplar" :keadaan="$keadaanEksemplar">
                @if (! $anggota)
                    <p class="text-sm text-sekunder">Pilih anggota dulu. Kolom kode buku terbuka setelah anggota dipastikan boleh meminjam.</p>
                @elseif ($hambatan)
                    <p class="text-sm text-sekunder">Kendala anggota di atas harus selesai sebelum buku bisa dipindai.</p>
                @else
                    <form method="GET" action="{{ route('staf.peminjaman') }}" class="flex flex-col gap-3 sm:flex-row sm:items-start">
                        <input type="hidden" name="anggota" value="{{ $anggota->nomor }}">
                        <div class="min-w-0 flex-1">
                            <label for="eksemplar" class="sr-only">Kode eksemplar atau judul</label>
                            <x-masukan id="eksemplar" name="eksemplar" :value="$kueriEksemplar" ikon="pindai" :terhubung="false" placeholder="Kode eksemplar atau judul" autocomplete="off" spellcheck="false" enterkeyhint="search" maxlength="60" required :autofocus="! ($eksemplar && $eksemplar->status === 'tersedia')" data-pilih-isi aria-describedby="eksemplar-petunjuk" class="h-11" />
                            <p id="eksemplar-petunjuk" class="mt-1.5 text-xs text-sekunder">Pindai barcode buku atau ketik kodenya, misalnya BP-0101. Judul juga bisa dicari.</p>
                        </div>
                        <x-tombol type="submit" varian="sekunder" class="h-11">Cek eksemplar</x-tombol>
                    </form>

                    @if ($kueriEksemplar !== '' && $calonEksemplar->isEmpty())
                        <div class="mt-5 border-t border-garis-lembut pt-4 text-sm">
                            <p class="text-utama">Kode atau judul “{{ $kueriEksemplar }}” tidak ditemukan.</p>
                            <p class="mt-1 text-sekunder">Periksa kodenya lalu pindai ulang. Kode yang sudah diarsipkan tidak bisa dipinjamkan.</p>
                        </div>
                    @elseif ($calonEksemplar->count() > 1)
                        <div class="mt-5 border-t border-garis-lembut pt-4">
                            <p class="text-sm text-sekunder">{{ $calonEksemplar->count() }} eksemplar cocok dengan “{{ $kueriEksemplar }}”. Pilih yang tersedia.</p>
                            <ul class="mt-3 divide-y divide-garis-lembut overflow-hidden rounded-kontrol border border-garis">
                                @foreach ($calonEksemplar as $calon)
                                    <li>
                                        @if ($calon->status === 'tersedia')
                                            <a href="{{ route('staf.peminjaman', ['anggota' => $anggota->nomor, 'eksemplar' => $calon->kode]) }}" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 px-4 py-3 text-sm transition-colors hover:bg-lembut pointer-coarse:min-h-11">
                                                <span><span class="font-medium text-utama">{{ $calon->judul }}</span> <span class="ml-1 text-sekunder tabular-nums">{{ $calon->kode }}</span></span>
                                                <span class="flex items-center gap-3"><span class="text-xs text-sekunder">Rak {{ $calon->lokasi }}</span><x-status-eksemplar :status="$calon->status" /></span>
                                            </a>
                                        @else
                                            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 px-4 py-3 text-sm">
                                                <span class="text-sekunder"><span class="text-utama">{{ $calon->judul }}</span> <span class="ml-1 tabular-nums">{{ $calon->kode }}</span></span>
                                                <x-status-eksemplar :status="$calon->status" />
                                            </div>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @elseif ($eksemplar)
                        <div class="mt-5 border-t border-garis-lembut pt-5">
                            <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-2">
                                <div class="min-w-0">
                                    <p class="font-serif text-xl leading-snug font-medium text-utama">{{ $eksemplar->judul }}</p>
                                    <p class="mt-0.5 text-sm text-sekunder">{{ $eksemplar->penulis }}</p>
                                </div>
                                <x-status-eksemplar :status="$eksemplar->status" />
                            </div>

                            <dl class="mt-4 grid gap-x-8 sm:grid-cols-2">
                                <x-data-baris label="Kode">{{ $eksemplar->kode }}</x-data-baris>
                                <x-data-baris label="Lokasi rak">{{ $eksemplar->lokasi ?? 'Belum tercatat' }}</x-data-baris>
                                @if ($eksemplar->status === 'tersedia')
                                    <x-data-baris label="Jatuh tempo" class="sm:col-span-2"><span class="font-medium">{{ $jatuhTempo->translatedFormat('l, j F Y') }}</span></x-data-baris>
                                @endif
                            </dl>

                            @if ($eksemplar->status === 'tersedia')
                                <form method="POST" action="{{ route('staf.peminjaman.simpan') }}" class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-3">
                                    @csrf
                                    <input type="hidden" name="anggota" value="{{ $anggota->nomor }}">
                                    <input type="hidden" name="eksemplar" value="{{ $eksemplar->kode }}">
                                    <input type="hidden" name="id_permintaan" value="{{ $idPermintaan }}">
                                    <x-tombol type="submit" ukuran="lg" data-memuat="Menyimpan…" autofocus><span data-label>Simpan peminjaman</span></x-tombol>
                                    <p class="text-xs text-sekunder">Tekan Enter untuk menyimpan.</p>
                                </form>
                            @else
                                <x-pemberitahuan nada="bahaya" :judul="$statusEksemplar" class="mt-5">
                                    @if ($eksemplar->status === 'dipinjam')
                                        Dipinjam {{ $eksemplar->pinjaman->nama_anggota }}, jatuh tempo {{ $eksemplar->pinjaman->jatuh_tempo->translatedFormat('j F Y') }}.
                                    @elseif ($eksemplar->catatan)
                                        {{ $eksemplar->catatan }}
                                    @endif
                                </x-pemberitahuan>

                                @if ($alternatif->isNotEmpty())
                                    <p class="mt-5 text-sm text-sekunder">Eksemplar lain dari judul ini yang ada di rak:</p>
                                    <ul class="mt-2 flex flex-wrap gap-2">
                                        @foreach ($alternatif as $lain)
                                            <li>
                                                <x-tombol varian="sekunder" ukuran="sm" :href="route('staf.peminjaman', ['anggota' => $anggota->nomor, 'eksemplar' => $lain->kode])">{{ $lain->kode }}, rak {{ $lain->lokasi }}</x-tombol>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="mt-4 text-sm text-sekunder">Tidak ada eksemplar lain dari judul ini yang tersedia saat ini.</p>
                                @endif
                            @endif
                        </div>
                    @endif
                @endif
            </x-langkah>
        </div>

        <aside class="min-w-0">
            @if ($anggota)
                <x-panel :judul="'Pinjaman aktif '.Str::before($anggota->nama.' ', ' ')">
                    @if ($anggota->pinjaman_aktif->isEmpty())
                        <p class="px-5 py-6 text-sm text-sekunder">Belum ada buku yang sedang dipinjam.</p>
                    @else
                        <ul class="divide-y divide-garis-lembut">
                            @foreach ($anggota->pinjaman_aktif as $pinjaman)
                                <li class="px-5 py-3.5">
                                    <p class="text-sm font-medium text-utama">{{ $pinjaman->judul }}</p>
                                    <p class="mt-0.5 text-[13px] text-sekunder">{{ $pinjaman->kode }}, jatuh tempo {{ $pinjaman->jatuh_tempo->translatedFormat('j M') }}</p>
                                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                                        <x-keterangan-pinjaman :pinjaman="$pinjaman" bentuk="pil" />
                                        @if ($pinjaman->terlambat > 0)
                                            <a href="{{ route('staf.pengembalian', ['eksemplar' => $pinjaman->kode]) }}" class="tautan rounded-[2px] text-[13px]">Catat pengembalian</a>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-panel>
            @else
                <x-panel judul="Aturan peminjaman">
                    <ul class="space-y-3 px-5 py-4 text-[13px] leading-relaxed text-sekunder">
                        <li>Paling banyak <span class="font-medium text-utama">{{ $kebijakan->batas_pinjaman }} buku</span> dipinjam bersamaan oleh satu anggota.</li>
                        <li>Jatuh tempo <span class="font-medium text-utama">{{ $kebijakan->lama_pinjam }} hari</span> setelah tanggal pinjam.</li>
                        <li>Anggota yang diblokir, kedaluwarsa, atau masih memegang buku terlambat tidak bisa meminjam. Pengembalian tetap bisa dicatat.</li>
                    </ul>
                </x-panel>
            @endif
        </aside>
    </div>
</x-layout.staf>
