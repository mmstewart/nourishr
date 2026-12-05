<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Appends([
    'bmr',
    'carb_grams',
    'fat_grams',
    'maintenance_calories',
    'protein_grams',
    'target_calories',
])]
#[Hidden(['user', 'activityLevel', 'weeklyGoal'])]
#[Fillable([
    'activity_level_id',
    'current_weight',
    'goal_weight',
    'start_weight',
    'start_date',
    'user_id',
    'weekly_goal_id',
])]
class WeightGoal extends Model
{
    use HasFactory;

    /**
     * A weight-loss target never goes below this many calories a day (or below
     * maintenance, if maintenance is already lower). Very low intakes need
     * medical supervision.
     */
    public const MIN_TARGET_CALORIES = 1200;

    protected function casts(): array
    {
        return [
            'start_weight' => 'float',
            'current_weight' => 'float',
            'goal_weight' => 'float',
        ];
    }

    public function activityLevel()
    {
        return $this->belongsTo(ActivityLevel::class);
    }

    public function weeklyGoal()
    {
        return $this->belongsTo(WeeklyGoal::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Cached per instance: BMR is read several times when the calorie and macro
     * targets are serialized, and each read would otherwise query weight entries.
     */
    protected ?float $resolvedCurrentWeight = null;

    public function currentWeight(): float
    {
        return $this->resolvedCurrentWeight ??= $this->user->currentWeight() ?? (float) $this->start_weight;
    }

    public function getBMRAttribute()
    {
        // Mifflin-St Jeor Equation
        $gender = $this->user->gender === 'male' ? 5 : -161;

        $heightInCM = $this->user->height_inches * 2.54;

        $weightInKG = $this->currentWeight() / 2.20462;

        return round((10 * $weightInKG) + (6.25 * $heightInCM) - (5 * $this->user->age) + $gender);
    }

    public function getCarbGramsAttribute()
    {
        // MFP Default: 50% of target calories (USDA (United States Department of Agriculture) guidelines)
        return round(($this->target_calories * 0.50) / 4);
    }

    public function getDailyAdjustmentAttribute()
    {
        $adjustment = $this->weeklyGoal?->daily_calorie_adjustment ?? 0;

        // No calorie deficit for users under 18, even if an older goal asked for one.
        if ($this->user?->isMinor() && $adjustment < 0) {
            return 0;
        }

        return $adjustment;
    }

    public function getFatGramsAttribute()
    {
        // MFP Default: 30% of target calories (USDA (United States Department of Agriculture) guidelines)
        return round(($this->target_calories * 0.30) / 9);
    }

    public function getMaintenanceCaloriesAttribute()
    {
        return round($this->bmr * $this->activityLevel->multiplier);
    }

    public function getProteinGramsAttribute()
    {
        // MFP Default: 20% of target calories (USDA (United States Department of Agriculture) guidelines)
        return round(($this->target_calories * 0.20) / 4);
    }

    public function getTargetCaloriesAttribute()
    {
        $target = $this->maintenance_calories + $this->daily_adjustment;

        if ($this->daily_adjustment < 0) {
            $floor = min(self::MIN_TARGET_CALORIES, $this->maintenance_calories);
            $target = max($target, $floor);
        }

        return $target;
    }
}
