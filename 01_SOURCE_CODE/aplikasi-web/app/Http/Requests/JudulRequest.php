<?php

namespace App\Http\Requests;

use App\Support\DataPerpustakaan;
use App\Support\Waktu;
use Illuminate\Validation\Rule;

class JudulRequest extends FormulirStafRequest
{
    protected function prepareForValidation(): void
    {
        $this->errorBag = $this->isMethod('PUT') ? 'ubahJudul' : 'tambahJudul';
    }

    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:200'],
            'penulis' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(DataPerpustakaan::kategoriAktif()->all())],
            'isbn' => ['nullable', 'string', 'max:20', 'regex:/^[0-9Xx\s-]+$/'],
            'edisi' => ['nullable', 'string', 'max:60'],
            'penerbit' => ['nullable', 'string', 'max:150'],
            'tahun' => ['nullable', 'integer', 'between:1500,'.Waktu::hariIni()->year],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'konfirmasi_isbn' => ['sometimes', 'boolean'],
        ];
    }
}
