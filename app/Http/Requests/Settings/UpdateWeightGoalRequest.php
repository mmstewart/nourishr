<?php

namespace App\Http\Requests\Settings;

use App\Models\WeeklyGoal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWeightGoalRequest extends FormRequest
{
    public function rules()
    {
        return [
            'weekly_goal_id' => [
                'required',
                'integer',
                // Users under 18 can't choose weight-loss goals.
                Rule::exists('weekly_goals', 'id')->where(
                    fn($q) => $this->user()?->isMinor() ? $q->where('daily_calorie_adjustment', '>=', 0) : $q
                ),
            ],
            'activity_level_id' => ['required', 'integer', Rule::exists('activity_levels', 'id')],
            'goal_weight' => [
                'required',
                'decimal:0,2',
                'min:30',
                'max:999',
                // Users under 18 can't set a goal below their current (latest logged) weight.
                Rule::when($this->user()?->isMinor(), fn() => ['min:' . ($this->user()->currentWeight() ?? 30)]),
            ],
        ];
    }
}
