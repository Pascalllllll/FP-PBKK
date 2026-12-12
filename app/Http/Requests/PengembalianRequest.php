<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class PengembalianRequest extends FormulirStafRequest
{
    public function rules(): array
    {
        return [
            'eksemplar' => ['required', 'string', 'max:30'],
            'kondisi' => ['required', Rule::in(['normal', 'rusak'])],
            'catatan' => ['nullable', 'required_if:kondisi,rusak', 'string', 'max:500'],
            'id_permintaan' => ['required', 'uuid'],
        ];
    }
}
