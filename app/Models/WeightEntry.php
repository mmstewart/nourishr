<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WeightEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'date',
        'user_id',
        'weight',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'float',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
