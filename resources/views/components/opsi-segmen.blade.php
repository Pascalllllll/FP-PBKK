@props(['name', 'opsi' => [], 'nilai' => null, 'label' => null, 'galat' => null, 'wajib' => false])

<fieldset {{ $attributes->class(['min-w-0']) }}>
    @if ($label)
        <legend class="mb-2 text-[13px] font-medium text-utama">{{ $label }}</legend>
    @endif
    <div class="inline-flex max-w-full flex-wrap items-center gap-0.5 rounded-kontrol border border-garis bg-lembut p-0.5">
        @foreach ($opsi as $nilaiOpsi => $teks)
            <label class="relative">
                <input
                    type="radio"
                    name="{{ $name }}"
                    value="{{ $nilaiOpsi }}"
                    class="peer sr-only"
                    @checked((string) $nilai === (string) $nilaiOpsi)
                    @required($wajib)
                    @if ($galat) aria-invalid="true" @endif
                >
                <span class="inline-flex h-8 items-center rounded-[5px] px-3.5 text-sm text-sekunder transition-colors duration-150 hover:text-utama peer-checked:bg-permukaan peer-checked:text-utama peer-checked:shadow-panel peer-focus-visible:outline-2 peer-focus-visible:outline-offset-1 peer-focus-visible:outline-fokus pointer-coarse:h-10">{{ $teks }}</span>
            </label>
        @endforeach
    </div>
    <p data-galat-untuk="{{ $name }}" class="mt-1.5 text-xs text-status-bahaya" @if (! $galat) hidden @endif>{{ $galat }}</p>
</fieldset>
