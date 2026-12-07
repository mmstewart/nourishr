<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\WeightEntryRequest;
use App\Models\WeightEntry;
use App\Services\WeightChartService;
use Inertia\Inertia;

class WeightEntryController extends Controller
{
    public function index(WeightChartService $chartService)
    {
        $this->authorize('viewAny', WeightEntry::class);

        $range = in_array(request()->query('range'), WeightChartService::RANGES, true)
            ? request()->query('range')
            : '7';

        $chartData = $chartService->build(auth()->user(), $range);

        // 5. Cleanup variables for return
        $weightEntries = WeightEntry::whereUserId(auth()->id())
            ->latest('date')
            ->take(50)
            ->get()
            ->map(fn($entry) => [
                'id' => $entry->id,
                'date' => now()->parse($entry->date)->format('F jS, Y'),
                'weight' => $entry->weight,
            ]);

        return Inertia::render('weight-entries/Index', [
            'chartData' => $chartData,
            'weightEntries' => $weightEntries,
            'filters' => ['range' => $range],
        ]);
    }

    public function create()
    {
        $this->authorize('create', WeightEntry::class);

        return Inertia::render('weight-entries/Create');
    }

    public function store(WeightEntryRequest $request)
    {
        $this->authorize('create', WeightEntry::class);

        $validated = $request->validated();

        // One entry per day: logging a weight on a date that already has one replaces it
        $request->user()->weightEntries()->updateOrCreate(
            ['date' => now()->parse($validated['date'])->toDateString()],
            ['weight' => $validated['weight']],
        );

        return to_route('weight-entries.index');
    }

    public function edit(WeightEntry $weightEntry)
    {
        $this->authorize('update', $weightEntry);

        return Inertia::render('weight-entries/Edit', [
            'weightEntry' => $weightEntry,
        ]);
    }

    public function update(WeightEntryRequest $request, WeightEntry $weightEntry)
    {
        $this->authorize('update', $weightEntry);

        $validated = $request->validated();

        $weightEntry->update($validated);

        return to_route('weight-entries.index');
    }
}
