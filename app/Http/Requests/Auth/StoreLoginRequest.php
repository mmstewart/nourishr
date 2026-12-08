<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Email;

class StoreLoginRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['email' => strtolower((string) $this->input('email'))]);
    }

    public function rules()
    {
        return [
            'email' => ['required', 'string', 'lowercase', Email::default(), 'max:255'],
            'password' => ['required', 'string'],
        ];
    }
}
