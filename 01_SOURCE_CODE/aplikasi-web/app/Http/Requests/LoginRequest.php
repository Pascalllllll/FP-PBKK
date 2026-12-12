<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['nama_pengguna' => ['required', 'string', 'max:60'], 'kata_sandi' => ['required', 'string', 'max:1000']];
    }
}
