<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreNutritionEntryRequest extends FormRequest
{
    public function rules()
    {
        return [
            'date' => ['required', 'date', 'before_or_equal:today'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.fdc_id' => ['nullable', 'integer'],
            'entries.*.barcode' => ['nullable', 'string', 'regex:/^[0-9]{6,32}$/'],
            'entries.*.meal_type' => ['required', 'in:breakfast,lunch,dinner,snack'],
            'entries.*.food_item' => ['required', 'string', 'max:255'],
            'entries.*.serving_size' => ['nullable', 'string', 'max:255'],
            'entries.*.calories' => ['required', 'integer', 'min:0'],
            'entries.*.protein' => ['required', 'decimal:0,2', 'min:0'],
            'entries.*.carbohydrates' => ['required', 'decimal:0,2', 'min:0'],
            'entries.*.fats' => ['required', 'decimal:0,2', 'min:0'],
            'entries.*.quantity' => ['required', 'decimal:0,2', 'min:0.25'],
        ];
    }
}
