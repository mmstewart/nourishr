<?php

namespace App\Http\Middleware;

use App\Services\CoachService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCoachIsEnabled
{
    public function __construct(private CoachService $coach) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->coach->isEnabled(), 404);

        return $next($request);
    }
}
