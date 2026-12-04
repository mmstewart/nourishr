<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends FormRequest
{
    public function rules()
    {
        $hasPassword = !is_null($this->user()->password);

        return [
            'current_password' => [
                $hasPassword ? 'required' : 'nullable',
                'string',
                Rule::when($hasPassword, ['current_password']),
            ],
            'new_password' => [
                'required',
                'string',
                Password::min(10)->numbers()->symbols(),
                Rule::when($hasPassword, ['different:current_password']),
                'confirmed',
            ],
        ];
    }
}
