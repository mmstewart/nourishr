<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFeedbackRequest extends FormRequest
{
    public function rules()
    {
        return [
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ];
    }
}
