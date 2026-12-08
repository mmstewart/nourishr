<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class CoachDataAccessController extends Controller
{
    /**
     * Turn the coach's access to the user's own meals, weights, and goals on or off.
     */
    public function __invoke(Request $request)
    {
        $validated = $request->validate(['enabled' => ['required', 'boolean']]);

        $request->user()->update(['coach_data_access' => $validated['enabled']]);

        return to_route('coach');
    }
}
