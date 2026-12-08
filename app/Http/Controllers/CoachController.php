<?php

namespace App\Http\Controllers;

use App\Exceptions\CoachBusyException;
use App\Exceptions\CoachLimitReachedException;
use App\Exceptions\CoachRefusedException;
use App\Exceptions\CoachUnavailableException;
use App\Http\Requests\AskCoachRequest;
use App\Services\CoachService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CoachController extends Controller
{
    public function __construct(private CoachService $coach) {}

    public function index(Request $request)
    {
        return Inertia::render('Coach', [
            'question' => $request->session()->get('coach_question'),
            'answer' => $request->session()->get('coach_answer'),
            'remainingToday' => $this->coach->remainingToday($request->user()),
            'dailyLimit' => $this->coach->dailyLimit(),
            'dataAccess' => (bool) $request->user()->coach_data_access,
        ]);
    }

    public function store(AskCoachRequest $request)
    {
        $question = $request->validated('question');

        try {
            $answer = $this->coach->ask($request->user(), $question);
        } catch (CoachBusyException) {
            return $this->backWithError($question, 'Your last question is still being answered.');
        } catch (CoachLimitReachedException) {
            return $this->backWithError($question, "You've used all {$this->coach->dailyLimit()} coach questions for today. Your questions reset at midnight.");
        } catch (CoachRefusedException) {
            return $this->backWithError($question, "I can't help with that question. Try asking about food, nutrition, or fitness.");
        } catch (CoachUnavailableException) {
            return $this->backWithError($question, 'The coach is unavailable right now. Please try again in a minute.');
        }

        return to_route('coach')
            ->with('coach_question', $question)
            ->with('coach_answer', $answer);
    }

    private function backWithError(string $question, string $message)
    {
        return to_route('coach')
            ->with('coach_question', $question)
            ->with('error', $message);
    }
}
