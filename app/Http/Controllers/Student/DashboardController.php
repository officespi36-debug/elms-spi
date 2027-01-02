<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\AssignmentSubmission;
use App\Models\AttendanceRecord;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Deadline;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Semester;
use App\Models\StudentGoal;
use App\Models\User;
use App\Services\ContinueLearningService;
use App\Services\CourseProgressService;
use App\Services\DashboardAnalyticsService;
use App\Services\StudentNotificationService;
use App\Services\TimetableService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class DashboardController extends Controller
{
    private const DASHBOARD_CACHE_VERSION = 'v27';
    private const DASHBOARD_FRESH_SECONDS = 60;
    private const DASHBOARD_KEEP_SECONDS = 6 * 3600;

    /** @var list<string> parts of the payload being built that the database did not answer for */
    private array $failedParts = [];

    /** A part could not be read. The page must say so: a zero would look like a real number. */
    private function partFailed(string $part, \Throwable $e, User $user): void
    {
        $this->failedParts[] = $part;
        Log::warning("Dashboard {$part} failed: " . $e->getMessage(), ['user_id' => $user->id]);
    }

    /**
     * Build the dashboard payload and store it with the generation it was built for. The
     * generation is read before building, so an invalidation during the build keeps it stale.
     *
     * When the database does not answer for everything, the last complete copy is shown with its
     * time, and nothing is stored, so the next visit asks the database again.
     */
    private function storeDashboardEntry(string $cacheKey, User $user): array
    {
        $gen = Cache::get(DashboardAnalyticsService::dashboardGenerationKey($user->id));
        $time = Cache::get(DashboardAnalyticsService::studyTimeKey($user->id));
        $this->failedParts = [];
        $data = null;
        try {
            $data = $this->buildDashboardPayload($user);
        } catch (\Throwable $e) {
            $this->partFailed('courses', $e, $user);
        }
        if ($data === null || $this->failedParts) {
            $last = Cache::get($cacheKey);
            if (is_array($last['data'] ?? null)) {
                $last['data']['dashboardOldAt'] = $last['at'] * 1000;

                return $last;
            }
            if ($data === null) {
                throw $e;
            }
        }
        $entry = ['data' => $data + ['failedParts' => $this->failedParts], 'gen' => $gen, 'time' => $time, 'at' => now()->getTimestamp()];
        if ($this->failedParts) {
            return $entry;
        }
        Cache::put($cacheKey, $entry, self::DASHBOARD_KEEP_SECONDS);

        return $entry;
    }

    public function index(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $forceFresh = $request->boolean('refresh') || $request->boolean('bust')
            || $request->header('X-Dashboard-Refresh') === '1';
        if ($forceFresh) {
            app(DashboardAnalyticsService::class)->invalidateUserCache($user->id);
        }

        try {
            [$payload, $stale] = $this->resolveDashboardPayload(
                $user,
                $forceFresh,
                true
            );

            // Time-of-day greeting, name and photo always reflect this request, not the stored copy.
            $greeting = $this->resolvePersonalizedKhmerGreeting($user);
            $payload['studentProfile'] = array_merge($payload['studentProfile'] ?? [], [
                'greeting_kh'   => $greeting['personalized'],
                'greeting_en'   => $greeting['personalized_en'],
                'time_greeting' => $greeting['time_greeting'],
                'name'          => $user->name,
                'name_kh'       => $user->name_kh ?: $user->name,
                'email'         => $user->email,
                'avatar'        => $user->avatar ? (str_starts_with($user->avatar, 'http') || str_starts_with($user->avatar, '/') ? $user->avatar : (Storage::disk('public')->exists(ltrim($user->avatar, '/')) ? asset('storage/' . ltrim($user->avatar, '/')) : null)) : null,
                'avatar_url'    => $user->avatar_url,
            ]);
            $payload['skillPractice'] = $this->skillPracticeDashboardData($user);
            $payload['plan'] = app(\App\Services\PersonalPlanService::class)->of($user);
            $payload['dashboardStale'] = $stale;
            // Lets the page notice that it was opened from a stored copy and ask for new numbers.
            $payload['dashboardSentAt'] = now()->getTimestampMs();
            $payload['dashboardUnavailable'] = false;
            $payload += ['dashboardOldAt' => null, 'failedParts' => []];

            // Used by other callers of the payload, not shown on this page.
            unset($payload['enrollments'], $payload['recentActivities'], $payload['studyTimeBreakdown'], $payload['quizPerformance']);

            $response = Inertia::render('Student/Dashboard', $payload);
            if ($forceFresh) {
                $response = $response->toResponse($request);
                $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate');
                $response->headers->set('Pragma', 'no-cache');
            }

            return $response;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Student Dashboard Error: ' . $e->getMessage(), [
                'exception' => $e,
                'user_id'   => $user->id,
            ]);

            return $this->renderFallbackDashboard($user);
        }
    }

    /** A small live skill-practice card, kept outside the expensive dashboard payload cache. */
    private function skillPracticeDashboardData(User $user): array
    {
        $empty = [
            'majorCode' => $user->major?->code ?: '',
            'majorName' => $user->major?->name_kh ?: ($user->major?->name ?: ''),
            'majorNameEn' => $user->major?->name ?: '',
            'majorNameKh' => $user->major?->name_kh ?: ($user->major?->name ?: ''),
            'remaining' => 0,
            'total' => 0,
            'streak' => 0,
            'newCount' => 0,
            'href' => '/student/skill-practice',
        ];
        try {
            return app(\App\Services\SkillPracticeService::class)->card($user);
        } catch (\Throwable $e) {
            Log::warning('Unable to load dashboard skill practice summary: ' . $e->getMessage(), ['user_id' => $user->id]);
            return $empty;
        }
    }

    /** Return [payload, stale] for the dashboard and AI support. Never serve expired data. */
    /**
     * The stored payload, or a new one. After a change to the student's courses, work or results it
     * is always built now. When it is only a minute old or lacks the newest study time, the page may
     * take it as it is ($mayBeOld): it is rebuilt after the response and the page then asks again.
     *
     * @return array{array<string, mixed>, bool} the payload, and whether it is being rebuilt
     */
    public function resolveDashboardPayload(User $user, bool $forceFresh = false, bool $mayBeOld = false): array
    {
        $cacheKey = "student_dashboard_payload_{$user->id}_" . self::DASHBOARD_CACHE_VERSION;
        $entry = $forceFresh ? null : Cache::get($cacheKey);
        if (!is_array($entry['data'] ?? null) || ($entry['gen'] ?? null) !== Cache::get(DashboardAnalyticsService::dashboardGenerationKey($user->id))) {
            return [$this->storeDashboardEntry($cacheKey, $user)['data'], false];
        }
        if (now()->getTimestamp() - $entry['at'] < self::DASHBOARD_FRESH_SECONDS
            && $entry['time'] === Cache::get(DashboardAnalyticsService::studyTimeKey($user->id))) {
            return [$entry['data'], false];
        }
        if (!$mayBeOld) {
            return [$this->storeDashboardEntry($cacheKey, $user)['data'], false];
        }
        // One rebuild at a time.
        if (Cache::add("{$cacheKey}_rebuilding", 1, 20)) {
            defer(function () use ($cacheKey, $user) {
                try {
                    $this->storeDashboardEntry($cacheKey, $user);
                } finally {
                    Cache::forget("{$cacheKey}_rebuilding");
                }
            });
        }

        return [$entry['data'], true];
    }

    /** Builds the whole dashboard payload from the database (~80 queries). */
    protected function buildDashboardPayload(User $user): array
    {
        $progressService = app(CourseProgressService::class);
        $analyticsService = app(DashboardAnalyticsService::class);

        // 1. Academic Term & Welcome Banner Profile from DB
        $academicTerm = $this->resolveActiveAcademicTerm();
        $greetingData = $this->resolvePersonalizedKhmerGreeting($user);
        $studentProfile = [
            'id'           => $user->id,
            'student_id'   => $user->student_code ?: ('SPI-' . str_pad($user->id, 5, '0', STR_PAD_LEFT)),
            'major'        => $user->major?->name_kh ?: ($user->major?->name ?: ''),
            'major_en'     => $user->major?->name ?: '',
            'greeting_kh'  => $greetingData['personalized'],
            'greeting_en'  => $greetingData['personalized_en'],
            'time_greeting'=> $greetingData['time_greeting'],
            'name'         => $user->name,
            'name_kh'      => $user->name_kh ?: $user->name,
            'email'        => $user->email,
            'avatar'       => $user->avatar ? (str_starts_with($user->avatar, 'http') || str_starts_with($user->avatar, '/') ? $user->avatar : asset('storage/' . ltrim($user->avatar, '/'))) : null,
            'avatar_url'   => $user->avatar_url,
        ];

        // 2. Real Enrollments & Course Progress from DB
        $enrollments = Enrollment::where('student_id', $user->id)
            ->whereIn('status', ['active', 'completed'])
            ->whereHas('course', fn ($q) => $q->where('status', 'published'))
            ->select(['id', 'student_id', 'course_id', 'status', 'enrolled_at', 'updated_at'])
            ->with([
                'course:id,title,title_kh,code,teacher_id,major_id,thumbnail',
                'course.teacher:id,name,name_kh,email,avatar',
                'course.major:id,name,name_kh',
                'course.modules:id,course_id,title,kh_title,order',
                'course.modules.lessons:id,module_id,course_id,title,kh_title,order,duration_seconds',
                'course.lessons:id,module_id,course_id,title,kh_title,order,duration_seconds',
            ])
            ->latest('updated_at')
            ->latest('id')
            ->get()->unique('course_id')->values();

        $computedProgress = $progressService->calculateForEnrollments($user, $enrollments);
        $myCoursesList = $this->buildCoursesList($computedProgress, $progressService);

        // 3. Analytics (7D + Quiz Performance) from DB - executed ONCE
        $win7 = $analyticsService->getWindowAnalytics($user, 7);
        $quizPerformanceData = $analyticsService->getQuizPerformance($user);
        $khDays = [
            'Mon' => 'ចន្ទ',
            'Tue' => 'អង្គារ',
            'Wed' => 'ពុធ',
            'Thu' => 'ព្រហ',
            'Fri' => 'សុក្រ',
            'Sat' => 'សៅរ៍',
            'Sun' => 'អាទិត្យ',
        ];
        $series = collect($win7['series'] ?? [])->map(function ($pt) use ($khDays) {
            $lbl = (string) ($pt['label'] ?? '');
            return [
                'date'      => $pt['date'] ?? '',
                'label'     => $lbl,
                'label_km'  => $khDays[$lbl] ?? $lbl,
                'seconds'   => (int) ($pt['seconds'] ?? 0),
                'formatted' => (string) ($pt['formatted'] ?? '0h 0m'),
            ];
        })->values()->all();

        $studyBreakdown = array_merge($win7['breakdown'] ?? [], [
            'series'   => $series,
            'trend'    => $win7['trend'] ?? null,
            'trendPct' => $win7['trendPct'] ?? null,
        ]);

        // 4. Stats Strip computed from DB using pre-computed analytics
        $statsData = $this->computeStats($user, $enrollments, $computedProgress, $win7, $quizPerformanceData);

        $overview = $this->buildOverview($user, $enrollments, $computedProgress);

        // 5. Continue Learning Course (resolved in-memory from $computedProgress without extra queries)
        try {
            $continueCourseData = $this->buildContinueCourse($user, $myCoursesList, $computedProgress, $progressService);
        } catch (\Throwable $e) {
            $this->partFailed('continue', $e, $user);
            $continueCourseData = null;
        }

        // 6. Recent Learning Activities strictly for Auth::user()
        try {
            $recentActivitiesList = $this->buildRecentActivities($user);
        } catch (\Throwable $e) {
            $this->partFailed('activity', $e, $user);
            $recentActivitiesList = [];
        }

        // 7. Upcoming Quizzes & Deadlines from real DB records
        try {
            $upcomingEventsList = $this->buildUpcomingEvents($user, $enrollments);
        } catch (\Throwable $e) {
            $this->partFailed('deadlines', $e, $user);
            $upcomingEventsList = [];
        }

        // 8. Today's Goals strictly from `student_goals` DB table
        try {
            $todayGoalsList = $this->buildTodayGoalsPayload($user);
        } catch (\Throwable $e) {
            $this->partFailed('goals', $e, $user);
            $todayGoalsList = [
                'completedCount' => 0,
                'totalCount'     => 0,
                'percentage'     => 0,
                'items'          => [],
            ];
        }

        // 10. Announcements strictly from `announcements` DB table
        try {
            [$announcementsList, $unreadAnnouncementsCount] = $this->buildAnnouncements($user);
        } catch (\Throwable $e) {
            $this->partFailed('announcements', $e, $user);
            $announcementsList = [];
            $unreadAnnouncementsCount = 0;
        }

        $hasAnyLessonProgress = false;
        try {
            $hasAnyLessonProgress = LessonProgress::where('user_id', $user->id)->exists();
        } catch (\Throwable $e) {
            $this->partFailed('activity', $e, $user);
            $hasAnyLessonProgress = false;
        }

        $hasStudiedBefore = (($statsData['enrolledCount'] ?? 0) > 0) && (
            $hasAnyLessonProgress ||
            ($statsData['inProgressCount'] ?? 0) > 0 ||
            ($statsData['completedCount'] ?? 0) > 0 ||
            !empty($recentActivitiesList) ||
            ($statsData['studyHours'] ?? 0) > 0 ||
            ($statsData['studyMinutes'] ?? 0) > 0
        );

        return [
            'studentProfile'           => $studentProfile,
            'academicTerm'             => $academicTerm,
            'announcements'            => $announcementsList,
            'unreadAnnouncementsCount' => $unreadAnnouncementsCount,
            'attendance'               => $this->buildAttendance($user),
            'hasStudiedBefore'         => $hasStudiedBefore,
            'enrollments'              => $enrollments->map(fn ($e) => [
                'id'        => $e->id,
                'course_id' => $e->course_id,
                'status'    => $e->status,
            ])->values()->all(),
            'stats'                    => $statsData,
            'overview'                 => $overview,
            'continueCourse'           => $continueCourseData,
            'dbCourses'                => $myCoursesList,
            'recentActivities'         => $recentActivitiesList,
            'upcomingEvents'           => $upcomingEventsList,
            'todayGoals'               => $todayGoalsList,
            'studyTimeBreakdown'       => $studyBreakdown,
            'quizPerformance'          => $quizPerformanceData,
        ];
    }

    /** Minimal dashboard when building the real one failed. */
    protected function renderFallbackDashboard(User $user)
    {
        $fallbackGreeting = $this->resolvePersonalizedKhmerGreeting($user);
        return Inertia::render('Student/Dashboard', [
            'dashboardUnavailable' => true,
            'dashboardStale' => false,
            'studentProfile'           => [
                'id'           => $user->id,
                'student_id'   => $user->student_code ?: ('SPI-' . str_pad($user->id, 5, '0', STR_PAD_LEFT)),
                'major'        => $user->major?->name_kh ?: ($user->major?->name ?: ''),
                'major_en'     => $user->major?->name ?: '',
                'greeting_kh'  => $fallbackGreeting['personalized'],
                'greeting_en'  => $fallbackGreeting['personalized_en'],
                'time_greeting'=> $fallbackGreeting['time_greeting'],
                'name'         => $user->name,
                'name_kh'      => $user->name_kh ?: $user->name,
                'email'        => $user->email,
            'avatar'       => $user->avatar ? (str_starts_with($user->avatar, 'http') || str_starts_with($user->avatar, '/') ? $user->avatar : (Storage::disk('public')->exists(ltrim($user->avatar, '/')) ? asset('storage/' . ltrim($user->avatar, '/')) : null)) : null,
                'avatar_url'   => $user->avatar_url,
            ],
            'academicTerm'             => $this->resolveActiveAcademicTerm(),
            'announcements'            => [],
            'unreadAnnouncementsCount' => 0,
            'attendance'               => null,
            'hasStudiedBefore'         => false,
            'enrollments'              => [],
            'stats'                    => [
                'enrolledCount'     => 0,
                'inProgressCount'   => 0,
                'completedCount'    => 0,
                'certificatesCount' => 0,
                'learningTime'      => '0h 0m',
                'studyHours'        => 0,
                'studyMinutes'      => 0,
                'totalSeconds'      => 0,
                'averageScore'      => '—',
                'averageScoreNum'   => 0,
            ],
            'continueCourse'           => null,
            'dbCourses'                => [],
            'recentActivities'         => [],
            'upcomingEvents'           => [],
            'todayGoals'               => ['completedCount' => 0, 'totalCount' => 0, 'percentage' => 0, 'items' => []],
            'studyTimeBreakdown'       => [],
            'quizPerformance'          => ['hasData' => false, 'averageScore' => '—', 'averageScoreNum' => 0],
            'learningOverview'         => ['week' => [], 'last_week' => [], 'month' => []],
        ]);
    }

    /**
     * GET /student/goals
     */
    public function getGoals(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        return response()->json([
            'success'    => true,
            'todayGoals' => $this->buildTodayGoalsPayload($user),
        ]);
    }

    /**
     * POST /student/goals
     */
    public function storeGoal(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'title'        => ['required', 'string', 'max:255'],
            'title_km'     => ['nullable', 'string', 'max:255'],
            'target_route' => ['nullable', 'string', 'max:255'],
        ]);

        $title = trim($validated['title']);
        $titleKm = isset($validated['title_km']) && trim($validated['title_km']) !== ''
            ? trim($validated['title_km'])
            : $title;

        $goal = StudentGoal::create([
            'user_id'      => $user->id,
            'title'        => $title,
            'title_km'     => $titleKm,
            'is_completed' => false,
            'target_route' => $this->normalizeGoalRoute(!empty($validated['target_route']) ? trim((string) $validated['target_route']) : null),
            'goal_date'    => now(DashboardAnalyticsService::TIMEZONE)->toDateString(),
        ]);

        app(DashboardAnalyticsService::class)->invalidateUserCache($user->id);

        return response()->json([
            'success'    => true,
            'goal'       => $this->formatGoal($goal),
            'todayGoals' => $this->buildTodayGoalsPayload($user),
        ], 201);
    }

    /**
     * PATCH /student/goals/{goal}
     */
    public function toggleGoal(Request $request, StudentGoal $goal): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        if ((int) $goal->user_id !== (int) $user->id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        if ($request->has('is_completed')) {
            $goal->is_completed = filter_var($request->input('is_completed'), FILTER_VALIDATE_BOOLEAN);
        } else {
            $goal->is_completed = !$goal->is_completed;
        }

        if ($request->filled('title')) {
            $goal->title = trim((string) $request->input('title'));
        }
        if ($request->filled('title_km')) {
            $goal->title_km = trim((string) $request->input('title_km'));
        }

        $goal->save();
        app(DashboardAnalyticsService::class)->invalidateUserCache($user->id);

        return response()->json([
            'success'    => true,
            'goal'       => $this->formatGoal($goal),
            'todayGoals' => $this->buildTodayGoalsPayload($user),
        ]);
    }

    /**
     * DELETE /student/goals/{goal}
     */
    public function destroyGoal(Request $request, StudentGoal $goal): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        if ((int) $goal->user_id !== (int) $user->id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $goal->delete();
        app(DashboardAnalyticsService::class)->invalidateUserCache($user->id);

        return response()->json([
            'success'    => true,
            'todayGoals' => $this->buildTodayGoalsPayload($user),
        ]);
    }

    /**
     * Compute mathematically consistent real database stats for student dashboard.
     * Strictly from DB via Eloquent for Auth::user() with 0/empty fallbacks.
     */
    public function computeStats(
        User $user,
        ?Collection $enrollments = null,
        ?Collection $computedProgress = null,
        ?array $win7 = null,
        ?array $quizPerformanceData = null
    ): array
    {
        try {
            if ($computedProgress === null) {
                if ($enrollments === null) {
                    $enrollments = Enrollment::where('student_id', $user->id)
                        ->whereIn('status', ['active', 'completed'])
                        ->whereHas('course', fn ($q) => $q->where('status', 'published'))
                        ->with([
                            'course:id,title,teacher_id,major_id',
                            'course.lessons:id,module_id,course_id,title,order,duration_seconds',
                            'course.modules:id,course_id,title,order',
                            'course.modules.lessons:id,module_id,course_id,title,order,duration_seconds',
                        ])
                        ->get();
                }
                $computedProgress = app(CourseProgressService::class)->calculateForEnrollments($user, $enrollments->unique('course_id')->values());
            }

            $enrolledCount = $computedProgress->count();
            $completedCount = $computedProgress->where('state', 'completed')->count();
            $inProgressCount = $computedProgress->where('state', 'in_progress')->count();
        } catch (\Throwable $e) {
            $this->partFailed('courses', $e, $user);
            $enrolledCount = 0;
            $inProgressCount = 0;
            $completedCount = 0;
        }

        try {
            $certsCount = Certificate::where('student_id', $user->id)
                ->where(function ($q) {
                    $q->whereNull('status')->orWhereIn('status', ['valid', 'issued']);
                })
                ->count();
        } catch (\Throwable $e) {
            $this->partFailed('certificates', $e, $user);
            $certsCount = 0;
        }

        $analyticsService = app(DashboardAnalyticsService::class);
        $quiz = $quizPerformanceData ?? $analyticsService->getQuizPerformance($user);
        $win7Data = $win7 ?? $analyticsService->getWindowAnalytics($user, 7);

        $avgScoreNum = $quiz['hasData'] ? (int) $quiz['averageScoreNum'] : 0;
        $avgScoreFormatted = $quiz['hasData'] ? (string) $quiz['averageScore'] : '—';

        $totalSeconds = (int) ($win7Data['totalSeconds'] ?? 0);
        $studyHours = (int) floor($totalSeconds / 3600);
        $studyMinutes = (int) floor(($totalSeconds % 3600) / 60);
        $learningTime = $win7Data['total'] ?? '0h 0m';

        return [
            'enrolledCount'     => (int) $enrolledCount,
            'inProgressCount'   => (int) $inProgressCount,
            'completedCount'    => (int) $completedCount,
            'certificatesCount' => (int) $certsCount,
            'learningTime'      => $learningTime,
            'studyHours'        => (int) $studyHours,
            'studyMinutes'      => (int) $studyMinutes,
            'totalSeconds'      => (int) $totalSeconds,
            'averageScore'      => $avgScoreFormatted,
            'averageScoreNum'   => (int) $avgScoreNum,
        ];
    }

    /**
     * Official JSON API Endpoint for asynchronous loading, skeleton, and count-up animation.
     */
    public function apiStats(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $stats = $this->computeStats($user);

        return response()->json([
            'success' => true,
            'stats'   => $stats,
        ], 200, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }

    protected function hasTableCached(string $table): bool
    {
        static $tables = null;
        if ($tables === null) {
            $tables = Cache::remember('student_dash_schema_tables_v2', 3600, function () {
                $check = [
                    'academic_years',
                    'semesters',
                    'assignment_submissions',
                    'deadlines',
                    'teacher_schedules',
                    'quizzes',
                    'student_goals',
                    'ai_recommendations',
                    'course_materials',
                    'announcements',
                    'study_daily',
                    'attendance_records',
                ];
                $map = [];
                foreach ($check as $t) {
                    $map[$t] = Schema::hasTable($t);
                }
                return $map;
            });
        }
        return $tables[$table] ?? Schema::hasTable($table);
    }

    protected function resolveActiveAcademicTerm(): array
    {
        $year = null;
        $semester = null;

        try {
            // The calendar decides. Several years and semesters can be marked active at once.
            $today = now(DashboardAnalyticsService::TIMEZONE)->toDateString();
            $current = fn ($query) => $query->where('start_date', '<=', $today)->where('end_date', '>=', $today)
                ->orderByDesc('is_active')->orderByDesc('id')->first()
                ?? $query->getModel()->newQuery()->whereNull('start_date')->where('is_active', true)->latest('id')->first();

            if ($this->hasTableCached('semesters')) {
                $semester = $current(Semester::query());
            }
            if ($this->hasTableCached('academic_years')) {
                $year = ($semester ? AcademicYear::find($semester->academic_year_id) : null)
                    ?? $current(AcademicYear::query());
            }
        } catch (\Throwable $e) {
            $year = null;
            $semester = null;
        }

        $yearName = trim((string) ($year?->name ?? ''));
        $semLabel = trim((string) ($semester?->semester_num ?: $semester?->name ?: ''));
        if ($semLabel !== '' && str_contains($semLabel, '—')) {
            $semLabel = trim(explode('—', $semLabel)[0]);
        }

        $enParts = array_values(array_filter([$semLabel, $yearName], fn ($v) => $v !== ''));
        $en = !empty($enParts) ? implode(' • ', $enParts) : '';

        $kmSem = $semLabel !== ''
            ? preg_replace('/Semester\s+(\d+)/i', 'ឆមាសទី $1', $semLabel)
            : '';
        $kmYear = $yearName !== ''
            ? str_replace('Academic Year', 'ឆ្នាំសិក្សា', $yearName)
            : '';

        $kmParts = array_values(array_filter([
            $this->toKhmerDigits($kmSem),
            $this->toKhmerDigits($kmYear),
        ], fn ($v) => $v !== ''));
        $km = !empty($kmParts) ? implode(' • ', $kmParts) : '';

        return [
            'id'           => $year?->id,
            'code'         => $year?->code,
            'name'         => $yearName,
            'semesterName' => $semester?->name,
            'semesterNum'  => $semester?->semester_num,
            'en'           => $en,
            'km'           => $km,
        ];
    }

    protected function toKhmerDigits(string $value): string
    {
        return strtr($value, [
            '0' => '០',
            '1' => '១',
            '2' => '២',
            '3' => '៣',
            '4' => '៤',
            '5' => '៥',
            '6' => '៦',
            '7' => '៧',
            '8' => '៨',
            '9' => '៩',
        ]);
    }

    protected function normalizeThumbnail(?string $thumb): ?string
    {
        $thumb = $thumb ? trim($thumb) : '';
        if ($thumb === '') {
            return null;
        }
        if (str_starts_with($thumb, 'http://') || str_starts_with($thumb, 'https://') || str_starts_with($thumb, '/')) {
            return $thumb;
        }
        $cleanPath = ltrim($thumb, '/');
        return Storage::disk('public')->exists($cleanPath) ? asset('storage/' . $cleanPath) : null;
    }

    protected function buildCoursesList(Collection $computedProgress, CourseProgressService $progressService): array
    {
        $list = [];

        foreach ($computedProgress as $item) {
            /** @var Course $course */
            $course = $item['course'];
            $teacherName = $progressService->cleanTeacherName($course->teacher, $course);
            $teacherNameKh = $progressService->cleanTeacherNameKh($course->teacher, $course);

            $rawState = $item['state'] ?? 'not_started';
            $status = $rawState === 'coming_soon' ? 'no_content' : $rawState;
            $progress = (int) ($item['percent'] ?? 0);

            $titleLower = strtolower($course->title . ' ' . ($course->major->name ?? ''));
            $iconType = 'code';
            $iconColor = 'from-purple-600 to-indigo-600';
            $bgGradient = 'from-indigo-50 to-purple-50 dark:from-indigo-950/40 dark:to-purple-950/40';

            if (str_contains($titleLower, 'english') || str_contains($titleLower, 'language') || str_contains($titleLower, 'literature')) {
                $iconType = 'english';
                $iconColor = 'from-amber-500 to-orange-600';
                $bgGradient = 'from-amber-50 to-orange-50 dark:from-amber-950/40 dark:to-orange-950/40';
            } elseif (str_contains($titleLower, 'agronomy') || str_contains($titleLower, 'crop') || str_contains($titleLower, 'plant') || str_contains($titleLower, 'agriculture')) {
                $iconType = 'agriculture';
                $iconColor = 'from-emerald-500 to-teal-600';
                $bgGradient = 'from-emerald-50 to-teal-50 dark:from-emerald-950/40 dark:to-teal-950/40';
            } elseif (str_contains($titleLower, 'tourism') || str_contains($titleLower, 'hotel') || str_contains($titleLower, 'hospitality') || str_contains($titleLower, 'eco')) {
                $iconType = 'tourism';
                $iconColor = 'from-cyan-500 to-blue-600';
                $bgGradient = 'from-cyan-50 to-blue-50 dark:from-cyan-950/40 dark:to-blue-950/40';
            } elseif (str_contains($titleLower, 'social') || str_contains($titleLower, 'community')) {
                $iconType = 'social_work';
                $iconColor = 'from-rose-500 to-pink-600';
                $bgGradient = 'from-rose-50 to-pink-50 dark:from-rose-950/40 dark:to-pink-950/40';
            } elseif (str_contains($titleLower, 'database') || str_contains($titleLower, 'sql')) {
                $iconType = 'db';
                $iconColor = 'from-blue-600 to-indigo-600';
                $bgGradient = 'from-blue-50 to-indigo-50 dark:from-blue-950/40 dark:to-indigo-950/40';
            } elseif (str_contains($titleLower, 'design') || str_contains($titleLower, 'ui')) {
                $iconType = 'design';
                $iconColor = 'from-pink-500 to-purple-600';
                $bgGradient = 'from-pink-50 to-purple-50 dark:from-pink-950/40 dark:to-purple-950/40';
            }

            $currentLesson = $item['current_lesson'] ?? null;
            $continueUrl = !empty($currentLesson?->id)
                ? "/student/my-courses/{$course->id}/lessons/{$currentLesson->id}"
                : "/student/my-courses/{$course->id}/continue";

            $majorName = $course->major?->name ?? '';
            $majorKh = $course->major?->name_kh ?: $majorName;
            $lessonsTotal = !empty($item['lessons_total'])
                ? (int) $item['lessons_total']
                : (!empty($item['total_lessons'])
                    ? (int) $item['total_lessons']
                    : (!empty($item['totalLessons'])
                        ? (int) $item['totalLessons']
                        : $course->lessons->count()));
            $lessonsDone = !empty($item['lessons_done'])
                ? (int) $item['lessons_done']
                : (!empty($item['completed_lessons'])
                    ? (int) $item['completed_lessons']
                    : (!empty($item['doneCount'])
                        ? (int) $item['doneCount']
                        : 0));

            // Never opened: send nothing, so the page does not claim recent activity.
            $lastActivityEn = null;
            $lastActivityKm = null;
            if (!empty($item['last_activity_ms']) && (int) $item['last_activity_ms'] > 0) {
                try {
                    $dt = Carbon::createFromTimestampMs((int) $item['last_activity_ms'])->timezone(DashboardAnalyticsService::TIMEZONE);
                    $lastActivityEn = $dt->copy()->locale('en')->diffForHumans();
                    $lastActivityKm = $dt->copy()->locale('km')->diffForHumans();
                } catch (\Throwable $e) {
                    // keep defaults
                }
            } elseif (!empty($item['latest_activity'])) {
                try {
                    $dt = Carbon::parse($item['latest_activity'])->timezone(DashboardAnalyticsService::TIMEZONE);
                    $lastActivityEn = $dt->copy()->locale('en')->diffForHumans();
                    $lastActivityKm = $dt->copy()->locale('km')->diffForHumans();
                } catch (\Throwable $e) {
                    // keep defaults
                }
            }

            $list[] = [
                'id'               => $course->id,
                'title'            => $course->title,
                'title_kh'         => $course->title_kh ?: $course->title,
                'code'             => $course->code,
                'major_name'       => $majorName,
                'major_kh'         => $majorKh,
                'lessons_total'    => $lessonsTotal,
                'lessons_done'     => $lessonsDone,
                'last_accessed'    => $lastActivityEn,
                'last_accessed_km' => $lastActivityKm,
                'teacher'       => $teacherName,
                'teacher_kh'    => $teacherNameKh,
                'progress'      => $progress,
                'status'       => $status,
                'statusLabel'  => $status === 'completed'
                    ? 'Completed'
                    : ($status === 'in_progress'
                        ? 'In Progress'
                        : ($status === 'no_content' ? 'Content Coming Soon' : 'Not Started')),
                'badgeClass'   => $status === 'completed'
                    ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border-emerald-500/30'
                    : ($status === 'in_progress'
                        ? 'bg-blue-500/15 text-blue-600 dark:text-blue-400 border-blue-500/30'
                        : ($status === 'no_content'
                            ? 'bg-amber-500/15 text-amber-600 dark:text-amber-400 border-amber-500/30'
                            : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border-slate-200 dark:border-slate-700')),
                'iconType'     => $iconType,
                'iconColor'    => $iconColor,
                'bgGradient'   => $bgGradient,
                'thumbnail'    => $this->normalizeThumbnail($course->thumbnail),
                'href'         => $continueUrl,
                'continue_url' => $continueUrl,
                'overview_url' => '/student/courses/' . $course->id . '/overview',
            ];
        }

        return $list;
    }

    protected function buildContinueCourse(
        User $user,
        array $myCoursesList,
        Collection $computedProgress,
        CourseProgressService $progressService
    ): ?array
    {
        if (empty($myCoursesList) || $computedProgress->isEmpty()) {
            return null;
        }

        // 1. Prioritize active in-progress courses (1-99%) or not_started
        $activeItem = $computedProgress->firstWhere('state', 'in_progress')
            ?? $computedProgress->firstWhere('state', 'not_started');

        // 2. Fallback to completed course if all courses completed
        if (!$activeItem) {
            $activeItem = $computedProgress->firstWhere('state', 'completed') ?? $computedProgress->first();
        }

        if (!$activeItem || empty($activeItem['course'])) {
            return null;
        }

        $activeCourse = $activeItem['course'];
        $nextLesson = $activeItem['current_lesson'] ?? $activeItem['nextLesson'] ?? null;
        $activeCourseItem = collect($myCoursesList)->firstWhere('id', $activeCourse->id);
        $allCompleted = ($activeItem['state'] ?? '') === 'completed';

        $href = $allCompleted
            ? "/student/courses/{$activeCourse->id}/overview"
            : ($nextLesson
                ? "/student/my-courses/{$activeCourse->id}/lessons/{$nextLesson->id}"
                : "/student/courses/{$activeCourse->id}/overview");

        $contTotal = isset($activeCourseItem['lessons_total'])
            ? (int) $activeCourseItem['lessons_total']
            : (int) ($activeItem['lessons_total'] ?? $activeItem['totalLessons'] ?? $activeCourse->lessons->count());
        $contDone = isset($activeCourseItem['lessons_done'])
            ? (int) $activeCourseItem['lessons_done']
            : (int) ($activeItem['lessons_done'] ?? $activeItem['doneCount'] ?? 0);
        if ($allCompleted && $contDone < $contTotal) {
            $contDone = $contTotal;
        }

        $nextDurationSecs = (int) ($nextLesson?->duration_seconds ?? 0);
        if ($allCompleted) {
            $formattedTimeLeft = 'Completed';
        } elseif ($nextDurationSecs > 0) {
            $hrs = intdiv($nextDurationSecs, 3600);
            $mins = intdiv($nextDurationSecs % 3600, 60);
            $secs = $nextDurationSecs % 60;
            $formattedTimeLeft = $hrs > 0
                ? sprintf('%d:%02d:%02d', $hrs, $mins, $secs)
                : sprintf('%02d:%02d', $mins, $secs);
        } else {
            // Lesson length unknown: send nothing rather than a made-up duration.
            $formattedTimeLeft = '';
        }

        return [
            'id'            => $activeCourse->id,
            'title'         => $activeCourse->title,
            'title_kh'      => $activeCourse->title_kh ?: $activeCourse->title,
            'chapter'       => $activeCourse->major?->name ?? 'Course Curriculum',
            'chapter_kh'    => $activeCourse->major?->name_kh ?: ($activeCourse->major?->name ?? 'កម្មវិធីសិក្សា'),
            'major_name'    => $activeCourseItem['major_name'] ?? ($activeCourse->major?->name ?? ''),
            'major_kh'      => $activeCourseItem['major_kh'] ?? ($activeCourse->major?->name_kh ?: ''),
            'lessons_total'    => $contTotal,
            'lessons_done'     => $contDone,
            'last_accessed'    => $activeCourseItem['last_accessed'] ?? null,
            'last_accessed_km' => $activeCourseItem['last_accessed_km'] ?? null,
            'teacher'       => $activeCourseItem['teacher'] ?? $progressService->cleanTeacherName($activeCourse->teacher, $activeCourse),
            'teacher_kh'    => $activeCourseItem['teacher_kh'] ?? $progressService->cleanTeacherNameKh($activeCourse->teacher, $activeCourse),
            'progress'      => (int) ($activeItem['percent'] ?? 0),
            'state'         => $activeItem['state'] ?? 'not_started',
            'lastLesson'    => $nextLesson?->title ?? ($allCompleted ? 'All Lessons Completed' : 'Start Course'),
            'lastLesson_kh' => $nextLesson?->kh_title ?: ($nextLesson?->title ?? ($allCompleted ? 'បានបញ្ចប់មេរៀនទាំងអស់' : 'ចាប់ផ្តើមមេរៀន')),
            'timeLeft'      => $formattedTimeLeft,
            'thumbnail'     => $activeCourseItem['thumbnail'] ?? $this->normalizeThumbnail($activeCourse->thumbnail),
            'href'          => $href,
            'overviewHref'  => '/student/courses/' . $activeCourse->id . '/overview',
        ];
    }

    protected function resolvePersonalizedKhmerGreeting(User $user): array
    {
        $now = now(DashboardAnalyticsService::TIMEZONE);
        $hour = (int) $now->format('H');

        if ($hour >= 5 && $hour < 12) {
            $timeGreeting = 'អរុណសួស្តី'; // Good morning
            $timeGreetingEn = 'Good morning';
        } elseif ($hour >= 12 && $hour < 17) {
            $timeGreeting = 'ទិវាសួស្តី'; // Good afternoon
            $timeGreetingEn = 'Good afternoon';
        } elseif ($hour >= 17 && $hour < 21) {
            $timeGreeting = 'សាយណ្ហសួស្តី'; // Good evening
            $timeGreetingEn = 'Good evening';
        } else {
            $timeGreeting = 'រាត្រីសួស្តី'; // Good night
            $timeGreetingEn = 'Good night';
        }

        $name = $user->name_kh ?: $user->name;

        return [
            'time_greeting'    => $timeGreeting,
            'time_greeting_en' => $timeGreetingEn,
            'title'            => "សូមស្វាគមន៍មកកាន់ E-LMS",
            'title_en'         => "Welcome to E-LMS",
            'personalized'     => "{$timeGreeting} • សូមស្វាគមន៍មកកាន់ E-LMS",
            'personalized_en'  => "{$timeGreetingEn} • Welcome to E-LMS",
        ];
    }

    protected function buildRecentActivities(User $user): array
    {
        $recentActivitiesList = [];

        try {
            // 1. Recently opened lessons
            $recentLessons = LessonProgress::where('user_id', $user->id)
                ->select(['id', 'user_id', 'lesson_id', 'percent', 'seconds_watched', 'completed_at', 'updated_at'])
                ->with(['lesson:id,course_id,module_id,title,kh_title', 'lesson.course:id,title,title_kh', 'lesson.module:id,course_id', 'lesson.module.course:id,title,title_kh'])
                ->latest('updated_at')
                ->take(6)
                ->get()->unique('lesson_id');

            foreach ($recentLessons as $lp) {
                $course = $lp->lesson?->course ?? $lp->lesson?->module?->course;
                if ($course) {
                    $lpTime = $lp->updated_at ? $lp->updated_at->copy()->timezone(DashboardAnalyticsService::TIMEZONE) : null;
                    $recentActivitiesList[] = [
                        'id'          => 'lp-' . $lp->id,
                        'type'        => 'lesson',
                        'iconBg'      => 'bg-purple-100 text-[#7045F5] dark:bg-purple-900/40 dark:text-purple-300',
                        'title'       => $lp->lesson->title,
                        'title_km'    => $lp->lesson->kh_title ?: $lp->lesson->title,
                        'course'      => $course->title,
                        'course_km'   => $course->title_kh ?: $course->title,
                        'time'        => $lpTime ? $lpTime->copy()->locale('en')->diffForHumans() : 'Today',
                        'time_km'     => $lpTime ? $lpTime->copy()->locale('km')->diffForHumans() : 'ថ្ងៃនេះ',
                        'href'        => "/student/my-courses/{$course->id}/lessons/{$lp->lesson_id}",
                        'timestamp'   => $lpTime ? $lpTime->timestamp : 0,
                        'progress'    => (int) ($lp->percent ?? 0),
                        'category'    => 'Lesson',
                        'category_km' => 'មេរៀន',
                    ];
                }
            }

            // 2. Recent quiz attempts
            $recentQuizzes = QuizAttempt::where('user_id', $user->id)
                ->select(['id', 'user_id', 'quiz_id', 'score', 'passed', 'submitted_at'])
                ->with(['quiz:id,course_id,title', 'quiz.course:id,title,title_kh'])
                ->whereNotNull('submitted_at')->whereNotNull('score')
                ->latest('submitted_at')
                ->latest('id')
                // Several tries of one quiz are one activity.
                ->take(20)
                ->get()->unique('quiz_id')->take(6);

            foreach ($recentQuizzes as $qa) {
                if ($qa->quiz && $qa->quiz->course) {
                    $scorePct = round((float) ($qa->score ?? 0));
                    $qaTime = $qa->submitted_at ? Carbon::parse($qa->submitted_at)->timezone(DashboardAnalyticsService::TIMEZONE) : null;
                    $recentActivitiesList[] = [
                        'id'          => 'qa-' . $qa->id,
                        'type'        => 'quiz',
                        'iconBg'      => 'bg-emerald-100 text-emerald-600 dark:bg-emerald-900/40 dark:text-emerald-300',
                        'title'       => $qa->quiz->title . ' (' . $scorePct . '%)',
                        'title_km'    => $qa->quiz->title . ' (ពិន្ទុ ' . $scorePct . '%)',
                        'course'      => $qa->quiz->course->title,
                        'course_km'   => $qa->quiz->course->title_kh ?: $qa->quiz->course->title,
                        'time'        => $qaTime ? $qaTime->copy()->locale('en')->diffForHumans() : 'Recently',
                        'time_km'     => $qaTime ? $qaTime->copy()->locale('km')->diffForHumans() : 'ថ្មីៗនេះ',
                        'href'        => '/student/quizzes/scores',
                        'timestamp'   => $qaTime ? $qaTime->timestamp : 0,
                        'progress'    => $scorePct,
                        'score'       => $scorePct . '%',
                        'category'    => 'Quiz',
                        'category_km' => 'កម្រងសំណួរ',
                    ];
                }
            }

            // 3. Recent assignment submissions
            if ($this->hasTableCached('assignment_submissions')) {
                $recentAssignments = AssignmentSubmission::where('user_id', $user->id)
                    ->select(['id', 'user_id', 'quiz_id', 'course_id', 'title', 'score', 'status', 'submitted_at', 'updated_at'])
                    ->with(['course:id,title,title_kh,major_id', 'quiz:id,course_id,title', 'quiz.course:id,title,title_kh,major_id'])
                    // A draft has not been handed in yet.
                    ->where(fn ($q) => $q->where('status', '!=', 'draft')->orWhereNull('status'))
                    ->latest('submitted_at')
                    ->take(6)
                    ->get();

                foreach ($recentAssignments as $as) {
                    // The task itself knows its course and current name.
                    $asCourse = $as->quiz?->course ?? $as->course;
                    $asTitle = $as->quiz?->title ?: $as->title;
                    // The page of one task is closed to students of another major.
                    $canOpenTask = $as->quiz && \App\Support\Programs::opens((int) $user->major_id, (int) $asCourse?->major_id);
                    $asScore = $as->score !== null ? (int) $as->score : null;
                    $asStatusRaw = strtolower((string) ($as->status ?? 'submitted'));
                    $asStatusEn = ['graded' => 'Graded', 'late' => 'Submitted late', 'returned' => 'Needs changes'][$asStatusRaw] ?? 'Submitted';
                    $asStatusKm = ['graded' => 'បានដាក់ពិន្ទុ', 'late' => 'ប្រគល់យឺត', 'returned' => 'ត្រូវកែ'][$asStatusRaw] ?? 'បានប្រគល់';
                    $asTime = $as->submitted_at
                        ? Carbon::parse($as->submitted_at)->timezone(DashboardAnalyticsService::TIMEZONE)
                        : ($as->updated_at ? $as->updated_at->copy()->timezone(DashboardAnalyticsService::TIMEZONE) : null);
                    $recentActivitiesList[] = [
                        'id'          => 'as-' . $as->id,
                        'type'        => 'assignment',
                        'iconBg'      => 'bg-blue-100 text-blue-600 dark:bg-blue-900/40 dark:text-blue-300',
                        'title'       => $asTitle ?: 'Assignment Submission',
                        'title_km'    => $asTitle ?: 'កិច្ចការបានបញ្ជូន',
                        'course'      => $asCourse?->title ?? 'Course',
                        'course_km'   => $asCourse?->title_kh ?: ($asCourse?->title ?? 'វគ្គសិក្សា'),
                        'time'        => $asTime ? $asTime->copy()->locale('en')->diffForHumans() : 'Recently',
                        'time_km'     => $asTime ? $asTime->copy()->locale('km')->diffForHumans() : 'ថ្មីៗនេះ',
                        'href'        => $canOpenTask ? "/student/assignments/{$as->quiz_id}" : '/student/assignments',
                        'timestamp'   => $asTime ? $asTime->timestamp : 0,
                        'progress'    => $asScore !== null ? $asScore : 100,
                        'score'       => $asScore !== null ? $asScore . '%' : null,
                        'status'      => $asStatusEn,
                        'status_km'   => $asStatusKm,
                        'category'    => 'Assignment',
                        'category_km' => 'កិច្ចការ',
                    ];
                }
            }

            usort($recentActivitiesList, fn ($a, $b) => $b['timestamp'] <=> $a['timestamp']);
            $recentActivitiesList = array_slice($recentActivitiesList, 0, 6);
        } catch (\Throwable $e) {
            $this->partFailed('activity', $e, $user);
            $recentActivitiesList = [];
        }

        return $recentActivitiesList;
    }

    protected function buildUpcomingEvents(User $user, Collection $enrollments): array
    {
        $events = [];

        try {
            $activeCourseIds = $enrollments->where('status', 'active')->pluck('course_id')->unique()->values();
            // Work can still be open in a course whose lessons are all done; the bell and the KPI count it too.
            $openCourseIds = $enrollments->whereIn('status', ['active', 'completed'])->pluck('course_id')->unique()->values();
            if ($openCourseIds->isEmpty()) {
                return [];
            }

            if ($this->hasTableCached('deadlines')) {
                $deadlines = Deadline::whereIn('course_id', $openCourseIds)
                    ->where('due_at', '>=', now())
                    ->where(function ($q) {
                        $q->whereNull('status')->orWhereIn('status', ['active', 'extended']);
                    })
                    ->with('course:id,title,title_kh,major_id')
                    ->selectRaw('MAX(id) as id, course_id, linked_type, linked_id, title, due_at')
                    ->groupBy('course_id', 'linked_type', 'linked_id', 'title', 'due_at')
                    ->orderBy('due_at')
                    ->take(40)
                    ->get();
                [$deadlines, $quizTypes] = $this->openDeadlines($user, $deadlines);

                foreach ($deadlines as $d) {
                    $dueAt = $d->due_at ? Carbon::parse($d->due_at)->timezone(DashboardAnalyticsService::TIMEZONE) : null;
                    $diffHours = $dueAt ? now(DashboardAnalyticsService::TIMEZONE)->diffInHours($dueAt, false) : 999;
                    $status = $diffHours <= 24 ? 'urgent' : ($diffHours <= 72 ? 'due_soon' : 'upcoming');
                    $statusKm = $diffHours <= 24 ? 'ជិតផុតកំណត់' : ($diffHours <= 72 ? 'ជិតដល់ពេល' : 'ខាងមុខ');
                    // Assignments are stored as quizzes of type "assignment"; they have their own page.
                    $linkedType = $quizTypes[(int) $d->linked_id] ?? null;
                    $isQuiz = strtolower((string) ($d->linked_type ?? '')) === 'quiz' && $linkedType !== 'assignment';
                    $href = $isQuiz
                        ? (!empty($d->linked_id) ? "/student/quiz/{$d->linked_id}" : '/student/quizzes/practice')
                        : ($linkedType === 'assignment' ? "/student/assignments/{$d->linked_id}" : '/student/assignments');

                    $events[] = [
                        'id'         => 'dl-' . $d->id,
                        'type'       => $isQuiz ? 'quiz' : 'assignment',
                        'title'      => $d->title,
                        'title_km'   => $d->title,
                        'course'     => $d->course?->title ?? 'Course',
                        'course_km'  => $d->course?->title_kh ?: ($d->course?->title ?? 'វគ្គសិក្សា'),
                        'date'       => $dueAt ? $dueAt->format('M d, Y') : '',
                        'time'       => $dueAt ? $dueAt->format('h:i A') : '',
                        'status'     => $status,
                        'status_km'  => $statusKm,
                        'href'       => $href,
                        '_sort_ts'   => $dueAt ? $dueAt->timestamp : PHP_INT_MAX,
                    ];
                }
            }

            if ($this->hasTableCached('teacher_schedules')) {
                // Weekly classes are one row, so the next date of each is worked out first.
                $from = now(DashboardAnalyticsService::TIMEZONE);
                $liveClasses = TimetableService::published()->whereIn('course_id', $activeCourseIds)
                    ->where(fn ($q) => $q->where('start_at', '>=', now())->orWhere('repeat_until', '>=', $from->format('Y-m-d')))
                    ->with('course:id,title,title_kh')->get()
                    ->each(function ($class) use ($from) {
                        $class->next = collect(TimetableService::occurrences($class, $from, $from->copy()->addMonths(3)))->first(fn ($times) => $times[0]->gte($from))[0] ?? null;
                    })
                    ->filter(fn ($class) => $class->next)
                    // The same class saved twice is still one class.
                    ->unique(fn ($class) => $class->course_id . '|' . $class->title . '|' . $class->next->timestamp)
                    ->sortBy('next')->take(4);

                foreach ($liveClasses as $lc) {
                    $startAt = $lc->next;
                    $diffHours = $startAt ? now(DashboardAnalyticsService::TIMEZONE)->diffInHours($startAt, false) : 999;
                    $status = $diffHours <= 24 ? 'urgent' : ($diffHours <= 72 ? 'due_soon' : 'upcoming');
                    $statusKm = $diffHours <= 24 ? 'ជិតចាប់ផ្តើម' : ($diffHours <= 72 ? 'ជិតដល់ពេល' : 'ខាងមុខ');

                    $events[] = [
                        'id'        => 'lc-' . $lc->id,
                        'type'      => $lc->type === 'exam' ? 'exam' : 'live',
                        'title'     => $lc->title === $lc->course?->title_kh ? $lc->course->title : $lc->title,
                        'title_km'  => $lc->title === $lc->course?->title ? ($lc->course->title_kh ?: $lc->title) : $lc->title,
                        'course'    => $lc->course?->title ?? 'Live Class',
                        'course_km' => $lc->course?->title_kh ?: ($lc->course?->title ?? 'ថ្នាក់រៀនផ្ទាល់'),
                        'date'      => $startAt ? $startAt->format('M d, Y') : '',
                        'time'      => $startAt ? $startAt->format('h:i A') : '',
                        'status'    => $status,
                        'status_km' => $statusKm,
                        'href'      => '/student/calendar?date=' . $startAt->format('Y-m-d'),
                        '_sort_ts'  => $startAt ? $startAt->timestamp : PHP_INT_MAX,
                    ];
                }
            }

            usort($events, fn ($a, $b) => ($a['_sort_ts'] ?? PHP_INT_MAX) <=> ($b['_sort_ts'] ?? PHP_INT_MAX));
            $events = array_map(function ($ev) {
                unset($ev['_sort_ts']);
                return $ev;
            }, array_slice($events, 0, 4));
        } catch (\Throwable $e) {
            $this->partFailed('deadlines', $e, $user);
            return [];
        }

        return $events;
    }

    /**
     * Deadlines the student still has to act on. Left out: work already handed in, work whose
     * quiz was deleted or unpublished, and assignments of another major (their page is closed).
     *
     * @return array{0: Collection, 1: array<int, string>} the deadlines and the type of each linked quiz
     */
    protected function openDeadlines(User $user, Collection $deadlines): array
    {
        $isLinked = fn ($d) => strtolower((string) $d->linked_type) === 'quiz' && !empty($d->linked_id);
        $ids = $deadlines->filter($isLinked)->pluck('linked_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
        if (!$ids) {
            return [$deadlines->take(4), []];
        }

        $types = Quiz::whereIn('id', $ids)
            ->where(fn ($q) => $q->where('status', 'published')->orWhereNull('status'))
            ->pluck('type', 'id')->map(fn ($type) => strtolower((string) $type))->all();
        $handedIn = AssignmentSubmission::where('user_id', $user->id)->whereIn('quiz_id', $ids)
            ->whereNotIn('status', ['draft', 'returned'])->pluck('quiz_id')->flip();
        $taken = QuizAttempt::where('user_id', $user->id)->whereIn('quiz_id', $ids)
            ->whereNotNull('submitted_at')->pluck('quiz_id')->flip();

        $open = $deadlines->filter(function ($d) use ($isLinked, $types, $handedIn, $taken, $user) {
            if (!$isLinked($d)) {
                return true;
            }
            $id = (int) $d->linked_id;
            if (!isset($types[$id])) {
                return false;
            }
            if ($types[$id] !== 'assignment') {
                return !$taken->has($id);
            }

            return !$handedIn->has($id)
                && \App\Support\Programs::opens((int) $user->major_id, (int) $d->course?->major_id);
        });

        return [$open->take(4)->values(), $types];
    }

    /**
     * The last 8 weeks (Monday to Sunday, Cambodia time): lessons finished, and quizzes and
     * assignments handed in.
     *
     * @param Collection $handedIn moments of the quizzes and assignments
     */
    protected function buildWeeks(User $user, Collection $handedIn): array
    {
        $zone = DashboardAnalyticsService::TIMEZONE;
        $first = Carbon::now($zone)->startOfWeek(Carbon::MONDAY)->subWeeks(7);
        $lessons = LessonProgress::where('user_id', $user->id)->where('completed_at', '>=', $first->copy()->utc())->pluck('completed_at');
        $perWeek = fn (Collection $moments) => $moments->filter()
            ->countBy(fn ($at) => Carbon::parse($at)->timezone($zone)->startOfWeek(Carbon::MONDAY)->format('Y-m-d'));
        $lessonWeeks = $perWeek($lessons);
        $workWeeks = $perWeek($handedIn);

        return collect(range(0, 7))->map(function ($i) use ($first, $lessonWeeks, $workWeeks) {
            $start = $first->copy()->addWeeks($i)->format('Y-m-d');

            return ['start' => $start, 'lessons' => (int) $lessonWeeks->get($start, 0), 'work' => (int) $workWeeks->get($start, 0)];
        })->all();
    }

    /**
     * The headline numbers (STU-001), only from the student's own records.
     * averageScore is null while nothing has been scored.
     */
    protected function buildOverview(User $user, Collection $enrollments, Collection $computedProgress): array
    {
        $withLessons = $computedProgress->where('state', '!=', 'coming_soon');
        $overview = [
            'courses' => $computedProgress->count(),
            'learningProgress' => $withLessons->isEmpty() ? 0 : (int) round($withLessons->avg('percent')),
            'pendingAssignments' => 0,
            'overdueAssignments' => 0,
            'overdueTasks' => [],
            'averageScore' => null,
            'scoredQuizzes' => 0,
            'gradedAssignments' => 0,
            'submittedAssignments' => 0,
            'weeks' => [],
        ];

        try {
            // Same assignments as the Assignments page: published, enrolled course, own major.
            $courseIds = $enrollments
                ->filter(fn ($e) => \App\Support\Programs::opens((int) $user->major_id, (int) $e->course?->major_id))
                ->pluck('course_id')->all();
            $assignments = $courseIds
                ? Quiz::whereIn('course_id', $courseIds)->where('type', 'assignment')
                    ->where(fn ($q) => $q->where('status', 'published')->orWhereNull('status'))->get(['id', 'title', 'course_id'])->keyBy('id')
                : collect();
            $assignmentIds = $assignments->keys()->all();

            $submissions = $assignmentIds
                ? AssignmentSubmission::where('user_id', $user->id)->whereIn('quiz_id', $assignmentIds)
                    ->get(['id', 'quiz_id', 'status', 'score', 'submitted_at'])->keyBy('quiz_id')
                : collect();
            $deadlines = $assignmentIds
                ? Deadline::where('linked_type', 'quiz')->whereIn('linked_id', $assignmentIds)->orderBy('due_at')->get(['linked_id', 'due_at', 'auto_lock'])->keyBy('linked_id')
                : collect();
            $courses = $enrollments->keyBy('course_id');
            $late = [];
            foreach ($assignmentIds as $id) {
                $submission = $submissions->get($id);
                if ($submission && !in_array($submission->status, ['draft', 'returned'], true)) {
                    continue;
                }
                $deadline = $deadlines->get($id);
                $due = $deadline?->due_at ? Carbon::parse($deadline->due_at) : null;
                $isLate = $submission?->status !== 'returned' && $due && $due->isPast(); // a draft was never handed in
                $overview[$isLate ? 'overdueAssignments' : 'pendingAssignments']++;
                // Late work is still accepted unless the teacher closed it, so the student is shown where to send it.
                if ($isLate && !$deadline->auto_lock) {
                    $course = $courses->get($assignments[$id]->course_id)?->course;
                    $late[] = [
                        'id' => $id,
                        'title' => $assignments[$id]->title,
                        'course' => $course?->title ?? '',
                        'course_km' => $course?->title_kh ?: ($course?->title ?? ''),
                        'date' => $due->timezone(DashboardAnalyticsService::TIMEZONE)->format('M d, Y'),
                        'href' => "/student/assignments/{$id}",
                        'ts' => $due->timestamp,
                    ];
                }
            }
            // The most recently missed first.
            $overview['overdueTasks'] = collect($late)->sortByDesc('ts')->take(3)
                ->map(fn ($task) => collect($task)->except('ts')->all())->values()->all();

            // Every quiz counts once, with its best result; every graded assignment counts once.
            $attempts = QuizAttempt::where('user_id', $user->id)->whereNotNull('submitted_at')->get(['id', 'quiz_id', 'score', 'submitted_at']);
            $quizScores = $attempts->whereNotNull('score')->groupBy('quiz_id')->map(fn ($tries) => $tries->max('score'))->values();
            $handedIn = $submissions->whereNotIn('status', ['draft', 'returned']);
            $assignmentScores = $handedIn->whereNotNull('score')->pluck('score');
            $scores = $quizScores->concat($assignmentScores)->map(fn ($score) => (float) $score);
            $overview['scoredQuizzes'] = $quizScores->count();
            $overview['gradedAssignments'] = $assignmentScores->count();
            // Handed in, the teacher has not marked it yet.
            $overview['submittedAssignments'] = $handedIn->whereNull('score')->count();
            $overview['averageScore'] = $scores->isEmpty() ? null : (int) round($scores->avg());
            $overview['weeks'] = $this->buildWeeks($user, $attempts->pluck('submitted_at')->concat($handedIn->pluck('submitted_at')));
        } catch (\Throwable $e) {
            $this->partFailed('work', $e, $user);
        }

        return $overview;
    }

    protected function buildTodayGoalsPayload(User $user): array
    {
        if (!$this->hasTableCached('student_goals')) {
            return [
                'completedCount' => 0,
                'totalCount'     => 0,
                'percentage'     => 0,
                'items'          => [],
            ];
        }

        $rows = StudentGoal::where('user_id', $user->id)
            ->forToday()
            ->orderBy('id')
            ->get();
        $this->completeReachedGoals($user, $rows);

        $items = $rows->map(fn (StudentGoal $g) => $this->formatGoal($g))->values()->all();
        $completedCount = collect($items)->where('isCompleted', true)->count();
        $totalCount = count($items);

        return [
            'completedCount' => $completedCount,
            'totalCount'     => $totalCount,
            'percentage'     => $totalCount > 0 ? (int) round(($completedCount / $totalCount) * 100) : 0,
            'items'          => $items,
        ];
    }

    /**
     * Tick goals that point at one lesson or quiz once the student has really finished it.
     * Only work done after the goal last changed counts, so unticking a goal by hand holds.
     */
    protected function completeReachedGoals(User $user, Collection $goals): void
    {
        $lessons = [];
        $quizzes = [];
        $assignments = [];
        foreach ($goals as $goal) {
            if ($goal->is_completed) {
                continue;
            }
            $route = (string) $goal->target_route;
            if (preg_match('#^/student/my-courses/\d+/lessons/(\d+)$#', $route, $m)) {
                $lessons[(int) $m[1]][] = $goal;
            } elseif (preg_match('#^/student/quiz/(\d+)$#', $route, $m)) {
                $quizzes[(int) $m[1]][] = $goal;
            } elseif (preg_match('#^/student/assignments/(\d+)$#', $route, $m)) {
                $assignments[(int) $m[1]][] = $goal;
            }
        }

        $doneAt = [];
        if ($lessons) {
            $doneAt[] = [$lessons, LessonProgress::where('user_id', $user->id)->whereIn('lesson_id', array_keys($lessons))
                ->whereNotNull('completed_at')->pluck('completed_at', 'lesson_id')];
        }
        if ($quizzes) {
            $doneAt[] = [$quizzes, QuizAttempt::where('user_id', $user->id)->whereIn('quiz_id', array_keys($quizzes))
                ->whereNotNull('submitted_at')->orderBy('submitted_at')->pluck('submitted_at', 'quiz_id')];
        }

        if ($assignments) {
            $doneAt[] = [$assignments, AssignmentSubmission::where('user_id', $user->id)->whereIn('quiz_id', array_keys($assignments))
                ->whereNotNull('submitted_at')->pluck('submitted_at', 'quiz_id')];
        }

        foreach ($doneAt as [$byTarget, $times]) {
            foreach ($times as $targetId => $time) {
                foreach ($byTarget[$targetId] ?? [] as $goal) {
                    if (!$goal->updated_at || Carbon::parse($time)->greaterThanOrEqualTo($goal->updated_at)) {
                        $goal->update(['is_completed' => true]);
                    }
                }
            }
        }
    }

    protected function normalizeGoalRoute(?string $route): string
    {
        $clean = trim((string) $route);
        if ($clean === '' || !str_starts_with($clean, '/')) {
            return '/student/my-courses/enrolled';
        }

        $legacyMap = [
            '/student/assessment/quizzes'     => '/student/quizzes/practice',
            '/student/assessment/assignments' => '/student/assignments',
            '/student/assessment'             => '/student/quizzes/practice',
        ];

        return $legacyMap[$clean] ?? $clean;
    }

    protected function formatGoal(StudentGoal $goal): array
    {
        $route = $this->normalizeGoalRoute($goal->target_route);
        return [
            'id'          => (string) $goal->id,
            'title'       => $goal->title,
            'titleKm'     => $goal->title_km ?: $goal->title,
            'titleEn'     => $goal->title,
            'isCompleted' => (bool) $goal->is_completed,
            'completed'   => (bool) $goal->is_completed,
            'targetRoute' => $route,
            'href'        => $route,
            'createdAt'   => $goal->created_at ? $goal->created_at->getTimestampMs() : now()->getTimestampMs(),
        ];
    }

    protected function buildAnnouncements(User $user): array
    {
        try {
            if (!$this->hasTableCached('announcements')) {
                return [[], 0];
            }

            $rows = Announcement::visibleTo($user);

            $readKeyMap = StudentNotificationService::getReadKeyMap($user);
            $readIds = Cache::get("user_{$user->id}_read_notifications", []);
            $items = [];
            $unreadCount = 0;

            foreach ($rows as $a) {
                $notifKey = 'announcement:' . (int) $a->id;
                $isRead = isset($readKeyMap[$notifKey])
                    || in_array(1000 + (int) $a->id, is_array($readIds) ? $readIds : [], true);
                if (!$isRead) {
                    $unreadCount++;
                }

                $shownAt = $a->shownAt();
                $items[] = [
                    'id'         => $a->id,
                    'title_en'   => $a->title_en ?: ($a->title_kh ?: 'Announcement'),
                    'title_kh'   => $a->title_kh ?: ($a->title_en ?: 'សេចក្តីប្រកាស'),
                    'body_en'    => Str::limit(strip_tags((string) ($a->body_en ?: $a->body_kh)), 140),
                    'body_kh'    => Str::limit(strip_tags((string) ($a->body_kh ?: $a->body_en)), 140),
                    'priority'   => $a->priority ?: 'normal',
                    'is_pinned'  => (bool) $a->is_pinned,
                    'is_read'    => $isRead,
                    'created_at' => $shownAt?->copy()->timezone(DashboardAnalyticsService::TIMEZONE)->format('M d, Y') ?? '',
                    'published_at' => $shownAt?->toIso8601String(),
                    'href'       => '/student/notifications?tab=announcements',
                ];
            }

            return [$items, $unreadCount];
        } catch (\Throwable $e) {
            $this->partFailed('announcements', $e, $user);

            return [[], 0];
        }
    }

    /** The register the teachers keep; null until a teacher has taken attendance of this student. */
    protected function buildAttendance(User $user): ?array
    {
        try {
            if (!$this->hasTableCached('attendance_records')) {
                return null;
            }
            $records = AttendanceRecord::where('student_id', $user->id)->whereHas('session.course')
                ->with('session.course:id,title,title_kh')->get();
            if ($records->isEmpty()) {
                return null;
            }
            $last = $records->sortByDesc(fn ($record) => $record->session->held_on->format('Y-m-d') . $record->session->period)->first();

            return AttendanceRecord::summary($records->countBy('status')) + [
                'classes' => $records->count(),
                'last' => [
                    'date' => $last->session->held_on->format('Y-m-d'),
                    'status' => $last->status,
                    'course' => $last->session->course->title,
                    'course_km' => $last->session->course->title_kh ?: $last->session->course->title,
                ],
            ];
        } catch (\Throwable $e) {
            $this->partFailed('attendance', $e, $user);

            return null;
        }
    }
}
