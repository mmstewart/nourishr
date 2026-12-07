<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\WeightChartService;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke(WeightChartService $chartService)
    {
        $today = now()->inUserTimezone()->format('Y-m-d');

        $user = auth()->user()->load([
            'weightGoal',
            'nutritionEntries' => fn($query) => $query->where('date', $today)->oldest(),
        ]);

        $latestWeight = $user->currentWeight();

        return Inertia::render('Dashboard', [
            'user' => $user,
            'latestWeight' => $latestWeight,
            'weightChart' => $chartService->build($user, '30'),
            'today' => $today,
        ]);
    }
}
