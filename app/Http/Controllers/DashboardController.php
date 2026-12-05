<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $today = now()->inUserTimezone()->format('Y-m-d');

        $user = auth()->user()->load([
            'weightGoal',
            'nutritionEntries' => fn($query) => $query->where('date', $today),
        ]);

        $latestWeight = $user->currentWeight();

        return Inertia::render('Dashboard', [
            'user' => $user,
            'latestWeight' => $latestWeight,
            'today' => $today,
        ]);
    }
}
