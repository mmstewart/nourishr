<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WeightEntryRequest extends FormRequest
{
    public function rules()
    {
        return [
            'date' => [
                'required',
                'date',
                'before_or_equal:today',
                Rule::unique('weight_entries')
                    ->where('user_id', $this->user()->id)
                    ->ignore($this->route('weight_entry')),
            ],
            'weight' => ['required', 'decimal:0,2', 'min:30', 'max:999'],
        ];
    }
}
