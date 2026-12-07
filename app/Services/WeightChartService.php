<?php

namespace App\Services;

use App\Models\User;
use App\Models\WeightEntry;

class WeightChartService
{
    public const RANGES = ['7', '30', '90', '365', 'all'];

    /**
     * Build the weight chart points for a user over a range ('7', '30', '90', '365' or 'all').
     * Days without an entry carry the previous weight forward; long ranges are sampled
     * down to about 50 points.
     *
     * @return array<int, array{date: string, weight: float}>
     */
    public function build(User $user, string $range): array
    {
        $weightGoal = $user->weightGoal()->firstOrFail();

        $userNow = now()->tz($user->timezone ?? config('app.timezone_display'))->startOfDay();

        $journeyStart = now()->parse($weightGoal->start_date, $userNow->timezone)->startOfDay();

        // Entries logged before the goal was set (backfilled) should still appear on the chart
        $firstEntryDate = WeightEntry::whereUserId($user->id)->min('date');

        if ($firstEntryDate) {
            $firstEntryStart = now()->parse($firstEntryDate, $userNow->timezone)->startOfDay();

            if ($firstEntryStart->lt($journeyStart)) {
                $journeyStart = $firstEntryStart;
            }
        }

        // 1. Determine chart bounds
        $requestedStart = $range === 'all'
            ? $journeyStart->copy()
            : $userNow->copy()->subDays((int) $range - 1);

        $chartStart = $requestedStart->lt($journeyStart) ? $journeyStart->copy() : $requestedStart;

        // 2. Fetch data
        $chartEntries = WeightEntry::whereUserId($user->id)
            ->where('date', '>=', $chartStart->format('Y-m-d'))
            ->get()
            ->keyBy('date');

        $lastWeight = (float) (WeightEntry::whereUserId($user->id)
            ->where('date', '<', $chartStart->format('Y-m-d'))
            ->latest('date')
            ->value('weight') ?? $weightGoal->start_weight);

        // 3. Generate chart points
        $chartData = [];
        $totalDays = $chartStart->diffInDays($userNow);
        $step = ($totalDays > 30) ? (int) ceil($totalDays / 50) : 1;

        $pointer = $chartStart->copy();

        // Loop until we reach the day BEFORE today
        while ($pointer->lt($userNow)) {
            $day = $pointer->format('Y-m-d');

            if ($chartEntries->has($day)) {
                $lastWeight = (float) $chartEntries[$day]->weight;
            }

            $chartData[] = [
                'date' => $pointer->format('M d'),
                'weight' => $lastWeight,
            ];

            $pointer->addDays($step);
        }

        if ($chartEntries->has($userNow->format('Y-m-d'))) {
            $lastWeight = (float) $chartEntries[$userNow->format('Y-m-d')]->weight;
        }

        $chartData[] = [
            'date' => $userNow->format('M d'),
            'weight' => $lastWeight,
        ];

        return $chartData;
    }
}
