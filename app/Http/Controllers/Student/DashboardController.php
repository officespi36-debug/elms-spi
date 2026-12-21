<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AiRecommendation;
use App\Models\Announcement;
use App\Models\AssignmentSubmission;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\Deadline;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Models\Major;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Semester;
use App\Models\SkillAttempt;
use App\Models\SkillExercise;
use App\Models\StudentGoal;
use App\Models\StudentSkillStat;
use App\Models\StudyDaily;
use App\Models\TeacherSchedule;
use App\Models\User;
use App\Services\ContinueLearningService;
use App\Services\CourseProgressService;
use App\Services\DashboardAnalyticsService;
use App\Services\StudentNotificationService;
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
    /** A stored dashboard payload younger than this is shown without rebuilding it. */
    private const DASHBOARD_FRESH_SECONDS = 300;
    private const DASHBOARD_CACHE_VERSION = 'v14';

    /** How long a stored payload is kept to be shown (and refreshed) on the next visit. */
    private const DASHBOARD_KEEP_SECONDS = 86400;

    /**
     * Build the dashboard payload and store it with the generation it was built for. The
     * generation is read before building, so an invalidation during the build keeps it stale.
     */
    private function storeDashboardEntry(string $cacheKey, string $genKey, \Closure $build): array
    {
        $gen = Cache::get($genKey);
        $entry = ['data' => $build(), 'gen' => $gen, 'at' => time()];
        Cache::put($cacheKey, $entry, self::DASHBOARD_KEEP_SECONDS);

        return $entry;
    }

    public function index(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $cacheKey = "student_dashboard_payload_{$user->id}_" . self::DASHBOARD_CACHE_VERSION;
        if ($request->boolean('refresh') || $request->boolean('bust')) {
            Cache::forget($cacheKey);
            app(DashboardAnalyticsService::class)->invalidateUserCache($user->id);
            $cacheKey = "student_dashboard_payload_{$user->id}_" . self::DASHBOARD_CACHE_VERSION;
            Cache::forget($cacheKey);
        }

        try {
            [$payload, $stale] = $this->resolveDashboardPayload(
                $user,
                $request->boolean('refresh') || $request->boolean('bust')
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
            $payload['dashboardStale'] = $stale;

            $response = Inertia::render('Student/Dashboard', $payload);
            if ($request->boolean('refresh') || $request->boolean('bust')) {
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
            'majorCode' => $user->major?->code ?: 'IT',
            'majorName' => $user->major?->name_kh ?: ($user->major?->name ?: 'ព័ត៌មានវិទ្យា'),
            'majorNameEn' => $user->major?->name ?: 'Information Technology',
            'majorNameKh' => $user->major?->name_kh ?: ($user->major?->name ?: 'ព័ត៌មានវិទ្យា'),
            'remaining' => 0,
            'total' => 0,
            'streak' => 0,
            'newCount' => 0,
            'href' => '/student/skill-practice',
        ];
        if (!Schema::hasTable('skill_exercises') || !Schema::hasTable('skill_attempts') || !Schema::hasTable('student_skill_stats')) {
            return $empty;
        }

        try {
            $major = $user->major;
            if (!$major || !in_array($major->code, ['IT', 'SW', 'AG', 'Eng', 'TUM'], true)) {
                $major = Major::query()->where('code', 'IT')->first();
            }
            if (!$major) {
                return $empty;
            }

            $exerciseIds = SkillExercise::query()->where('major_id', $major->id)->where('is_published', true)->pluck('id');
            $completedIds = SkillAttempt::query()
                ->where('student_id', $user->id)
                ->where('status', 'completed')
                ->whereIn('exercise_id', $exerciseIds)
                ->distinct()
                ->pluck('exercise_id');
            $attemptedIds = SkillAttempt::query()
                ->where('student_id', $user->id)
                ->whereIn('exercise_id', $exerciseIds)
                ->pluck('exercise_id')
                ->unique();
            $nextExercise = SkillExercise::query()
                ->where('major_id', $major->id)
                ->where('is_published', true)
                ->whereIn('id', SkillAttempt::query()
                    ->select('exercise_id')
                    ->where('student_id', $user->id)
                    ->where('status', 'in_progress'))
                ->orderByDesc('id')
                ->first();
            if (!$nextExercise) {
                $nextExercise = SkillExercise::query()
                    ->where('major_id', $major->id)
                    ->where('is_published', true)
                    ->whereNotIn('id', $completedIds)
                    ->orderByDesc('id')
                    ->first();
            }
            if (!$nextExercise) {
                $nextExercise = SkillExercise::query()
                    ->where('major_id', $major->id)
                    ->where('is_published', true)
                    ->orderByDesc('id')
                    ->first();
            }

            $stat = StudentSkillStat::query()->where('student_id', $user->id)->where('major_id', $major->id)->first();
            $lastPractice = $stat?->last_practiced_at;
            $streak = $lastPractice && $lastPractice->greaterThanOrEqualTo(now()->subDay()->startOfDay())
                ? (int) $stat->current_streak_days
                : 0;
            $newCount = SkillExercise::query()
                ->where('major_id', $major->id)
                ->where('is_published', true)
                ->where('created_at', '>=', now()->subDays(7))
                ->whereNotIn('id', $attemptedIds)
                ->count();

            return [
                'majorCode' => $major->code,
                'majorName' => $major->name_kh ?: $major->name,
                'majorNameEn' => $major->name,
                'majorNameKh' => $major->name_kh ?: $major->name,
                'remaining' => max(0, $exerciseIds->count() - $completedIds->count()),
                'total' => $exerciseIds->count(),
                'streak' => $streak,
                'newCount' => $newCount,
                'href' => $nextExercise ? '/student/skill-practice/' . $nextExercise->slug : '/student/skill-practice',
            ];
        } catch (\Throwable $e) {
            Log::warning('Unable to load dashboard skill practice summary: ' . $e->getMessage(), ['user_id' => $user->id]);
            return $empty;
        }
    }

    /**
     * The student's dashboard data, from the store when there is a copy (stale-while-revalidate).
     * Returns [payload, stale]. Also used by the AI Support agent, so its answers match the dashboard.
     *
     * Building the payload takes ~80 queries (about 11 s against the remote production database), so
     * a student never waits for it except on the very first visit: a stored payload is used at once,
     * and when it is older than DASHBOARD_FRESH_SECONDS or a learning action made it stale (new
     * generation), it is rebuilt after the response has been sent.
     */
    public function resolveDashboardPayload(User $user, bool $forceFresh = false): array
    {
        $cacheKey = "student_dashboard_payload_{$user->id}_" . self::DASHBOARD_CACHE_VERSION;
        $build = fn () => $this->buildDashboardPayload($user);
        $genKey = DashboardAnalyticsService::dashboardGenerationKey($user->id);
        $entry = Cache::get($cacheKey);
        $stale = false;

        if ($forceFresh) {
            Cache::forget($cacheKey);
            $entry = $this->storeDashboardEntry($cacheKey, $genKey, $build);
        } elseif (!is_array($entry) || !is_array($entry['data'] ?? null)) {
            $entry = $this->storeDashboardEntry($cacheKey, $genKey, $build);
        } elseif (($entry['gen'] ?? null) !== Cache::get($genKey)
            || time() - (int) ($entry['at'] ?? 0) >= self::DASHBOARD_FRESH_SECONDS) {
            $stale = true;
            $userId = $user->id;
            app()->terminating(function () use ($cacheKey, $genKey, $build, $userId) {
                try {
                    // One rebuild at a time per student; a second stale view just waits for it.
                    Cache::lock("student_dashboard_rebuild_{$userId}", 120)
                        ->get(fn () => $this->storeDashboardEntry($cacheKey, $genKey, $build));
                } catch (\Throwable $e) {
                    Log::warning('Student dashboard background rebuild failed: ' . $e->getMessage(), ['user_id' => $userId]);
                }
            });
        }

        return [$entry['data'], $stale];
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
            'major'        => $user->major?->name_kh ?: ($user->major?->name ?: 'ព័ត៌មានវិទ្យា (IT)'),
            'major_en'     => $user->major?->name ?: 'Information Technology',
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
        try {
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
                ->get();

            // If newly registered student has 0 active enrollments, auto-enroll in published major courses
            if ($enrollments->isEmpty()) {
                $coursesToEnroll = Course::where('status', 'published')
                    ->where(function ($q) use ($user) {
                        if ($user->major_id) {
                            $q->where('major_id', $user->major_id);
                        }
                    })
                    ->get();

                if ($coursesToEnroll->isEmpty()) {
                    $coursesToEnroll = Course::where('status', 'published')->take(2)->get();
                }

                foreach ($coursesToEnroll as $course) {
                    Enrollment::firstOrCreate([
                        'student_id' => $user->id,
                        'course_id'  => $course->id,
                    ], [
                        'semester'    => $course->semester ?: 'Semester 1',
                        'status'      => 'active',
                        'enrolled_at' => now(),
                        'source'      => 'system',
                        'seen_at'     => now(),
                    ]);
                }

                // Re-query enrollments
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
                    ->get();
            }
        } catch (\Throwable $e) {
            $enrollments = collect();
        }

        try {
            $computedProgress = $progressService->calculateForEnrollments($user, $enrollments);
            $myCoursesList = $this->buildCoursesList($computedProgress, $progressService);
        } catch (\Throwable $e) {
            $computedProgress = collect();
            $myCoursesList = [];
        }

        // 3. Analytics (7D + Quiz Performance) from DB - executed ONCE
        try {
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
        } catch (\Throwable $e) {
            $win7 = ['total' => '0h 0m', 'totalSeconds' => 0, 'breakdown' => [], 'series' => []];
            $quizPerformanceData = ['hasData' => false, 'averageScore' => '—', 'averageScoreNum' => 0];
            $studyBreakdown = ['series' => []];
        }

        // 4. Stats Strip computed from DB using pre-computed analytics
        try {
            $statsData = $this->computeStats($user, $enrollments, $computedProgress, $win7, $quizPerformanceData);
        } catch (\Throwable $e) {
            $statsData = [
                'enrolledCount'     => $enrollments->count(),
                'inProgressCount'   => 0,
                'completedCount'    => 0,
                'certificatesCount' => 0,
                'learningTime'      => '0h 0m',
                'studyHours'        => 0,
                'studyMinutes'      => 0,
                'totalSeconds'      => 0,
                'averageScore'      => '—',
                'averageScoreNum'   => 0,
            ];
        }

        // 5. Continue Learning Course (resolved in-memory from $computedProgress without extra queries)
        try {
            $continueCourseData = $this->buildContinueCourse($user, $myCoursesList, $computedProgress, $progressService);
        } catch (\Throwable $e) {
            $continueCourseData = null;
        }

        // 6. Recent Learning Activities strictly for Auth::user()
        try {
            $recentActivitiesList = $this->buildRecentActivities($user);
        } catch (\Throwable $e) {
            $recentActivitiesList = [];
        }

        // 7. Upcoming Quizzes & Deadlines from real DB records
        try {
            $upcomingEventsList = $this->buildUpcomingEvents($enrollments);
        } catch (\Throwable $e) {
            $upcomingEventsList = [];
        }

        // 8. Today's Goals strictly from `student_goals` DB table
        try {
            $todayGoalsList = $this->buildTodayGoalsPayload($user);
        } catch (\Throwable $e) {
            $todayGoalsList = [
                'completedCount' => 0,
                'totalCount'     => 0,
                'percentage'     => 0,
                'items'          => [],
            ];
        }

        // 9. AI Recommendations strictly from `ai_recommendations` DB table
        try {
            $aiRecommendationsData = $this->buildAiRecommendations($user, $continueCourseData, $enrollments);
        } catch (\Throwable $e) {
            $aiRecommendationsData = [];
        }

        // 10. Announcements strictly from `announcements` DB table
        try {
            [$announcementsList, $unreadAnnouncementsCount] = $this->buildAnnouncements($user);
        } catch (\Throwable $e) {
            $announcementsList = [];
            $unreadAnnouncementsCount = 0;
        }

        // 11. Achievements computed from real DB records
        $completedLessonsCount = 0;
        try {
            $completedLessonsCount = LessonProgress::where('user_id', $user->id)
                ->whereNotNull('completed_at')
                ->count();
        } catch (\Throwable $e) {
            $completedLessonsCount = 0;
        }

        try {
            $achievementsData = $this->buildAchievements(
                $user,
                $statsData,
                (int) ($statsData['completedCount'] ?? 0),
                $completedLessonsCount
            );
        } catch (\Throwable $e) {
            $achievementsData = [];
        }

        $hasAnyLessonProgress = $completedLessonsCount > 0;
        try {
            if (!$hasAnyLessonProgress) {
                $hasAnyLessonProgress = LessonProgress::where('user_id', $user->id)->exists();
            }
        } catch (\Throwable $e) {
            $hasAnyLessonProgress = false;
        }

        $hasStudiedBefore = (($statsData['enrolledCount'] ?? 0) > 0) && (
            $hasAnyLessonProgress ||
            ($statsData['inProgressCount'] ?? 0) > 0 ||
            ($statsData['completedCount'] ?? 0) > 0 ||
            !empty($continueCourseData) ||
            !empty($recentActivitiesList) ||
            ($statsData['studyHours'] ?? 0) > 0 ||
            ($statsData['studyMinutes'] ?? 0) > 0
        );

        return [
            'studentProfile'           => $studentProfile,
            'academicTerm'             => $academicTerm,
            'announcements'            => $announcementsList,
            'unreadAnnouncementsCount' => $unreadAnnouncementsCount,
            'hasStudiedBefore'         => $hasStudiedBefore,
            'enrollments'              => $enrollments->map(fn ($e) => [
                'id'        => $e->id,
                'course_id' => $e->course_id,
                'status'    => $e->status,
            ])->values()->all(),
            'stats'                    => $statsData,
            'continueCourse'           => $continueCourseData,
            'dbCourses'                => $myCoursesList,
            'recentActivities'         => $recentActivitiesList,
            'upcomingEvents'           => $upcomingEventsList,
            'todayGoals'               => $todayGoalsList,
            'studyTimeBreakdown'       => $studyBreakdown,
            'quizPerformance'          => $quizPerformanceData,
            'aiRecommendations'        => $aiRecommendationsData,
            'achievements'             => $achievementsData,
        ];
    }

    /** Minimal dashboard when building the real one failed. */
    protected function renderFallbackDashboard(User $user)
    {
        $fallbackGreeting = $this->resolvePersonalizedKhmerGreeting($user);
        return Inertia::render('Student/Dashboard', [
            'studentProfile'           => [
                'id'           => $user->id,
                'student_id'   => $user->student_code ?: ('SPI-' . str_pad($user->id, 5, '0', STR_PAD_LEFT)),
                'major'        => $user->major?->name_kh ?: ($user->major?->name ?: 'ព័ត៌មានវិទ្យា (IT)'),
                'major_en'     => $user->major?->name ?: 'Information Technology',
                'greeting_kh'  => $fallbackGreeting['personalized'],
                'greeting_en'  => $fallbackGreeting['personalized_en'],
                'time_greeting'=> $fallbackGreeting['time_greeting'],
                'name'         => $user->name,
                'name_kh'      => $user->name_kh ?: $user->name,
                'email'        => $user->email,
            'avatar'       => $user->avatar ? (str_starts_with($user->avatar, 'http') || str_starts_with($user->avatar, '/') ? $user->avatar : (Storage::disk('public')->exists(ltrim($user->avatar, '/')) ? asset('storage/' . ltrim($user->avatar, '/')) : null)) : null,
                'avatar_url'   => $user->avatar_url,
            ],
            'academicTerm'             => ['en' => 'Semester 1 • Academic Year 2026-2027', 'km' => 'ឆមាសទី ១ • ឆ្នាំសិក្សា ២០២៦-២០២៧'],
            'announcements'            => [],
            'unreadAnnouncementsCount' => 0,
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
            'aiRecommendations'        => [],
            'achievements'             => [],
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
                $computedProgress = app(CourseProgressService::class)->calculateForEnrollments($user, $enrollments);
            }

            $enrolledCount = $computedProgress->count();
            $completedCount = $computedProgress->where('state', 'completed')->count();
            $inProgressCount = $computedProgress->whereIn('state', ['in_progress', 'not_started'])->count();
        } catch (\Throwable $e) {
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
            Log::warning('Dashboard certificates count query failed: ' . $e->getMessage());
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
            $tables = Cache::remember('student_dash_schema_tables_v1', 3600, function () {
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
            if ($this->hasTableCached('academic_years')) {
                $year = AcademicYear::where('is_active', true)
                    ->orWhere('status', 'active')
                    ->orderByDesc('is_active')
                    ->orderByDesc('id')
                    ->first() ?? AcademicYear::latest('id')->first();
            }

            if ($this->hasTableCached('semesters')) {
                $semQuery = Semester::query();
                if ($year) {
                    $semQuery->where('academic_year_id', $year->id);
                }
                $semester = (clone $semQuery)
                    ->where(function ($q) {
                        $q->where('is_active', true)->orWhere('status', 'active');
                    })
                    ->orderByDesc('is_active')
                    ->orderByDesc('id')
                    ->first()
                    ?? Semester::where('is_active', true)->orWhere('status', 'active')->orderByDesc('is_active')->orderByDesc('id')->first();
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

            $majorName = $course->major?->name ?? 'Information Technology';
            $majorKh = $course->major?->name_kh ?: ($course->major?->name ?? 'បច្ចេកវិទ្យាព័ត៌មាន');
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

            $lastActivityEn = 'Recently';
            $lastActivityKm = 'ថ្មីៗនេះ';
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
            'major_name'    => $activeCourseItem['major_name'] ?? ($activeCourse->major?->name ?? 'Information Technology'),
            'major_kh'      => $activeCourseItem['major_kh'] ?? ($activeCourse->major?->name_kh ?: 'បច្ចេកវិទ្យាព័ត៌មាន'),
            'lessons_total'    => $contTotal,
            'lessons_done'     => $contDone,
            'last_accessed'    => $activeCourseItem['last_accessed'] ?? 'Recently',
            'last_accessed_km' => $activeCourseItem['last_accessed_km'] ?? 'ថ្មីៗនេះ',
            'teacher'       => $activeCourseItem['teacher'] ?? $progressService->cleanTeacherName($activeCourse->teacher, $activeCourse),
            'teacher_kh'    => $activeCourseItem['teacher_kh'] ?? $progressService->cleanTeacherNameKh($activeCourse->teacher, $activeCourse),
            'progress'      => (int) ($activeItem['percent'] ?? 0),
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
            'title'            => "សូមស្វាគមន៍មកកាន់ SPI E-Learning",
            'title_en'         => "Welcome to SPI E-Learning",
            'personalized'     => "{$timeGreeting} • សូមស្វាគមន៍មកកាន់ SPI E-Learning",
            'personalized_en'  => "{$timeGreetingEn} • Welcome to SPI E-Learning",
        ];
    }

    protected function buildRecentActivities(User $user): array
    {
        $recentActivitiesList = [];

        try {
            // 1. Recently opened lessons
            $recentLessons = LessonProgress::where('user_id', $user->id)
                ->select(['id', 'user_id', 'lesson_id', 'percent', 'seconds_watched', 'completed_at', 'updated_at'])
                ->with(['lesson:id,course_id,title,kh_title', 'lesson.course:id,title,title_kh'])
                ->latest('updated_at')
                ->take(4)
                ->get();

            foreach ($recentLessons as $lp) {
                if ($lp->lesson && $lp->lesson->course) {
                    $lpTime = $lp->updated_at ? $lp->updated_at->copy()->timezone(DashboardAnalyticsService::TIMEZONE) : null;
                    $recentActivitiesList[] = [
                        'id'          => 'lp-' . $lp->id,
                        'type'        => 'lesson',
                        'iconBg'      => 'bg-purple-100 text-[#7045F5] dark:bg-purple-900/40 dark:text-purple-300',
                        'title'       => $lp->lesson->title,
                        'title_km'    => $lp->lesson->kh_title ?: $lp->lesson->title,
                        'course'      => $lp->lesson->course->title,
                        'course_km'   => $lp->lesson->course->title_kh ?: $lp->lesson->course->title,
                        'time'        => $lpTime ? $lpTime->copy()->locale('en')->diffForHumans() : 'Today',
                        'time_km'     => $lpTime ? $lpTime->copy()->locale('km')->diffForHumans() : 'ថ្ងៃនេះ',
                        'href'        => "/student/my-courses/{$lp->lesson->course_id}/lessons/{$lp->lesson_id}",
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
                ->latest('submitted_at')
                ->take(3)
                ->get();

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
                    ->select(['id', 'user_id', 'course_id', 'title', 'score', 'status', 'submitted_at', 'updated_at'])
                    ->with('course:id,title,title_kh')
                    ->latest('submitted_at')
                    ->take(3)
                    ->get();

                foreach ($recentAssignments as $as) {
                    $asScore = $as->score !== null ? (int) $as->score : null;
                    $asStatusRaw = strtolower((string) ($as->status ?? 'submitted'));
                    $asStatusEn = $asStatusRaw === 'graded' ? 'Graded' : ($asStatusRaw === 'late' ? 'Submitted Late' : 'Submitted');
                    $asStatusKm = $asStatusRaw === 'graded' ? 'បានដាក់ពិន្ទុ' : ($asStatusRaw === 'late' ? 'ប្រគល់យឺត' : 'បានប្រគល់');
                    $asTime = $as->submitted_at
                        ? Carbon::parse($as->submitted_at)->timezone(DashboardAnalyticsService::TIMEZONE)
                        : ($as->updated_at ? $as->updated_at->copy()->timezone(DashboardAnalyticsService::TIMEZONE) : null);
                    $recentActivitiesList[] = [
                        'id'          => 'as-' . $as->id,
                        'type'        => 'assignment',
                        'iconBg'      => 'bg-blue-100 text-blue-600 dark:bg-blue-900/40 dark:text-blue-300',
                        'title'       => $as->title ?: 'Assignment Submission',
                        'title_km'    => $as->title ?: 'កិច្ចការបានបញ្ជូន',
                        'course'      => $as->course?->title ?? 'Course',
                        'course_km'   => $as->course?->title_kh ?: ($as->course?->title ?? 'វគ្គសិក្សា'),
                        'time'        => $asTime ? $asTime->copy()->locale('en')->diffForHumans() : 'Recently',
                        'time_km'     => $asTime ? $asTime->copy()->locale('km')->diffForHumans() : 'ថ្មីៗនេះ',
                        'href'        => '/student/assignments',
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

            // 4. Fallback to enrolled courses if student has no lesson/quiz activities yet
            if (empty($recentActivitiesList)) {
                $recentEnrollments = Enrollment::where('student_id', $user->id)
                    ->whereIn('status', ['active', 'completed'])
                    ->with('course:id,title,title_kh')
                    ->latest('enrolled_at')
                    ->take(3)
                    ->get();

                foreach ($recentEnrollments as $enr) {
                    if ($enr->course) {
                        $enrTime = $enr->enrolled_at ? $enr->enrolled_at->copy()->timezone(DashboardAnalyticsService::TIMEZONE) : null;
                        $recentActivitiesList[] = [
                            'id'          => 'enr-' . $enr->id,
                            'type'        => 'lesson',
                            'iconBg'      => 'bg-purple-100 text-[#7045F5] dark:bg-purple-900/40 dark:text-purple-300',
                            'title'       => 'Enrolled: ' . $enr->course->title,
                            'title_km'    => 'បានចុះឈ្មោះចូលរៀន៖ ' . ($enr->course->title_kh ?: $enr->course->title),
                            'course'      => $enr->course->title,
                            'course_km'   => $enr->course->title_kh ?: $enr->course->title,
                            'time'        => $enrTime ? $enrTime->copy()->locale('en')->diffForHumans() : 'Recently',
                            'time_km'     => $enrTime ? $enrTime->copy()->locale('km')->diffForHumans() : 'ថ្មីៗនេះ',
                            'href'        => "/student/courses/{$enr->course_id}/overview",
                            'timestamp'   => $enrTime ? $enrTime->timestamp : now()->timestamp,
                            'progress'    => 0,
                            'category'    => 'Course',
                            'category_km' => 'វគ្គសិក្សា',
                        ];
                    }
                }
            }

            usort($recentActivitiesList, fn ($a, $b) => $b['timestamp'] <=> $a['timestamp']);
            $recentActivitiesList = array_slice($recentActivitiesList, 0, 6);
        } catch (\Throwable $e) {
            $recentActivitiesList = [];
        }

        return $recentActivitiesList;
    }

    protected function buildUpcomingEvents(Collection $enrollments): array
    {
        $events = [];

        try {
            $activeCourseIds = $enrollments->whereIn('status', ['active', 'completed'])->pluck('course_id')->unique()->values();
            if ($activeCourseIds->isEmpty()) {
                return [];
            }

            if ($this->hasTableCached('deadlines')) {
                $deadlines = Deadline::whereIn('course_id', $activeCourseIds)
                    ->where('due_at', '>=', now())
                    ->where(function ($q) {
                        $q->whereNull('status')->orWhere('status', '!=', 'closed');
                    })
                    ->with('course:id,title,title_kh')
                    ->orderBy('due_at')
                    ->take(4)
                    ->get();

                foreach ($deadlines as $d) {
                    $dueAt = $d->due_at ? Carbon::parse($d->due_at)->timezone(DashboardAnalyticsService::TIMEZONE) : null;
                    $diffHours = $dueAt ? now(DashboardAnalyticsService::TIMEZONE)->diffInHours($dueAt, false) : 999;
                    $status = $diffHours <= 24 ? 'urgent' : ($diffHours <= 72 ? 'due_soon' : 'upcoming');
                    $statusKm = $diffHours <= 24 ? 'ជិតផុតកំណត់' : ($diffHours <= 72 ? 'ជិតដល់ពេល' : 'ខាងមុខ');
                    $isQuiz = strtolower((string) ($d->linked_type ?? '')) === 'quiz';
                    $href = $isQuiz
                        ? (!empty($d->linked_id) ? "/student/quiz/{$d->linked_id}" : '/student/quizzes/practice')
                        : '/student/assignments';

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

            if (count($events) < 4 && $this->hasTableCached('teacher_schedules')) {
                $liveClasses = TeacherSchedule::whereIn('course_id', $activeCourseIds)
                    ->where('start_at', '>=', now())
                    ->whereIn('status', ['upcoming', 'live'])
                    ->with('course:id,title,title_kh')
                    ->orderBy('start_at')
                    ->take(4 - count($events))
                    ->get();

                foreach ($liveClasses as $lc) {
                    $startAt = $lc->start_at ? Carbon::parse($lc->start_at)->timezone(DashboardAnalyticsService::TIMEZONE) : null;
                    $diffHours = $startAt ? now(DashboardAnalyticsService::TIMEZONE)->diffInHours($startAt, false) : 999;
                    $status = $diffHours <= 24 ? 'urgent' : ($diffHours <= 72 ? 'due_soon' : 'upcoming');
                    $statusKm = $diffHours <= 24 ? 'ជិតចាប់ផ្តើម' : ($diffHours <= 72 ? 'ជិតដល់ពេល' : 'ខាងមុខ');

                    $events[] = [
                        'id'        => 'lc-' . $lc->id,
                        'type'      => 'live',
                        'title'     => $lc->title,
                        'title_km'  => $lc->title,
                        'course'    => $lc->course?->title ?? 'Live Class',
                        'course_km' => $lc->course?->title_kh ?: ($lc->course?->title ?? 'ថ្នាក់រៀនផ្ទាល់'),
                        'date'      => $startAt ? $startAt->format('M d, Y') : '',
                        'time'      => $startAt ? $startAt->format('h:i A') : '',
                        'status'    => $status,
                        'status_km' => $statusKm,
                        'href'      => '/student/calendar/live-class',
                        '_sort_ts'  => $startAt ? $startAt->timestamp : PHP_INT_MAX,
                    ];
                }
            }

            if (count($events) < 4 && $this->hasTableCached('quizzes')) {
                $quizzes = Quiz::whereIn('course_id', $activeCourseIds)
                    ->where('status', 'published')
                    ->select(['id', 'course_id', 'title', 'time_limit_minutes', 'created_at'])
                    ->with('course:id,title,title_kh')
                    ->latest('id')
                    ->take(4 - count($events))
                    ->get();

                foreach ($quizzes as $q) {
                    $refDate = $q->created_at
                        ? Carbon::parse($q->created_at)->timezone(DashboardAnalyticsService::TIMEZONE)
                        : now(DashboardAnalyticsService::TIMEZONE);
                    $durationMins = (int) ($q->time_limit_minutes ?: 15);
                    $events[] = [
                        'id'        => 'qz-' . $q->id,
                        'type'      => 'quiz',
                        'title'     => $q->title,
                        'title_km'  => $q->title,
                        'course'    => $q->course?->title ?? 'Course',
                        'course_km' => $q->course?->title_kh ?: ($q->course?->title ?? 'វគ្គសិក្សា'),
                        'date'      => 'Available',
                        'date_km'   => 'អាចធ្វើបាន',
                        'time'      => $durationMins . ' mins',
                        'time_km'   => $durationMins . ' នាទី',
                        'status'    => 'upcoming',
                        'status_km' => 'ខាងមុខ',
                        'href'      => "/student/quiz/{$q->id}",
                        '_sort_ts'  => PHP_INT_MAX,
                    ];
                }
            }

            usort($events, fn ($a, $b) => ($a['_sort_ts'] ?? PHP_INT_MAX) <=> ($b['_sort_ts'] ?? PHP_INT_MAX));
            $events = array_map(function ($ev) {
                unset($ev['_sort_ts']);
                return $ev;
            }, array_slice($events, 0, 4));
        } catch (\Throwable $e) {
            Log::warning('Dashboard upcoming events query failed: ' . $e->getMessage());
            return [];
        }

        return $events;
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
            ->orderBy('id')
            ->get();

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

    protected function buildAiRecommendations(
        User $user,
        ?array $continueCourse = null,
        ?Collection $enrollments = null
    ): array
    {
        $items = [];
        $seen = [];

        try {
            if ($this->hasTableCached('ai_recommendations')) {
                $rows = AiRecommendation::where('user_id', $user->id)
                    ->where('is_dismissed', false)
                    ->with(['lesson:id,course_id,title,kh_title', 'lesson.course:id,title,title_kh'])
                    ->latest('id')
                    ->take(4)
                    ->get();

                foreach ($rows as $rec) {
                    $formatted = $this->formatAiRecommendation($rec);
                    $items[] = $formatted;
                    $seen[$formatted['type']] = true;
                }
            }
        } catch (\Throwable $e) {
            // fallback
        }

        // 1. Next Recommended Lesson
        if (!isset($seen['next_lesson']) && !isset($seen['next_module']) && !isset($seen['resume'])) {
            if (!empty($continueCourse) && !empty($continueCourse['title'])) {
                // English text uses the English titles, Khmer text the Khmer ones (each falls back to the other).
                $lessonTitleEn = ($continueCourse['lastLesson'] ?? null) ?: (($continueCourse['lastLesson_kh'] ?? null) ?: 'Next lesson');
                $lessonTitleKm = ($continueCourse['lastLesson_kh'] ?? null) ?: (($continueCourse['lastLesson'] ?? null) ?: 'មេរៀនបន្ទាប់');
                $courseTitleEn = ($continueCourse['title'] ?? null) ?: (($continueCourse['title_kh'] ?? null) ?: 'your course');
                $courseTitleKm = ($continueCourse['title_kh'] ?? null) ?: (($continueCourse['title'] ?? null) ?: 'វគ្គសិក្សា');
                $items[] = [
                    'id'             => 'rec-next-lesson',
                    'type'           => 'next_lesson',
                    'title'          => "Next Lesson: {$lessonTitleEn}",
                    'title_km'       => "មេរៀនណែនាំបន្ទាប់៖ {$lessonTitleKm}",
                    'badge'          => 'Next Lesson',
                    'badge_km'       => 'មេរៀនបន្ទាប់',
                    'desc'           => "Based on your active progress in {$courseTitleEn}, continue with this lesson.",
                    'desc_km'        => "ផ្អែកលើវឌ្ឍនភាពសិក្សារបស់អ្នកក្នុង «{$courseTitleKm}» សូមបន្តមេរៀននេះដើម្បីសម្រេចគោលដៅ។",
                    'actionLabel'    => 'Resume Lesson',
                    'actionLabel_km' => 'បន្តមេរៀន',
                    'actionHref'     => $continueCourse['href'] ?? '/student/my-courses/current',
                ];
                $seen['next_lesson'] = true;
            }
        }

        // 2. Weak Learning Topics
        if (!isset($seen['weak_topic']) && !isset($seen['remedial'])) {
            try {
                $lowAttempt = QuizAttempt::where('user_id', $user->id)
                    ->where('score', '<', 80)
                    ->with(['quiz:id,course_id,title', 'quiz.course:id,title,title_kh'])
                    ->latest('submitted_at')
                    ->first();

                if ($lowAttempt && $lowAttempt->quiz) {
                    $qTitle = $lowAttempt->quiz->title;
                    $score = round((float) $lowAttempt->score);
                    $items[] = [
                        'id'             => 'rec-weak-topic',
                        'type'           => 'weak_topic',
                        'title'          => "Strengthen: {$qTitle}",
                        'title_km'       => "ចំណុចត្រូវពង្រឹង៖ {$qTitle}",
                        'badge'          => 'Weak Topic',
                        'badge_km'       => 'ចំណុចខ្សោយ',
                        'desc'           => "Scored {$score}% on {$qTitle}. AI recommends an extra practice drill.",
                        'desc_km'        => "ពិន្ទុរបស់អ្នកលើ «{$qTitle}» គឺ {$score}%។ AI ណែនាំឱ្យអនុវត្តលំហាត់ឡើងវិញ។",
                        'actionLabel'    => 'Practice Drill',
                        'actionLabel_km' => 'អនុវត្តលំហាត់',
                        'actionHref'     => '/student/quizzes/practice',
                    ];
                    $seen['weak_topic'] = true;
                }
            } catch (\Throwable $e) {}

            if (!isset($seen['weak_topic'])) {
                $items[] = [
                    'id'             => 'rec-weak-topic-default',
                    'type'           => 'weak_topic',
                    'title'          => 'Practice & Reinforce Knowledge',
                    'title_km'       => 'ពង្រឹងចំណេះដឹងតាមរយៈ Quiz',
                    'badge'          => 'Practice Drill',
                    'badge_km'       => 'លំហាត់អនុវត្ត',
                    'desc'           => 'Complete interactive quizzes to identify and strengthen your weak topics.',
                    'desc_km'        => 'អនុវត្តកម្រងសំណួរដើម្បីវាយតម្លៃ និងពង្រឹងចំណុចខ្វះខាតរបស់អ្នក។',
                    'actionLabel'    => 'Start Practice',
                    'actionLabel_km' => 'ចាប់ផ្តើមអនុវត្ត',
                    'actionHref'     => '/student/quizzes/practice',
                ];
                $seen['weak_topic'] = true;
            }
        }

        // 3. Recommended Learning Materials
        if (!isset($seen['material']) && !isset($seen['review'])) {
            try {
                $activeCourseIds = $enrollments ? $enrollments->pluck('course_id')->filter()->all() : [];
                $material = null;
                if (!empty($activeCourseIds) && $this->hasTableCached('course_materials')) {
                    $material = CourseMaterial::whereIn('course_id', $activeCourseIds)
                        ->with('course:id,title,title_kh')
                        ->latest('id')
                        ->first();
                }

                if ($material) {
                    $matTitle = $material->title ?: 'Course Slides & Guide';
                    $matCourseEn = $material->course?->title ?: ($material->course?->title_kh ?: 'your course');
                    $matCourseKm = $material->course?->title_kh ?: ($material->course?->title ?: 'វគ្គសិក្សា');
                    $items[] = [
                        'id'             => 'rec-material-' . $material->id,
                        'type'           => 'material',
                        'title'          => "Material: {$matTitle}",
                        'title_km'       => "ឯកសារជំនួយ៖ {$matTitle}",
                        'badge'          => 'Course Material',
                        'badge_km'       => 'ឯកសារមេរៀន',
                        'desc'           => "Key study resources and slides available for {$matCourseEn}.",
                        'desc_km'        => "ឯកសារស្លាយ និងសៀវភៅជំនួយស្មារតីសម្រាប់ «{$matCourseKm}»។",
                        'actionLabel'    => 'View Material',
                        'actionLabel_km' => 'មើលឯកសារ',
                        'actionHref'     => '/student/content',
                    ];
                    $seen['material'] = true;
                }
            } catch (\Throwable $e) {}

            if (!isset($seen['material'])) {
                $items[] = [
                    'id'             => 'rec-material-default',
                    'type'           => 'material',
                    'title'          => 'Recommended Learning Resources',
                    'title_km'       => 'ឯកសារជំនួយការសិក្សាដែលណែនាំ',
                    'badge'          => 'Resources',
                    'badge_km'       => 'ឯកសារជំនួយ',
                    'desc'           => 'Review lecture slides and reference guides to prepare for assessments.',
                    'desc_km'        => 'ពិនិត្យឯកសារ និងស្លាយមេរៀនសំខាន់ៗ ដើម្បីត្រៀមខ្លួនសម្រាប់ការប្រឡង។',
                    'actionLabel'    => 'Browse Materials',
                    'actionLabel_km' => 'មើលឯកសារ',
                    'actionHref'     => '/student/content',
                ];
                $seen['material'] = true;
            }
        }

        return array_slice($items, 0, 3);
    }

    protected function formatAiRecommendation(AiRecommendation $rec): array
    {
        $type = strtolower(trim((string) $rec->type));
        $reason = trim((string) $rec->reason);
        $lesson = $rec->lesson;
        $course = $lesson?->course;

        $metaMap = [
            'weak_topic'     => [
                'title'          => $course ? "Review {$course->title}" : 'Focus on Weak Topics',
                'title_km'       => $course ? 'រំលឹកឡើងវិញ ' . ($course->title_kh ?: $course->title) : 'រំលឹកចំណុចដែលត្រូវពង្រឹង',
                'badge'          => 'Weak Topic',
                'badge_km'       => 'ចំណុចខ្សោយ',
                'actionLabel'    => 'Practice Drill',
                'actionLabel_km' => 'អនុវត្តលំហាត់',
                'href'           => '/student/quizzes/practice',
            ],
            'remedial'       => [
                'title'          => $course ? "Remedial Review: {$course->title}" : 'Remedial Review Recommended',
                'title_km'       => $course ? 'ពង្រឹងមូលដ្ឋាន៖ ' . ($course->title_kh ?: $course->title) : 'ការណែនាំរំលឹកមូលដ្ឋាន',
                'badge'          => 'Remedial',
                'badge_km'       => 'ពង្រឹងមូលដ្ឋាន',
                'actionLabel'    => 'Review Material',
                'actionLabel_km' => 'រំលឹកមេរៀន',
                'href'           => '/student/quizzes/practice',
            ],
            'review'         => [
                'title'          => $course ? "Reinforce {$course->title}" : 'Module Review Suggested',
                'title_km'       => $course ? 'ពង្រឹងបន្ថែម៖ ' . ($course->title_kh ?: $course->title) : 'រំលឹកមេរៀនបន្ថែម',
                'badge'          => 'Review',
                'badge_km'       => 'រំលឹកឡើងវិញ',
                'actionLabel'    => 'Review Quiz',
                'actionLabel_km' => 'អនុវត្ត Quiz',
                'href'           => '/student/quizzes/practice',
            ],
            'next_module'    => [
                'title'          => $course ? "Advance in {$course->title}" : 'Ready for Next Module',
                'title_km'       => $course ? 'ឈានទៅមេរៀនបន្ទាប់៖ ' . ($course->title_kh ?: $course->title) : 'ត្រៀមខ្លួនទៅជំពូកបន្ទាប់',
                'badge'          => 'Next Step',
                'badge_km'       => 'ជំហានបន្ទាប់',
                'actionLabel'    => 'Open Roadmap',
                'actionLabel_km' => 'មើលផែនទីសិក្សា',
                'href'           => '/student/ai-path/recommended',
            ],
            'resume'         => [
                'title'          => $lesson ? "Continue {$lesson->title}" : ($course ? "Continue {$course->title}" : 'Continue Active Lesson'),
                'title_km'       => $lesson ? 'បន្តមេរៀន៖ ' . ($lesson->kh_title ?: $lesson->title) : ($course ? 'បន្តវគ្គសិក្សា៖ ' . ($course->title_kh ?: $course->title) : 'បន្តការសិក្សា'),
                'badge'          => 'Active Study',
                'badge_km'       => 'កំពុងសិក្សា',
                'actionLabel'    => 'Resume Lesson',
                'actionLabel_km' => 'បន្តមេរៀន',
                'href'           => '/student/my-courses/enrolled',
            ],
            're_engage'      => [
                'title'          => 'Resume Your Study Streak',
                'title_km'       => 'ត្រឡប់មកបន្តការសិក្សារបស់អ្នក',
                'badge'          => 'Study Reminder',
                'badge_km'       => 'រំលឹកការសិក្សា',
                'actionLabel'    => 'Continue Study',
                'actionLabel_km' => 'បន្តការសិក្សា',
                'href'           => '/student/my-courses/enrolled',
            ],
        ];

        $meta = $metaMap[$type] ?? [
            'title'          => 'AI Study Recommendation',
            'title_km'       => 'ការណែនាំការសិក្សាពី AI',
            'badge'          => ucfirst(str_replace('_', ' ', $type ?: 'AI')),
            'badge_km'       => 'AI ណែនាំ',
            'actionLabel'    => 'View Details',
            'actionLabel_km' => 'មើលលម្អិត',
            'href'           => '/student/ai-path/recommended',
        ];

        $actionHref = ($lesson && $lesson->course_id)
            ? "/student/my-courses/{$lesson->course_id}/lessons/{$lesson->id}"
            : $meta['href'];

        $descKm = $this->translateRecommendationReasonToKhmer($reason);

        return [
            'id'             => $rec->id,
            'type'           => $type,
            'title'          => $meta['title'],
            'title_km'       => $meta['title_km'],
            'badge'          => $meta['badge'],
            'badge_km'       => $meta['badge_km'],
            'desc'           => $reason,
            'desc_km'        => $descKm,
            'actionLabel'    => $meta['actionLabel'],
            'actionLabel_km' => $meta['actionLabel_km'],
            'actionHref'     => $actionHref,
        ];
    }

    protected function translateRecommendationReasonToKhmer(string $reason): string
    {
        if (preg_match('/^Continue\s+(.+?):\s+Next recommended lesson is\s+(.+)\.$/i', $reason, $m)) {
            return "បន្តវគ្គ {$m[1]}៖ មេរៀនណែនាំបន្ទាប់គឺ {$m[2]}។";
        }
        if (preg_match('/Quiz score\s+(\d+%)\s+on\s+(.+?):\s+Ready to advance to Next Module/i', $reason, $m)) {
            return "ពិន្ទុ Quiz {$m[1]} ក្នុង {$m[2]}៖ អ្នករួចរាល់សម្រាប់ឈានទៅមេរៀនបន្ទាប់។";
        }
        if (preg_match('/Quiz score\s*>=?\s*(\d+%)\s+on\s+(.+?):\s+Ready to advance/i', $reason, $m)) {
            return "ពិន្ទុ Quiz >= {$m[1]} លើ {$m[2]}៖ ត្រៀមខ្លួនរួចរាល់សម្រាប់ជំពូកបន្ទាប់។";
        }
        if (preg_match('/Score\s+(\d+%)\s+in\s+(.+?):\s+Reinforcement drill recommended/i', $reason, $m)) {
            return "ពិន្ទុ {$m[1]} ក្នុង {$m[2]}៖ ណែនាំឱ្យអនុវត្តលំហាត់ពង្រឹងបន្ថែម។";
        }
        if (preg_match('/Score\s+(\d+%)\s+in\s+(.+?):\s+Remedial/i', $reason, $m)) {
            return "ពិន្ទុ {$m[1]} ក្នុង {$m[2]}៖ ណែនាំឱ្យរំលឹកមូលដ្ឋានឡើងវិញ។";
        }
        if (preg_match('/Quiz score\s+(\d+%)\s+in\s+(.+?):/i', $reason, $m)) {
            return "ពិន្ទុ Quiz {$m[1]} ក្នុង {$m[2]}៖ ណែនាំឱ្យរំលឹកវីដេអូ និងអនុវត្តលំហាត់ឡើងវិញ។";
        }
        if (preg_match('/Score below 50% in\s+(.+?):/i', $reason, $m)) {
            return "ពិន្ទុក្រោម ៥០% ក្នុង {$m[1]}៖ ណែនាំឱ្យមើលឯកសារជំនួយបន្ថែម។";
        }
        if (str_contains(strtolower($reason), 'idle for')) {
            return 'ខានចូលរៀនលើស ៣ ថ្ងៃ៖ សូមចូលបន្តការសិក្សាដើម្បីរក្សាល្បឿនសិក្សា។';
        }
        return $reason;
    }

    protected function buildAnnouncements(User $user): array
    {
        try {
            if (!$this->hasTableCached('announcements')) {
                return [[], 0];
            }

            $rows = Announcement::whereIn('audience_type', ['everyone', 'students', 'All Students & Teachers', 'Active Students'])
                ->where(function ($q) {
                    $q->whereNull('status')->orWhereIn('status', ['sent', 'scheduled', 'published']);
                })
                ->where(function ($q) {
                    $q->whereNull('scheduled_at')->orWhere('scheduled_at', '<=', now());
                })
                ->orderByDesc('is_pinned')
                ->latest('id')
                ->get();

            $readKeyMap = StudentNotificationService::getReadKeyMap($user);
            $readIds = Cache::get("user_{$user->id}_read_notifications", []);
            $seen = [];
            $items = [];
            $unreadCount = 0;

            foreach ($rows as $a) {
                $filters = is_array($a->audience_filters)
                    ? $a->audience_filters
                    : (is_string($a->audience_filters) ? json_decode($a->audience_filters, true) : []);
                if (!empty($filters['major_id']) && !empty($user->major_id) && (int) $filters['major_id'] !== (int) $user->major_id) {
                    continue;
                }

                $dedupeKey = trim((string) ($a->title_en ?: $a->title_kh)) . '|' . trim((string) ($a->body_en ?: $a->body_kh));
                if (isset($seen[$dedupeKey])) {
                    continue;
                }
                $seen[$dedupeKey] = true;

                $notifKey = 'announcement:' . (int) $a->id;
                $isRead = isset($readKeyMap[$notifKey])
                    || in_array(1000 + (int) $a->id, is_array($readIds) ? $readIds : [], true);
                if (!$isRead) {
                    $unreadCount++;
                }

                $createdAt = $a->created_at ? Carbon::parse($a->created_at)->timezone(DashboardAnalyticsService::TIMEZONE) : now();
                $items[] = [
                    'id'         => $a->id,
                    'title_en'   => $a->title_en ?: ($a->title_kh ?: 'Announcement'),
                    'title_kh'   => $a->title_kh ?: ($a->title_en ?: 'សេចក្តីប្រកាស'),
                    'body_en'    => Str::limit(strip_tags((string) ($a->body_en ?: $a->body_kh)), 140),
                    'body_kh'    => Str::limit(strip_tags((string) ($a->body_kh ?: $a->body_en)), 140),
                    'priority'   => $a->priority ?: 'normal',
                    'is_pinned'  => (bool) $a->is_pinned,
                    'is_read'    => $isRead,
                    'created_at' => $createdAt->format('M d, Y'),
                    'href'       => '/student/notifications/announcements',
                ];
            }

            return [$items, $unreadCount];
        } catch (\Throwable $e) {
            return [[], 0];
        }
    }

    protected function buildAchievements(User $user, array $statsData, int $computedCompleted, int $completedLessonsCount): array
    {
        $totalSeconds = (int) ($statsData['totalSeconds'] ?? 0);
        $avgNum = (int) ($statsData['averageScoreNum'] ?? 0);

        $streakDays = 0;
        try {
            $activeDates = [];
            $since = Carbon::now(DashboardAnalyticsService::TIMEZONE)->subDays(30)->startOfDay();

            if ($this->hasTableCached('study_daily')) {
                $sdDates = StudyDaily::where('user_id', $user->id)
                    ->where('seconds', '>', 0)
                    ->where('study_date', '>=', $since->toDateString())
                    ->pluck('study_date');
                foreach ($sdDates as $d) {
                    $activeDates[Carbon::parse($d)->format('Y-m-d')] = true;
                }
            }

            $lpDates = LessonProgress::where('user_id', $user->id)
                ->where('updated_at', '>=', $since)
                ->pluck('updated_at');
            foreach ($lpDates as $dt) {
                if ($dt) {
                    $activeDates[Carbon::parse($dt)->timezone(DashboardAnalyticsService::TIMEZONE)->format('Y-m-d')] = true;
                }
            }

            $qaDates = QuizAttempt::where('user_id', $user->id)
                ->whereNotNull('submitted_at')
                ->where('submitted_at', '>=', $since)
                ->pluck('submitted_at');
            foreach ($qaDates as $dt) {
                if ($dt) {
                    $activeDates[Carbon::parse($dt)->timezone(DashboardAnalyticsService::TIMEZONE)->format('Y-m-d')] = true;
                }
            }

            // Compute consecutive streak ending today or yesterday
            $cursor = Carbon::now(DashboardAnalyticsService::TIMEZONE)->startOfDay();
            if (!isset($activeDates[$cursor->format('Y-m-d')])) {
                $cursor->subDay();
            }
            while (isset($activeDates[$cursor->format('Y-m-d')])) {
                $streakDays++;
                $cursor->subDay();
            }
        } catch (\Throwable $e) {
            Log::warning('Dashboard streak calculation failed: ' . $e->getMessage());
            $streakDays = 0;
        }
        if ($streakDays === 0 && $totalSeconds > 0) {
            $streakDays = 1;
        }
        $hasStreak = $streakDays >= 7 || ($streakDays >= 1 && $totalSeconds >= 1800);
        $hasQuick = $computedCompleted >= 1 || $completedLessonsCount >= 1;

        $bestQuizScore = 0;
        $passedQuizzesCount = 0;
        try {
            $bestQuizScore = (int) round(QuizAttempt::where('user_id', $user->id)->max('score') ?? 0);
            $passedQuizzesCount = (int) QuizAttempt::where('user_id', $user->id)
                ->where(function ($q) {
                    $q->where('passed', true)->orWhere('score', '>=', 75);
                })
                ->count();
        } catch (\Throwable $e) {
            $bestQuizScore = 0;
            $passedQuizzesCount = 0;
        }
        $hasQuizMaster = $bestQuizScore >= 75 || $passedQuizzesCount >= 1 || ($avgNum >= 75 && QuizAttempt::where('user_id', $user->id)->exists());
        $hasEarlyBird = $totalSeconds >= 1800;

        $certsCount = (int) ($statsData['certificatesCount'] ?? 0);
        $hasTopPerformer = $certsCount >= 1 || ($avgNum >= 75 && $computedCompleted >= 1);

        return [
            [
                'id'          => 'streak',
                'title'       => '7 Days Streak',
                'title_km'    => 'រៀន ៧ ថ្ងៃជាប់',
                'desc'        => 'Studied 7 days in a row without breaking streak',
                'desc_km'     => 'រៀន ៧ ថ្ងៃជាប់គ្នាឥតដាច់',
                'type'        => 'flame',
                'color'       => 'from-amber-500 via-orange-500 to-rose-500',
                'shadowColor' => 'shadow-orange-500/30',
                'progress'    => $streakDays > 0 ? "{$streakDays}/7 Days" : '0/7 Days',
                'progress_km' => $streakDays > 0 ? "{$streakDays}/៧ ថ្ងៃ" : '០/៧ ថ្ងៃ',
                'metric'      => $streakDays,
                'href'        => '/student/progress/achievements',
                'unlocked'    => $hasStreak,
            ],
            [
                'id'          => 'quick',
                'title'       => 'Quick Learner',
                'title_km'    => 'រៀនរហ័ស',
                'desc'        => 'Completed courses and lessons at steady pace',
                'desc_km'     => 'បញ្ចប់វគ្គសិក្សានិងមេរៀនតាមល្បឿនថេរ',
                'type'        => 'book',
                'color'       => 'from-emerald-400 via-teal-500 to-cyan-600',
                'shadowColor' => 'shadow-emerald-500/30',
                'progress'    => $completedLessonsCount > 0 ? "{$completedLessonsCount} " . ($completedLessonsCount === 1 ? 'lesson' : 'lessons') : '0 lessons',
                'progress_km' => $completedLessonsCount > 0 ? "{$completedLessonsCount} មេរៀន" : '០ មេរៀន',
                'metric'      => $completedLessonsCount,
                'href'        => '/student/progress/achievements',
                'unlocked'    => $hasQuick,
            ],
            [
                'id'          => 'quiz_master',
                'title'       => 'Quiz Master',
                'title_km'    => 'ជើងខ្លាំង Quiz',
                'desc'        => 'Scored 75%+ in academic course quizzes',
                'desc_km'     => 'ទទួលបានពិន្ទុ ៧៥%+ ក្នុង Quiz វគ្គសិក្សា',
                'type'        => 'star',
                'color'       => 'from-violet-600 via-purple-600 to-fuchsia-600',
                'shadowColor' => 'shadow-purple-600/35',
                'progress'    => $bestQuizScore > 0 ? "Score: {$bestQuizScore}%" : ($avgNum > 0 ? "Avg: {$avgNum}%" : '0 Quizzes'),
                'progress_km' => $bestQuizScore > 0 ? "ពិន្ទុ: {$bestQuizScore}%" : ($avgNum > 0 ? "មធ្យម: {$avgNum}%" : '០ Quiz'),
                'metric'      => $passedQuizzesCount,
                'bestScore'   => $bestQuizScore,
                'href'        => '/student/quizzes/scores',
                'unlocked'    => $hasQuizMaster,
            ],
            [
                'id'          => 'early_bird',
                'title'       => 'Early Bird',
                'title_km'    => 'រៀនព្រលឹម',
                'desc'        => 'Active morning study sessions completed',
                'desc_km'     => 'ចូលរួមការសិក្សាពេលព្រលឹមបានទៀងទាត់',
                'type'        => 'bolt',
                'color'       => 'from-amber-400 via-yellow-500 to-amber-600',
                'shadowColor' => 'shadow-amber-500/30',
                'progress'    => round($totalSeconds / 60) > 0 ? round($totalSeconds / 60) . ' mins' : '0 mins',
                'progress_km' => round($totalSeconds / 60) > 0 ? round($totalSeconds / 60) . ' នាទី' : '០ នាទី',
                'href'        => '/student/certificates/achievements',
                'unlocked'    => $hasEarlyBird,
            ],
            [
                'id'          => 'top_performer',
                'title'       => 'Top Performer',
                'title_km'    => 'លទ្ធផលឆ្នើម',
                'desc'        => 'Earned verified certificates and honor grades',
                'desc_km'     => 'ទទួលបានវិញ្ញាបនបត្រផ្លូវការ និងនិទ្ទេសល្អ',
                'type'        => 'trophy',
                'color'       => 'from-yellow-400 via-amber-500 to-orange-600',
                'shadowColor' => 'shadow-amber-600/30',
                'progress'    => $certsCount > 0 ? "{$certsCount} " . ($certsCount === 1 ? 'cert' : 'certs') : ($avgNum > 0 ? "Avg: {$avgNum}%" : '0 certs'),
                'progress_km' => $certsCount > 0 ? "{$certsCount} វិញ្ញាបនបត្រ" : ($avgNum > 0 ? "មធ្យម: {$avgNum}%" : '០ វិញ្ញាបនបត្រ'),
                'href'        => '/student/certificates/achievements',
                'unlocked'    => $hasTopPerformer,
            ],
        ];
    }
}
