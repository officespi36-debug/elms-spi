<?php

namespace App\Http\Controllers;

use App\Services\OnboardingService;
use App\Services\PersonalPlanService;
use App\Services\StartPlanService;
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

    public function store(Request $request, StartPlanService $start): RedirectResponse
    {
        abort_unless($this->may($request), 403);
        $this->onboarding->save($request->user(), $request->only(['program', 'goal', 'level', 'hours', 'help', 'feature']));

        $student = $request->user()->role === 'student';
        if ($student) {
            $start->again($request->user());
        }

        return redirect()->route($student ? 'welcome.ready' : $request->user()->role.'.dashboard');
    }

    /** What was arranged from the answers; the page asks the AI itself, so that it is on the screen at once. */
    public function ready(Request $request, StartPlanService $start, PersonalPlanService $plan): Response|RedirectResponse
    {
        $student = $request->user();
        $steps = $student->role === 'student' ? (rescue(fn () => $start->cards($student), []) ?: $plan->of($student)) : [];
        if (! $steps) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('Welcome/Ready', [
            'steps' => $steps,
            'size' => $start->size($student),
            'ask' => rescue(fn () => $start->wanted($student), false),
            'answers' => array_values(array_map(fn (array $row) => $row['key'] === 'hours'
                ? ['km' => $row['answer']['km'].'ក្នុងមួយសប្តាហ៍', 'en' => $row['answer']['en'].' a week'] + $row['answer'] + ['key' => 'hours'] : $row['answer'] + ['key' => $row['key']],
                array_filter($this->onboarding->summary($student), fn (array $row) => $row['answer'] !== null))),
        ]);
    }

    public function arrange(Request $request, StartPlanService $start): RedirectResponse
    {
        abort_unless($request->user()->role === 'student' && $request->user()->is_active, 403);
        rescue(fn () => $start->make($request->user()));

        return redirect()->route('welcome.ready');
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
