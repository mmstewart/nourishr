<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFeedbackRequest;
use App\Mail\FeedbackNotification;
use App\Mail\FeedbackReceived;
use App\Models\Feedback;
use Illuminate\Support\Facades\Mail;
use Throwable;

class FeedbackController extends Controller
{
    public function __invoke(StoreFeedbackRequest $request)
    {
        $message = 'Thanks for reaching out! We really value your thoughts. If your feedback requires a follow-up, someone from our team will get back to you within 24 hours.';

        if ($request->filled('phone_number')) {
            return to_route('dashboard')->with('success', $message);
        }

        $validated = $request->validated();

        $feedback = Feedback::create([
            ...$validated,
            'name' => $request->user()->name,
            'email' => $request->user()->email,
        ]);

        try {
            Mail::to(config('mail.contact_address'))->send(new FeedbackNotification($feedback));
            Mail::to($request->user()->email)->send(new FeedbackReceived($feedback));
        } catch (Throwable $e) {
            report($e);
        }

        return to_route('dashboard')->with('success', $message);
    }
}
