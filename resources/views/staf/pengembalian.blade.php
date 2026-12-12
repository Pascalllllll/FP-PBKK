@php
    $pinjaman = $eksemplar?->pinjaman;
    $calonDipinjam = $calon->where('status', 'dipinjam')->values();
    $catatanAnggota = [
        'diblokir' => 'Anggota ini sedang diblokir.',
        'kedaluwarsa' => 'Keanggotaan peminjam sudah berakhir.',
        'diarsipkan' => 'Peminjam sudah diarsipkan.',
    ][$anggota?->status] ?? null;
@endphp

<x-layout.staf judul="Pengembalian" aktif="pengembalian">
    <x-kepala-halaman judul="Pengembalian" sub="Pindai buku yang dikembalikan. Peminjam, jatuh tempo, dan keterlambatan terbaca dari kodenya." />

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <section aria-labelledby="judul-pindai" class="min-w-0 rounded-panel border border-garis bg-permukaan shadow-panel">
            <h2 id="judul-pindai" class="sr-only">Pindai eksemplar</h2>

            <form method="GET" action="{{ route('staf.pengembalian') }}" class="flex flex-col gap-3 p-5 sm:flex-row sm:items-start">
                <div class="min-w-0 flex-1">
                    <label for="eksemplar" class="sr-only">Kode eksemplar atau judul</label>
                    <x-masukan id="eksemplar" name="eksemplar" :value="$kueri" ikon="pindai" :terhubung="false" placeholder="Kode eksemplar atau judul" autocomplete="off" spellcheck="false" enterkeyhint="search" maxlength="60" required :autofocus="! $pinjaman" data-pilih-isi aria-describedby="eksemplar-petunjuk" class="h-11" />
                    <p id="eksemplar-petunjuk" class="mt-1.5 text-xs text-sekunder">Pindai barcode di buku atau ketik kodenya, misalnya BP-0102.</p>
                </div>
                <x-tombol type="submit" class="h-11" data-memuat="Mencari…"><span data-label>Cari pinjaman</span></x-tombol>
            </form>

            @if ($kueri !== '' && $calon->isEmpty())
                <div class="border-t border-garis-lembut px-5 py-4 text-sm">
                    <p class="text-utama">Kode atau judul “{{ $kueri }}” tidak ditemukan.</p>
                    <p class="mt-1 text-sekunder">Periksa kodenya lalu pindai ulang. Kode tercetak di label punggung buku.</p>
                </div>
            @elseif ($calon->count() > 1)
                <div class="border-t border-garis-lembut px-5 py-4">
                    @if ($calonDipinjam->isEmpty())
                        <p class="text-sm text-utama">Tidak ada eksemplar “{{ $kueri }}” yang sedang dipinjam.</p>
                        <p class="mt-1 text-sm text-sekunder">{{ $calon->count() }} eksemplar cocok, semuanya ada di perpustakaan. Tidak ada pengembalian yang perlu dicatat.</p>
                    @else
                        <p class="text-sm text-sekunder">{{ $calonDipinjam->count() }} eksemplar yang cocok sedang dipinjam. Pilih buku yang dikembalikan.</p>
                        <ul class="mt-3 divide-y divide-garis-lembut overflow-hidden rounded-kontrol border border-garis">
                            @foreach ($calonDipinjam as $calonEksemplar)
                                <li>
                                    <a href="{{ route('staf.pengembalian', ['eksemplar' => $calonEksemplar->kode]) }}" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1.5 px-4 py-3 text-sm transition-colors hover:bg-lembut pointer-coarse:min-h-11">
                                        <span class="min-w-0">
                                            <span class="font-medium text-utama">{{ $calonEksemplar->judul }}</span>
                                            <span class="ml-1 text-sekunder tabular-nums">{{ $calonEksemplar->kode }}</span>
                                            <span class="mt-0.5 block text-[13px] text-sekunder">Dipinjam {{ $calonEksemplar->pinjaman->nama_anggota }}</span>
                                        </span>
                                        <x-keterangan-pinjaman :pinjaman="$calonEksemplar->pinjaman" bentuk="pil" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @elseif ($eksemplar && ! $pinjaman)
                <div class="border-t border-garis-lembut px-5 py-4">
                    <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-2">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-utama">Eksemplar {{ $eksemplar->kode }} tidak sedang dipinjam.</p>
                            <p class="mt-0.5 text-sm text-sekunder">{{ $eksemplar->judul }}</p>
                        </div>
                        <x-status-eksemplar :status="$eksemplar->status" />
                    </div>
                    <p class="mt-3 text-sm text-sekunder">
                        @switch($eksemplar->status)
                            @case('tersedia')
                                Buku ini tercatat ada di rak {{ $eksemplar->lokasi }}. Tidak ada pengembalian yang perlu dicatat.
                                @break
                            @case('hilang')
                                Bila buku yang tercatat hilang ini ditemukan, ubah kondisinya di <a href="{{ route('staf.koleksi.show', $eksemplar->slug) }}" class="tautan rounded-[2px]">halaman judul</a>.
                                @break
                            @case('rusak')
                                Buku ini sedang di {{ Str::lcfirst($eksemplar->lokasi ?? 'meja perbaikan') }}. Kondisinya bisa diubah di <a href="{{ route('staf.koleksi.show', $eksemplar->slug) }}" class="tautan rounded-[2px]">halaman judul</a>.
                                @break
                            @default
                                Eksemplar ini sudah diarsipkan dan tidak beredar lagi.
                        @endswitch
                    </p>
                </div>
            @elseif ($pinjaman)
                <div class="border-t border-garis-lembut p-5">
                    <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-2">
                        <div class="min-w-0">
                            <p class="font-serif text-[1.5rem] leading-snug font-medium text-utama">{{ $pinjaman->judul }}</p>
                            <p class="mt-0.5 text-sm text-sekunder">{{ $pinjaman->penulis }}, <span class="tabular-nums">{{ $pinjaman->kode }}</span></p>
                        </div>
                        <x-keterangan-pinjaman :pinjaman="$pinjaman" bentuk="pil" />
                    </div>

                    <dl class="mt-4 grid gap-x-8 sm:grid-cols-2">
                        <x-data-baris label="Peminjam">
                            <a href="{{ route('staf.anggota.show', $pinjaman->nomor_anggota) }}" class="area-sentuh rounded-[2px] font-medium text-utama hover:underline hover:underline-offset-4">{{ $pinjaman->nama_anggota }}</a>
                            <span class="ml-1 text-tersier tabular-nums">{{ $pinjaman->nomor_anggota }}</span>
                        </x-data-baris>
                        <x-data-baris label="Dipinjam">{{ $pinjaman->dipinjam->translatedFormat('j F Y, H.i') }} WIB, dilayani {{ $pinjaman->dilayani }}</x-data-baris>
                        <x-data-baris label="Jatuh tempo">{{ $pinjaman->jatuh_tempo->translatedFormat('l, j F Y') }}</x-data-baris>
                        <x-data-baris label="Keterlambatan">
                            @if ($pinjaman->terlambat > 0)
                                <span class="font-medium text-status-bahaya">{{ $pinjaman->terlambat }} hari</span>
                            @else
                                Tidak terlambat
                            @endif
                        </x-data-baris>
                    </dl>

                    @if ($catatanAnggota)
                        <x-pemberitahuan nada="info" :judul="$catatanAnggota" class="mt-5">Pengembalian tetap dicatat seperti biasa. Status anggota tidak ikut berubah.</x-pemberitahuan>
                    @endif

                    <form method="POST" action="{{ route('staf.pengembalian.simpan') }}" data-periksa novalidate class="group mt-6 space-y-5 border-t border-garis-lembut pt-5">
                        @csrf
                        <input type="hidden" name="eksemplar" value="{{ $eksemplar->kode }}">
                        <input type="hidden" name="id_permintaan" value="{{ $idPermintaan }}">

                        <x-opsi-segmen name="kondisi" label="Kondisi buku saat diterima" :opsi="['normal' => 'Normal', 'rusak' => 'Rusak']" :nilai="old('kondisi', 'normal')" :galat="$errors->first('kondisi')" wajib />

                        <div class="hidden group-has-[[name=kondisi][value=rusak]:checked]:block">
                            <x-bidang label="Catatan kerusakan" untuk="catatan" catatan="wajib bila rusak" tanda-wajib petunjuk="Tulis bagian yang rusak, misalnya halaman lepas atau sampul sobek. Catatan ini tampil di riwayat eksemplar." :galat="$errors->first('catatan')">
                                <textarea id="catatan" name="catatan" rows="3" maxlength="500" data-wajib-jika="kondisi:rusak" aria-describedby="catatan-petunjuk catatan-galat" @if ($errors->has('catatan')) aria-invalid="true" @endif class="masukan">{{ old('catatan') }}</textarea>
                            </x-bidang>
                        </div>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
                            <x-tombol type="submit" ukuran="lg" data-memuat="Menyimpan…" :autofocus="! $errors->any()"><span data-label>Simpan pengembalian</span></x-tombol>
                            <p class="text-xs text-sekunder">Status eksemplar menjadi Tersedia, atau Rusak bila dipilih.</p>
                        </div>
                    </form>
                </div>
            @endif
        </section>

        <aside class="min-w-0">
            <x-panel judul="Dikembalikan hari ini">
                @if ($dikembalikanHariIni->isEmpty())
                    <p class="px-5 py-6 text-sm text-sekunder">Belum ada pengembalian hari ini. Buku yang dicatat kembali akan muncul di sini.</p>
                @else
                    <ol class="divide-y divide-garis-lembut">
                        @foreach ($dikembalikanHariIni as $kembali)
                            <li class="flex gap-4 px-5 py-3.5">
                                <time datetime="{{ $kembali->dikembalikan->toIso8601String() }}" class="w-10 shrink-0 pt-px text-[13px] text-tersier tabular-nums">{{ $kembali->dikembalikan->format('H.i') }}</time>
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-utama">{{ $kembali->judul }}</p>
                                    <p class="mt-0.5 text-[13px] text-sekunder">{{ $kembali->kode }}, dari {{ $kembali->nama_anggota }}</p>
                                    <x-keterangan-pinjaman :pinjaman="$kembali" class="mt-1 block" />
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-panel>
        </aside>
    </div>
</x-layout.staf>
