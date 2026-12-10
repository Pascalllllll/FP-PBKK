@props(['tersedia' => 0, 'dipinjam' => 0, 'rusak' => 0, 'hilang' => 0, 'ukuran' => 'md', 'maks' => 8])

@php
    $wadah = [
        'sm' => 'h-3.5 gap-[2px]',
        'md' => 'h-[18px] gap-[2px]',
        'lg' => 'h-7 gap-[3px]',
    ][$ukuran];

    $lebar = [
        'sm' => 'w-[4px] rounded-[1px]',
        'md' => 'w-[5px] rounded-[1.5px]',
        'lg' => 'w-[8px] rounded-[2px]',
    ][$ukuran];

    $tinggi = ['h-full', 'h-[88%]', 'h-[95%]', 'h-[82%]', 'h-full', 'h-[91%]', 'h-[85%]', 'h-[97%]'];

    $daftar = array_merge(
        array_fill(0, max(0, (int) $tersedia), 'bg-punggung-tersedia'),
        array_fill(0, max(0, (int) $dipinjam), 'border border-punggung-dipinjam'),
        array_fill(0, max(0, (int) $rusak), 'bg-punggung-rusak'),
        array_fill(0, max(0, (int) $hilang), 'border border-dashed border-punggung-rusak'),
    );

    $lebih = max(0, count($daftar) - $maks);
    $daftar = array_slice($daftar, 0, $maks);
@endphp

<span {{ $attributes->class(['inline-flex shrink-0 items-end', $wadah]) }} aria-hidden="true">
    @forelse ($daftar as $urutan => $kelas)
        <span class="{{ $lebar }} {{ $tinggi[$urutan % count($tinggi)] }} {{ $kelas }}"></span>
    @empty
        <span class="{{ $lebar }} h-full border border-dashed border-garis-kontrol"></span>
    @endforelse
    @if ($lebih > 0)
        <span class="ml-1 self-center text-[11px] leading-none text-tersier">+{{ $lebih }}</span>
    @endif
</span>
