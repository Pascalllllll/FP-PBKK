<?php

namespace App\Http\Requests;

use App\Models\Kategori;
use App\Support\Normalisasi;
use Closure;

class KategoriRequest extends FormulirStafRequest
{
    protected function prepareForValidation(): void
    {
        $this->errorBag = $this->isMethod('PUT') ? 'ubahKategori' : 'tambahKategori';
    }

    public function rules(): array
    {
        return ['nama' => ['required', 'string', 'max:50', function (string $attribute, mixed $value, Closure $fail) {
            $query = Kategori::where('nama_normal', Normalisasi::kategori($value));
            if ($id = $this->route('slug')) {
                $query->whereKeyNot($id);
            }
            if ($query->exists()) {
                $fail('Nama kategori sudah dipakai, termasuk di arsip.');
            }
        }]];
    }
}
