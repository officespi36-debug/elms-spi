<?php

namespace App\Http\Controllers;

use App\Services\OnboardingService;
use App\Services\TelegramProfile;
use App\Support\AdminAccess;
use App\Support\SignedIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The first questions after signing in. The same page changes the answers later. */
class OnboardingController extends Controller
{
    public function __construct(private OnboardingService $onboarding) {}

    public function show(Request $request): Response|RedirectResponse
    {
        if (! $this->may($request)) {
            return redirect()->route('dashboard');
        }

        $user = $request->user();
        if (TelegramProfile::isPlaceholder($user->name) || ! $user->avatar) {
            app(TelegramProfile::class)->bring($user);
        }

        return Inertia::render('Welcome/Questions', $this->onboarding->page($user) + [
            'person' => TelegramProfile::isPlaceholder($user->name) && ! $user->avatar ? null : SignedIn::person($user),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->may($request), 403);
        $this->onboarding->save($request->user(), $request->only(['program', 'goal', 'level', 'hours', 'help', 'feature']));

        return redirect()->route($request->user()->role.'.dashboard');
    }

    public function later(Request $request): RedirectResponse
    {
        $request->session()->put(OnboardingService::LATER, true);

        return redirect()->route('dashboard');
    }

    /** The answers of an administrator change the whole school, so only full access may give them. */
    private function may(Request $request): bool
    {
        $user = $request->user();

        return $user->is_active && match ($user->role) {
            'student', 'teacher' => true,
            'admin' => AdminAccess::isFull($user),
            default => false,
        };
    }
}
