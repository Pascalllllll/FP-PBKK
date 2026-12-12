<?php

namespace App\Http\Requests;

use App\Models\Anggota;
use App\Support\Normalisasi;
use App\Support\Waktu;
use Closure;

class AnggotaRequest extends FormulirStafRequest
{
    protected function prepareForValidation(): void
    {
        $this->errorBag = $this->isMethod('PUT') ? 'ubahAnggota' : 'tambahAnggota';
    }

    public function rules(): array
    {
        $rules = [
            'nama' => ['required', 'string', 'max:120'],
            'berlaku_sampai' => ['required', 'date_format:Y-m-d'],
            'email' => ['nullable', 'email', 'max:120'],
            'telepon' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s-]+$/'],
        ];
        if ($this->isMethod('POST')) {
            $rules['nomor'] = ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9.-]+$/', function (string $attribute, mixed $value, Closure $fail) {
                if (Anggota::where('nomor_normal', Normalisasi::identitas($value))->exists()) {
                    $fail('Nomor anggota sudah dipakai.');
                }
            }];
            $rules['berlaku_sampai'][] = 'after_or_equal:'.Waktu::hariIni()->toDateString();
        }

        return $rules;
    }
}
