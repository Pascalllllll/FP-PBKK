<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

class Sorot
{
    public static function teks(?string $teks, ?string $kueri): HtmlString
    {
        $teks = (string) $teks;
        $kata = collect(preg_split('/\s+/', trim((string) $kueri)))
            ->filter(fn (string $bagian) => mb_strlen($bagian) >= 2)
            ->map(fn (string $bagian) => preg_quote($bagian, '/'));

        if ($kata->isEmpty()) {
            return new HtmlString(e($teks));
        }

        $bagian = preg_split('/('.$kata->implode('|').')/iu', $teks, -1, PREG_SPLIT_DELIM_CAPTURE);

        return new HtmlString(collect($bagian)
            ->map(fn (string $potongan, int $urutan) => $urutan % 2 === 1 ? '<mark>'.e($potongan).'</mark>' : e($potongan))
            ->implode(''));
    }
}
