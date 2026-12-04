<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WeeklyGoal extends Model
{
    use HasFactory;

    public $timestamps = false;

    /**
     * Users under 18 can't choose weight-loss goals: calorie deficits aren't
     * appropriate without a doctor's guidance while still growing.
     */
    #[Scope]
    protected function availableFor(Builder $query, User $user): Builder
    {
        return $user->isMinor()
            ? $query->where('daily_calorie_adjustment', '>=', 0)
            : $query;
    }
}
