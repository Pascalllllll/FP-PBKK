@props(['judul' => null, 'deskripsi' => null])

<!DOCTYPE html>
<html lang="id" data-theme="terang">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <title>{{ $judul ? $judul.' | Ruang Pustaka' : 'Ruang Pustaka' }}</title>
    @if ($deskripsi)
        <meta name="description" content="{{ $deskripsi }}">
    @endif
    <script>
        (() => {
            let pilihan = null;
            try { pilihan = localStorage.getItem('rp-tema'); } catch (e) {}
            const gelap = pilihan ? pilihan === 'gelap' : matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.dataset.theme = gelap ? 'gelap' : 'terang';
        })();
    </script>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script type="speculationrules">
        {"prefetch": [{"where": {"and": [{"href_matches": "/*"}, {"not": {"selector_matches": "[data-tanpa-prefetch], [rel~=nofollow]"}}]}, "eagerness": "moderate"}]}
    </script>
</head>
<body {{ $attributes->class(['min-h-dvh bg-kanvas text-utama']) }}>
    <a href="#konten" class="sr-only z-50 rounded-kontrol bg-tombol-primer px-4 py-2 text-sm text-pada-primer focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Lewati ke konten utama</a>

    {{ $slot }}

    <div
        data-umumkan
        role="status"
        aria-live="polite"
        class="pointer-events-none fixed bottom-[max(1.5rem,env(safe-area-inset-bottom))] left-1/2 z-50 max-w-[calc(100%-2rem)] -translate-x-1/2 translate-y-2 rounded-kontrol bg-tombol-primer px-4 py-2.5 text-sm text-pada-primer opacity-0 shadow-dialog transition-[opacity,translate] duration-200 data-tampil:translate-y-0 data-tampil:opacity-100"
    ></div>
</body>
</html>
