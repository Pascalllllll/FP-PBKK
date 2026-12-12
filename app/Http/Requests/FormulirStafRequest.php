<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class FormulirStafRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->aktif ?? false;
    }
}
