<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWeightGoalRequest;
use Illuminate\Support\Facades\DB;

class SetupWeightGoalController extends Controller
{
    public function __invoke(StoreWeightGoalRequest $request)
    {
        $validated = $request->validated();
        $user = $request->user();

        $date = now()->inUserTimezone()->toDateString();

        DB::transaction(function () use ($user, $validated, $date) {
            $user->weightGoal()->updateOrCreate([], [
                'weekly_goal_id' => $validated['weekly_goal_id'],
                'activity_level_id' => $validated['activity_level_id'],
                'start_weight' => $validated['current_weight'],
                'current_weight' => $validated['current_weight'],
                'goal_weight' => $validated['goal_weight'],
                'start_date' => $date,
            ]);

            $user->weightEntries()->updateOrCreate(
                ['date' => $date],
                ['weight' => $validated['current_weight']],
            );
        });

        return to_route('setup');
    }
}
