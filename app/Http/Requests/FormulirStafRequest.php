<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class FormulirStafRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->aktif ?? false;
    }

    protected function passedValidation(): void
    {
        request()->attributes->set('validation_error_bag', $this->errorBag);
    }
}
