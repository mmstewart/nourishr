<?php

namespace App\Models;

use App\Services\ServingOptionsService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'barcode',
    'calories',
    'carbohydrates',
    'date',
    'fats',
    'fdc_id',
    'food_item',
    'meal_type',
    'protein',
    'quantity',
    'serving_size',
    'user_id',
])]
class NutritionEntry extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'protein' => 'float',
            'carbohydrates' => 'float',
            'fats' => 'float',
            'quantity' => 'float',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Serving sizes for this food from USDA or Open Food Facts, falling back to 100 g.
     */
    public function getServingOptions(): array
    {
        return app(ServingOptionsService::class)->for($this);
    }
}
