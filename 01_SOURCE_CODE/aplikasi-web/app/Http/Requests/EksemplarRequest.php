<?php

namespace App\Http\Requests;

use App\Models\Eksemplar;
use App\Support\Normalisasi;
use Closure;

class EksemplarRequest extends FormulirStafRequest
{
    protected $errorBag = 'tambahEksemplar';

    public function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:30', function (string $attribute, mixed $value, Closure $fail) {
                if (Eksemplar::where('kode_normal', Normalisasi::identitas($value))->exists()) {
                    $fail('Kode sudah dipakai, termasuk di arsip.');
                }
            }],
            'lokasi' => ['required', 'string', 'max:60'],
        ];
    }
}
