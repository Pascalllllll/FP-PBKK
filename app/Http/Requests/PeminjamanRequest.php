<?php

namespace App\Http\Requests;

class PeminjamanRequest extends FormulirStafRequest
{
    public function rules(): array
    {
        return [
            'anggota' => ['required', 'string', 'max:20'],
            'eksemplar' => ['required', 'string', 'max:30'],
            'id_permintaan' => ['required', 'uuid'],
        ];
    }
}
