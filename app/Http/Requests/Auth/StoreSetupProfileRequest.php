<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSetupProfileRequest extends FormRequest
{
    public function rules()
    {
        return [
            'dob' => [
                'required',
                'date',
                'after:1900-01-01',
                'before:' . now()->subYears(13)->format('Y-m-d'),
            ],
            'feet' => ['required', 'integer', 'min:1', 'max:8'],
            'inches' => ['required', 'integer', 'min:0', 'max:11'],
            'height_inches' => ['required', 'integer'],
            'gender' => ['required', Rule::in(['male', 'female', 'other'])],
            'country_code' => ['required', 'string', 'regex:/^[A-Z]{2}$/'],
            'timezone' => ['required', 'string', 'timezone:all'],
        ];
    }

    public function messages()
    {
        return [
            'dob.required' => 'Please enter your date of birth.',
            'dob.after' => 'Please enter a valid birth date.',
            'dob.before' => 'You must be at least 13 years old to use Nourishr.',
        ];
    }
}
