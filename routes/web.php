<?php

use App\Http\Controllers\CoachController;
use App\Http\Controllers\CoachDataAccessController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\FoodFactsController;
use App\Http\Controllers\NutritionEntryController;
use App\Http\Controllers\WeightEntryController;
use App\Models\User;
use App\Services\LocationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', fn() => Inertia::render('Welcome', [
    'canRegister' => Features::enabled(Features::registration()),
]))->name('home');

Route::get('countries/{country}/timezones', function ($country) {
    abort_if(!preg_match('/^[A-Z]{2}$/', $country), 422);

    return response()->json(LocationService::getTimezonesForCountry($country));
});

Route::get('contact', fn() => Inertia::render('Contact'))->name('contact');
Route::post('contact', ContactController::class)->middleware('throttle:6,1')->name('contact.store');
Route::get('privacy-policy', fn() => Inertia::render('PrivacyPolicy'))->name('privacy-policy');
Route::get('terms-of-use', fn() => Inertia::render('TermsOfUse'))->name('terms-of-use');

Route::middleware(['auth', 'setup.incomplete', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('feedback', fn() => Inertia::render('Feedback'))->name('feedback');
    Route::post('feedback', FeedbackController::class)->middleware('throttle:6,1')->name('feedback.store');
    Route::get('foodfacts', FoodFactsController::class)->name('foodfacts');
    Route::resource('nutrition-entries', NutritionEntryController::class);
    Route::resource('weight-entries', WeightEntryController::class)->except(['show', 'destroy']);;

    Route::middleware('coach.enabled')->group(function () {
        Route::get('coach', [CoachController::class, 'index'])->name('coach');
        Route::post('coach', [CoachController::class, 'store'])->middleware('throttle:10,1')->name('coach.ask');
        Route::put('coach/data-access', CoachDataAccessController::class)->name('coach.data-access');
    });
});

Route::post('impersonate/{user}', function (Request $request, User $user) {
    abort_if($request->session()->has('impersonator_id'), 403, 'Already impersonating.');

    Log::warning('Admin impersonation started', [
        'admin_id' => $request->user()->id,
        'target_id' => $user->id,
        'ip' => $request->ip(),
    ]);

    $adminId = $request->user()->id;

    Auth::login($user);
    $request->session()->regenerate();
    $request->session()->put('impersonator_id', $adminId);

    return to_route('dashboard');
})->whereNumber('user')->middleware(['auth', 'can:impersonate,user'])->name('impersonate');

Route::post('impersonate/stop', function (Request $request) {
    $adminId = $request->session()->pull('impersonator_id');
    $admin = $adminId ? User::find($adminId) : null;

    abort_unless($admin, 403);

    Log::warning('Admin impersonation ended', [
        'admin_id' => $admin->id,
        'target_id' => $request->user()->id,
        'ip' => $request->ip(),
    ]);

    Auth::login($admin);
    $request->session()->regenerate();

    return to_route('dashboard');
})->middleware('auth')->name('impersonate.stop');

require __DIR__ . '/settings.php';
require __DIR__ . '/auth.php';
