<?php

namespace App\Http\Middleware;

use App\Services\OnboardingService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A dashboard opens after the first questions of its role were answered, or put off until the next sign-in. */
class AskFirstQuestions
{
    public function __construct(private OnboardingService $onboarding) {}

    public function handle(Request $request, Closure $next, string $role): Response
    {
        return $request->isMethod('GET') && $this->onboarding->due($request, $role) ? redirect()->route('welcome') : $next($request);
    }
}
