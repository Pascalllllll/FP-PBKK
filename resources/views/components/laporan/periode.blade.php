@props(['dari', 'sampai', 'galat', 'rute'])

@php
    $hariIni = \App\Support\DataPerpustakaan::hariIni();
    $bulanLalu = $hariIni->subMonthNoOverflow();
    $pilihan = [
        'Bulan ini' => [$hariIni->startOfMonth(), $hariIni->startOfDay()],
        '30 hari terakhir' => [$hariIni->subDays(29)->startOfDay(), $hariIni->startOfDay()],
        'Bulan lalu' => [$bulanLalu->startOfMonth(), $bulanLalu->endOfMonth()->startOfDay()],
        '3 bulan terakhir' => [$hariIni->subMonthsNoOverflow(2)->startOfMonth(), $hariIni->startOfDay()],
    ];
    $mentah = fn (string $kunci, string $bawaan) => $galat->isNotEmpty() ? (is_string(request($kunci)) ? request($kunci) : '') : $bawaan;
@endphp

<div {{ $attributes->class(['mb-6 flex flex-col gap-4 rounded-panel border border-garis bg-permukaan px-5 py-4 lg:flex-row lg:items-start lg:justify-between']) }}>
    <form method="GET" action="{{ route($rute) }}" data-periksa novalidate class="flex flex-wrap items-start gap-x-3 gap-y-2">
        <x-bidang label="Dari tanggal" untuk="dari" :galat="$galat->first('dari')" class="w-[10.5rem]">
            <x-masukan type="date" id="dari" name="dari" :value="$mentah('dari', $dari->toDateString())" :max="$hariIni->toDateString()" :galat="$galat->first('dari')" required data-pesan-maks="Tanggal tidak boleh melewati hari ini." />
        </x-bidang>
        <x-bidang label="Sampai tanggal" untuk="sampai" :galat="$galat->first('sampai')" class="w-[10.5rem]">
            <x-masukan type="date" id="sampai" name="sampai" :value="$mentah('sampai', $sampai->toDateString())" :max="$hariIni->toDateString()" :galat="$galat->first('sampai')" required data-pesan-maks="Tanggal tidak boleh melewati hari ini." data-tidak-sebelum="dari" data-pesan-rentang="Tanggal akhir harus sama dengan atau setelah tanggal awal." />
        </x-bidang>
        <div class="flex flex-col gap-1.5">
            <span class="invisible text-[13px] font-medium" aria-hidden="true">Tampilkan</span>
            <x-tombol type="submit" varian="sekunder" data-memuat="Memuat…"><span data-label>Tampilkan</span></x-tombol>
        </div>
    </form>

    <div class="flex flex-col gap-1.5">
        <span id="periode-cepat" class="text-[13px] font-medium text-utama">Periode cepat</span>
        <nav aria-labelledby="periode-cepat" class="flex min-h-10 flex-wrap items-center gap-1 pointer-coarse:min-h-11">
            @foreach ($pilihan as $label => [$awal, $akhir])
                <x-item-subnav :href="route($rute, ['dari' => $awal->toDateString(), 'sampai' => $akhir->toDateString()])" :aktif="$galat->isEmpty() && $dari->isSameDay($awal) && $sampai->isSameDay($akhir)">{{ $label }}</x-item-subnav>
            @endforeach
        </nav>
    </div>
</div>

@if ($galat->isNotEmpty())
    <x-pemberitahuan nada="bahaya" judul="Rentang tanggal belum bisa dipakai." class="-mt-2 mb-6">
        Laporan di bawah memakai bulan ini. Perbaiki tanggal yang ditandai, lalu tampilkan lagi.
    </x-pemberitahuan>
@endif
