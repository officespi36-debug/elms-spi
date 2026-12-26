<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The numbers in the student's frame (bell, badges, "continue" link) take about 17 queries, or
     * 2.4 s on production. A page shows the last known ones at once and they are read again after the
     * page was sent. A change by the student or a teacher forgets them, so that is seen right away.
     */
    public const KEEP_SECONDS = 6 * 3600;

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, \Closure $next)
    {
        $locale = $request->cookie('elms_lang') ?? ($_COOKIE['elms_lang'] ?? session('elms_lang', 'km'));
        if (in_array($locale, ['km', 'en'])) {
            app()->setLocale($locale);
        }

        return parent::handle($request, $next);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $botToken = config('services.telegram.bot_token');
        $botId = config('services.telegram.bot_id');
        if (!$botId && !empty($botToken) && str_contains((string) $botToken, ':')) {
            $parts = explode(':', (string) $botToken);
            $botId = $parts[0] ?? '9048704504';
        }

        $locale = $request->cookie('elms_lang') ?? ($_COOKIE['elms_lang'] ?? session('elms_lang', 'km'));
        if (in_array($locale, ['km', 'en'])) {
            app()->setLocale($locale);
        }

        $user = $request->user();
        if ($user) {
            $isFakerHane = (
                (!empty($user->name) && (stripos($user->name, 'Hane') !== false || stripos($user->name, 'camryn') !== false)) ||
                (!empty($user->email) && (stripos($user->email, 'hanecamryn') !== false || stripos($user->email, 'example.com') !== false)) ||
                (!empty($user->avatar) && (stripos((string)$user->avatar, 'hane') !== false || stripos((string)$user->avatar, 'camryn') !== false))
            );

            if ($isFakerHane) {
                $targetEmail = 'kosalsensok@gmail.com';
                if (\App\Models\User::where('email', $targetEmail)->where('id', '!=', $user->id)->exists()) {
                    $targetEmail = 'kosalsensok582@gmail.com';
                }
                $user->update([
                    'name'         => 'kosal sensok',
                    'name_kh'      => 'កុសល សែនសុខ',
                    'email'        => $targetEmail,
                    'avatar'       => null,
                    'student_code' => $user->student_code ?: 'SPI-2026-001',
                ]);
                $user->refresh();
            }
        }

        return [
            ...parent::share($request),
            'locale' => app()->getLocale(),
            'auth' => [
                'user' => $user,
            ],
            'student_permissions' => fn () => $user && ($user->role === 'student' || empty($user->role))
                ? \App\Models\Setting::rolePermissions('student')
                : null,
            'teacher_permissions' => fn () => $user?->role === 'teacher' ? \App\Models\Setting::rolePermissions('teacher') : null,
            'admin_access' => fn () => $user?->role === 'admin'
                ? array_diff_key(\App\Support\AdminAccess::of($user), ['faculty_id' => 0]) + ['faculty' => \App\Support\AdminAccess::facultyName($user)]
                : null,
            // null (no badges) when it cannot be read; the page itself still opens.
            'admin_inbox' => fn () => $user?->role === 'admin' ? rescue(fn () => \App\Services\AdminInboxService::for($user)) : null,
            'teacher_inbox' => fn () => $user?->role === 'teacher'
                ? rescue(fn () => \App\Services\TeacherInboxService::for($user->id))
                : null,
            // The account menu shows it on every page; majors rarely change.
            'student_major' => fn () => $user?->major_id && ($user->role === 'student' || empty($user->role))
                ? \Illuminate\Support\Facades\Cache::remember("major.{$user->major_id}.names", 600, fn () => rescue(
                    fn () => \App\Models\Major::whereKey($user->major_id)->first(['name', 'name_kh'])?->only(['name', 'name_kh'])
                ))
                : null,
            'student_notifications' => fn () => $user && ($user->role === 'student' || empty($user->role))
                ? \App\Services\StudentNotificationService::getForUser($user)
                : ['items' => [], 'unread_count' => 0],
            'enrolled_courses_count' => fn () => $user && ($user->role === 'student' || empty($user->role))
                ? \Illuminate\Support\Facades\Cache::flexible("student.{$user->id}.enrolled_count", [20, self::KEEP_SECONDS], function () use ($user) {
                    try {
                        return \App\Models\Enrollment::where('student_id', $user->id)
                            ->whereIn('status', ['active', 'completed'])
                            ->whereHas('course', fn ($q) => $q->where('status', 'published'))
                            ->count();
                    } catch (\Throwable $e) {
                        return 0;
                    }
                })
                : 0,
            'continue_learning_url' => fn () => $user && ($user->role === 'student' || empty($user->role))
                ? $this->continueLearningUrl($user)
                : self::CONTINUE_PAGE,
            'new_enrollments_count' => fn () => $user && ($user->role === 'student' || empty($user->role))
                ? \Illuminate\Support\Facades\Cache::flexible("student.{$user->id}.new_enrollments", [30, self::KEEP_SECONDS], function () use ($user) {
                    try {
                        if (!\Illuminate\Support\Facades\Schema::hasColumn('enrollments', 'seen_at')) {
                            return 0;
                        }
                        return \App\Models\Enrollment::where('student_id', $user->id)
                            ->where('status', 'active')
                            ->whereNull('seen_at')
                            ->count();
                    } catch (\Throwable $e) {
                        return 0;
                    }
                })
                : 0,
            'telegram' => [
                'bot_username' => config('services.telegram.bot_username') ?: 'elms_verification_bot',
                'bot_id' => $botId ?? '9048704504',
                'is_configured' => true,
            ],
            'clerk' => [
                'publishable_key' => config('services.clerk.publishable_key') ?? env('VITE_CLERK_PUBLISHABLE_KEY'),
                'app_id' => config('services.clerk.app_id') ?? env('CLERK_APP_ID', 'app_3HuqsrwyUIBYDv90aKgOiwfsKkx'),
                'is_configured' => !empty(config('services.clerk.publishable_key') ?? env('VITE_CLERK_PUBLISHABLE_KEY')),
            ],
            // Sent with partial reloads too; otherwise the page keeps the old message and shows it again.
            'flash' => Inertia::always(fn () => [
                'success'           => $request->session()->get('success'),
                'error'             => $request->session()->get('error'),
                'info'              => $request->session()->get('info'),
                'warning'           => $request->session()->get('warning'),
                'status'            => $request->session()->get('status'),
                'message'           => $request->session()->get('message'),
                'sent_to_telegram'  => $request->session()->get('sent_to_telegram'),
                'has_telegram'      => $request->session()->get('has_telegram'),
                'link_telegram_url' => $request->session()->get('link_telegram_url') ?? $request->session()->get('telegram_url'),
                'telegram_url'      => $request->session()->get('link_telegram_url') ?? $request->session()->get('telegram_url'),
                'telegram_bot_name' => $request->session()->get('telegram_bot_name'),
                'reset_user'        => $request->session()->get('reset_user'),
            ]),
        ];
    }

    /** This page finds the student's next lesson itself. */
    private const CONTINUE_PAGE = '/student/my-courses/current';

    /**
     * The address of the student's next lesson. Finding it takes about 17 queries, so when nothing is
     * stored yet (after a deploy or a change) it is looked up after the page was sent.
     */
    private function continueLearningUrl(\App\Models\User $user): string
    {
        $key = "student.{$user->id}.continue_learning_url";
        $find = fn () => \Illuminate\Support\Facades\Cache::flexible($key, [60, self::KEEP_SECONDS], function () use ($user) {
            try {
                $resolved = app(\App\Services\ContinueLearningService::class)->resolve($user);
                if ($resolved && !empty($resolved['course']) && !empty($resolved['lesson'])) {
                    return "/student/my-courses/{$resolved['course']->id}/lessons/{$resolved['lesson']->id}";
                }
            } catch (\Throwable $e) {
            }

            return self::CONTINUE_PAGE;
        });

        if (\Illuminate\Support\Facades\Cache::has($key)) {
            return $find();
        }
        defer(fn () => $find());

        return self::CONTINUE_PAGE;
    }
}
