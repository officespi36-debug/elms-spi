<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseWishlist;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Models\Major;
use App\Services\CourseProgressService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

class BrowseController extends Controller
{
    private const PER_PAGE = 12;

    public function index(Request $request, CourseProgressService $progressService)
    {
        $user = $request->user();

        // Normalize scalar / legacy params cleanly before validation
        $input = $request->all();
        if (array_key_exists('category', $input) && !is_array($input['category'])) {
            $rawCat = $input['category'];
            $input['category'] = ($rawCat === null || $rawCat === '' || $rawCat === 'all') ? [] : [$rawCat];
        }
        if (array_key_exists('level', $input) && !is_array($input['level'])) {
            $rawLvl = $input['level'];
            $input['level'] = ($rawLvl === null || $rawLvl === '' || $rawLvl === 'all')
                ? []
                : [strtolower((string) $rawLvl)];
        } elseif (!empty($input['level']) && is_array($input['level'])) {
            $input['level'] = array_map(fn ($v) => is_string($v) ? strtolower($v) : $v, $input['level']);
        }

        $validator = Validator::make($input, [
            'q'          => ['nullable', 'string', 'max:100'],
            'search'     => ['nullable', 'string', 'max:100'],
            'category'   => ['nullable', 'array'],
            'category.*' => ['integer', 'min:1'],
            'major_id'   => ['nullable', 'integer', 'min:1'],
            'level'      => ['nullable', 'array'],
            'level.*'    => ['string', 'in:beginner,intermediate,advanced'],
            'price'      => ['nullable', 'string', 'in:all,free,paid'],
            'sort'       => ['nullable', 'string', 'in:popular,newest,title,duration'],
            'view'       => ['nullable', 'string', 'in:grid,list'],
            'page'       => ['nullable', 'integer', 'min:1'],
            'others'     => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        $q = trim((string) ($validated['q'] ?? ($validated['search'] ?? '')));
        $selectedCategories = array_values(array_unique(array_map('intval', $validated['category'] ?? [])));
        if (empty($selectedCategories) && !empty($validated['major_id'])) {
            $selectedCategories = [(int) $validated['major_id']];
        }
        $selectedLevels = array_values(array_unique(array_filter($validated['level'] ?? [])));
        $price = $validated['price'] ?? 'all';
        $sort = $validated['sort'] ?? 'popular';

        // A student sees the courses of their own program; those of other programs only when asked for.
        $ownMajors = $user?->role === 'student' && $user->major_id ? \App\Support\Programs::peers((int) $user->major_id) : [];
        $others = $ownMajors && (!empty($validated['others']) || array_diff($selectedCategories, $ownMajors));
        $scope = $others ? [] : $ownMajors;

        $savedView = is_array($user?->preferences) ? ($user->preferences['courses_view'] ?? 'grid') : 'grid';
        $urlView = $validated['view'] ?? null;
        if (in_array($urlView, ['grid', 'list'], true)) {
            $view = $urlView;
            if ($user && $savedView !== $urlView) {
                try {
                    $prefs = is_array($user->preferences) ? $user->preferences : [];
                    $prefs['courses_view'] = $urlView;
                    $user->preferences = $prefs;
                    $user->save();
                } catch (\Throwable $e) {
                    // Fail silently if column/schema is read-only
                }
            }
        } else {
            $view = in_array($savedView, ['grid', 'list'], true) ? $savedView : 'grid';
        }

        $hasReviewsTable = Schema::hasTable('course_reviews');
        $hasWishlistsTable = Schema::hasTable('course_wishlists');

        // Catalog version. Course, Lesson, Module and Major forget this key when they change
        // (see their booted() hooks), which starts a new token, so every page and facet cache
        // below is rebuilt right away. The TTL bounds staleness for changes the hooks miss
        // (raw SQL, enrolment counts behind the "popular" sort).
        $catalogState = Cache::remember('browse_catalog_state_v1', 300, function () {
            return [
                'total_count' => (int) Course::where('status', 'published')->count(),
                'token'       => bin2hex(random_bytes(6)),
            ];
        });
        $totalPublished = (int) ($catalogState['total_count'] ?? 0);
        $stateStamp = $totalPublished . ':' . ($catalogState['token'] ?? '');

        $filterHash = md5(json_encode([
            'q'          => $q,
            'categories' => $selectedCategories,
            'levels'     => $selectedLevels,
            'price'      => $price,
            'state'      => $stateStamp,
            'scope'      => $scope,
        ]));

        // Self-excluding facet counts cached for 60s by filter hash
        $facets = Cache::remember("browse_facets_v3_{$filterHash}", 60, function () use ($q, $selectedCategories, $selectedLevels, $price, $totalPublished, $scope) {
            // 1. Category (major) facet counts (excluding self filter: category)
            $catBase = $this->baseCatalogQuery($q, [], $selectedLevels, $price, $scope);
            $catCounts = $catBase
                ->selectRaw('courses.major_id, COUNT(*) as agg_count')
                ->groupBy('courses.major_id')
                ->pluck('agg_count', 'major_id');

            $majors = Major::query()
                ->select('id', 'name', 'name_kh', 'is_active')
                ->when($scope, fn ($query) => $query->whereIn('id', $scope))
                ->orderBy('id')
                ->get();

            $categories = [];
            $seenNamesWithCourses = [];
            foreach ($majors as $m) {
                $cnt = (int) ($catCounts[$m->id] ?? 0);
                if ($cnt > 0) {
                    $seenNamesWithCourses[strtolower(trim((string) $m->name))] = true;
                }
            }
            $emittedNames = [];
            foreach ($majors as $m) {
                $cnt = (int) ($catCounts[$m->id] ?? 0);
                $nameKey = strtolower(trim((string) $m->name));
                $isSelected = in_array((int) $m->id, $selectedCategories, true);
                // Skip duplicate major rows that have 0 courses if that major name already appeared
                if ($cnt === 0 && !$isSelected && (isset($seenNamesWithCourses[$nameKey]) || isset($emittedNames[$nameKey]))) {
                    continue;
                }
                if (!$m->is_active && $cnt === 0 && !$isSelected) {
                    continue;
                }
                $emittedNames[$nameKey] = true;
                $categories[] = [
                    'id'      => (int) $m->id,
                    'name'    => $m->name,
                    'name_kh' => $m->name_kh ?: $m->name,
                    'count'   => $cnt,
                ];
            }

            // 2. Level facet counts (excluding self filter: level)
            $lvlBase = $this->baseCatalogQuery($q, $selectedCategories, [], $price, $scope);
            $lvlCounts = $lvlBase
                ->whereNotNull('courses.level')
                ->selectRaw('LOWER(courses.level) as lvl_key, COUNT(*) as agg_count')
                ->groupBy(DB::raw('LOWER(courses.level)'))
                ->pluck('agg_count', 'lvl_key');

            $levels = [
                ['key' => 'beginner', 'count' => (int) ($lvlCounts['beginner'] ?? 0)],
                ['key' => 'intermediate', 'count' => (int) ($lvlCounts['intermediate'] ?? 0)],
                ['key' => 'advanced', 'count' => (int) ($lvlCounts['advanced'] ?? 0)],
            ];

            // 3. Price facet counts (excluding self filter: price)
            $priceBase = $this->baseCatalogQuery($q, $selectedCategories, $selectedLevels, 'all', $scope);
            $priceRow = $priceBase
                ->selectRaw('
                    COUNT(*) as all_count,
                    SUM(CASE WHEN (courses.price IS NULL OR courses.price <= 0) THEN 1 ELSE 0 END) as free_count,
                    SUM(CASE WHEN (courses.price IS NOT NULL AND courses.price > 0) THEN 1 ELSE 0 END) as paid_count
                ')
                ->first();

            $prices = [
                'all'  => (int) ($priceRow->all_count ?? 0),
                'free' => (int) ($priceRow->free_count ?? 0),
                'paid' => (int) ($priceRow->paid_count ?? 0),
            ];

            return [
                'categories'     => $categories,
                'levels'         => $levels,
                'prices'         => $prices,
                'totalPublished' => $totalPublished,
            ];
        });

        // The course cards are the same for every student: cache the page as plain arrays
        // (the cache refuses objects), keyed by filters + sort + page + catalog version.
        // With other programs shown, the student's own program comes first, unless one major was asked for.
        $page = max(1, (int) ($validated['page'] ?? 1));
        $first = $others && !$selectedCategories ? $ownMajors : [];
        $catalogPage = Cache::remember(
            "browse_page_v3_{$filterHash}_{$sort}_{$page}_" . implode('-', $first),
            60,
            fn () => $this->buildCatalogPage($q, $selectedCategories, $selectedLevels, $price, $sort, $page, $hasReviewsTable, $progressService, $first, $scope)
        );

        // This student's enrolments, progress, next lessons and wishlist, cached under a
        // fingerprint read in one query, so any change to them is picked up on the next request.
        $userState = ['status' => [], 'done' => [], 'next' => [], 'wish' => []];
        if ($user) {
            $fingerprint = $this->studentFingerprint((int) $user->id, $hasWishlistsTable);
            $userState = Cache::remember(
                'browse_student_state_v2_' . $user->id . '_' . md5($fingerprint . '|' . $stateStamp),
                300,
                fn () => $this->buildStudentState((int) $user->id, $hasWishlistsTable)
            );
        }

        $items = array_map(fn (array $course) => $this->withStudentState($course, $userState), $catalogPage['items']);

        $courses = new LengthAwarePaginator($items, (int) $catalogPage['total'], self::PER_PAGE, $page, [
            'path'     => Paginator::resolveCurrentPath(),
            'pageName' => 'page',
        ]);
        $courses->withQueryString();

        return Inertia::render('Student/Browse/Index', [
            'courses'        => $courses,
            'facets'         => $facets,
            'totalPublished' => $totalPublished,
            'ownMajors'      => $ownMajors,
            'others'         => (bool) $others,
            'filters'        => [
                'q'        => $q,
                'category' => $selectedCategories,
                'level'    => $selectedLevels,
                'price'    => $price,
                'sort'     => $sort,
                'view'     => $view,
                'page'     => (int) ($validated['page'] ?? 1),
            ],
        ]);
    }

    public function apiBrowse(Request $request)
    {
        $search = trim((string) $request->query('search', $request->query('q', '')));
        $major = trim((string) $request->query('major', ''));
        $level = strtolower(trim((string) $request->query('level', '')));
        $price = strtolower(trim((string) $request->query('price', 'all')));
        $sort = strtolower(trim((string) $request->query('sort', 'newest')));
        $perPage = min(50, max(1, (int) $request->query('per_page', 12)));

        $query = Course::query()->where('courses.status', 'published');
        if ($search !== '') {
            $query->where(function (Builder $sub) use ($search) {
                $sub->whereRaw('LOWER(courses.title) LIKE ?', ['%' . mb_strtolower($search) . '%'])
                    ->orWhereRaw('LOWER(courses.title_kh) LIKE ?', ['%' . mb_strtolower($search) . '%'])
                    ->orWhereHas('teacher', fn (Builder $t) => $t->whereRaw('LOWER(name) LIKE ?', ['%' . mb_strtolower($search) . '%'])
                        ->orWhereRaw('LOWER(name_kh) LIKE ?', ['%' . mb_strtolower($search) . '%']))
                    ->orWhereHas('major', fn (Builder $m) => $m->whereRaw('LOWER(name) LIKE ?', ['%' . mb_strtolower($search) . '%'])
                        ->orWhereRaw('LOWER(name_kh) LIKE ?', ['%' . mb_strtolower($search) . '%']));
            });
        }
        if ($major !== '' && $major !== 'all') {
            if (is_numeric($major)) {
                $query->where('major_id', (int) $major);
            } else {
                $majorLike = '%' . mb_strtolower($major) . '%';
                $query->whereHas('major', fn (Builder $m) => $m->whereRaw('LOWER(name) LIKE ?', [$majorLike])
                    ->orWhereRaw('LOWER(name_kh) LIKE ?', [$majorLike]));
            }
        }
        if (in_array($level, ['beginner', 'intermediate', 'advanced'], true)) {
            $query->whereRaw('LOWER(courses.level) = ?', [$level]);
        }
        if ($price === 'free') {
            $query->where(fn (Builder $q) => $q->whereNull('price')->orWhere('price', '<=', 0));
        } elseif ($price === 'paid') {
            $query->where(fn (Builder $q) => $q->whereNotNull('price')->where('price', '>', 0));
        }

        $query->with(['major:id,name,name_kh', 'teacher:id,name,name_kh'])
            ->withCount([
                'enrollments' => fn (Builder $e) => $e->whereIn('status', ['active', 'completed']),
            ]);
        if ($sort === 'title') {
            $query->orderBy('courses.title');
        } elseif ($sort === 'popular') {
            $query->orderByDesc('enrollments_count')->orderByDesc('courses.id');
        } elseif ($sort === 'duration') {
            $query->orderByDesc('courses.created_at');
        } else {
            $query->orderByDesc('courses.created_at')->orderByDesc('courses.id');
        }

        $paginator = $query->paginate($perPage);
        $user = $request->user();
        $courseIds = collect($paginator->items())->pluck('id');
        $enrollments = Enrollment::where('student_id', $user->id)
            ->whereIn('course_id', $courseIds)
            ->get(['course_id', 'status'])
            ->keyBy('course_id');

        $lessonRows = DB::table('lessons')
            ->leftJoin('modules', 'lessons.module_id', '=', 'modules.id')
            ->where(function ($ownership) use ($courseIds) {
                $ownership->whereIn('lessons.course_id', $courseIds)
                    ->orWhere(function ($moduleOwnership) use ($courseIds) {
                        $moduleOwnership->whereNull('lessons.course_id')
                            ->whereIn('modules.course_id', $courseIds);
                    });
            })
            ->selectRaw('COALESCE(lessons.course_id, modules.course_id) as resolved_course_id, lessons.id')
            ->get();

        $lessonIdsByCourse = [];
        foreach ($lessonRows as $row) {
            $lessonIdsByCourse[(int) $row->resolved_course_id][] = (int) $row->id;
        }

        $progressRows = LessonProgress::where('user_id', $user->id)
            ->whereIn('lesson_id', $lessonRows->pluck('id'))
            ->get(['lesson_id', 'percent', 'completed_at']);
        $progressByLesson = $progressRows->keyBy('lesson_id');

        $data = collect($paginator->items())->map(function (Course $course) use ($enrollments, $lessonIdsByCourse, $progressByLesson) {
            $lessonIds = array_values(array_unique($lessonIdsByCourse[(int) $course->id] ?? []));
            $lessonsCount = count($lessonIds);
            $completedCount = collect($lessonIds)->filter(function ($lessonId) use ($progressByLesson) {
                $progress = $progressByLesson->get($lessonId);
                return $progress && !empty($progress->completed_at);
            })->count();
            $enrollment = $enrollments->get($course->id);
            $status = $enrollment?->status;
            $enrollmentStatus = in_array($status, ['active', 'completed'], true) && $lessonsCount > 0 && $completedCount >= $lessonsCount
                ? 'completed'
                : (in_array($status, ['active', 'completed'], true) ? 'enrolled' : 'not_enrolled');
            $progressPercent = $lessonsCount > 0
                ? (int) round(($completedCount / $lessonsCount) * 100)
                : 0;

            return [
                'id' => (int) $course->id,
                'title' => $course->title,
                'title_kh' => $course->title_kh,
                'thumbnail' => $course->thumbnail,
                'major' => $course->major?->name,
                'level' => $course->level,
                'price' => (float) ($course->price ?? 0),
                'instructor_name' => $course->teacher?->name,
                'lessons_count' => $lessonsCount,
                'is_open' => (bool) ($course->is_open ?? true),
                'enrollment_status' => $enrollmentStatus,
                'progress_percent' => $enrollmentStatus === 'completed' ? 100 : $progressPercent,
            ];
        });

        return response()->json([
            'data' => $data->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
            ],
        ]);
    }

    public function apiPreview(Request $request, Course $course)
    {
        if ($course->status !== 'published') {
            return response()->json(['message' => 'Course is not published.'], 404);
        }

        $course->load(['teacher:id,name,name_kh,avatar,role', 'major:id,name,name_kh']);
        $modules = $course->modules()
            ->with(['lessons:id,module_id,title,kh_title,order,is_free_preview'])
            ->orderBy('order')
            ->get()
            ->map(fn ($module) => [
                'id' => (int) $module->id,
                'title' => $module->title,
                'title_kh' => $module->kh_title,
                'lessons' => $module->lessons->map(fn ($lesson) => [
                    'id' => (int) $lesson->id,
                    'title' => $lesson->title,
                    'title_kh' => $lesson->kh_title,
                    'order' => (int) ($lesson->order ?? 0),
                    'is_preview' => (bool) $lesson->is_free_preview,
                ]),
            ]);

        $standaloneLessons = $course->lessons()
            ->whereNull('module_id')
            ->orderBy('order')
            ->get(['id', 'title', 'kh_title', 'order', 'is_free_preview'])
            ->map(fn ($lesson) => [
                'id' => (int) $lesson->id,
                'title' => $lesson->title,
                'title_kh' => $lesson->kh_title,
                'order' => (int) ($lesson->order ?? 0),
                'is_preview' => (bool) $lesson->is_free_preview,
            ]);

        $isEnrolled = Enrollment::where('student_id', $request->user()->id)
            ->where('course_id', $course->id)
            ->whereIn('status', ['active', 'completed'])
            ->exists();

        return response()->json([
            'id' => (int) $course->id,
            'title' => $course->title,
            'title_kh' => $course->title_kh,
            'description' => $course->description,
            'description_kh' => $course->description_kh,
            'thumbnail' => $course->thumbnail,
            'level' => $course->level,
            'price' => (float) ($course->price ?? 0),
            'is_open' => (bool) ($course->is_open ?? true),
            'max_students' => $course->max_students,
            'instructor' => [
                'name' => $course->teacher?->name,
                'name_kh' => $course->teacher?->name_kh,
                'avatar' => $course->teacher?->avatar_url,
            ],
            'major' => [
                'name' => $course->major?->name,
                'name_kh' => $course->major?->name_kh,
            ],
            'modules' => $modules->values(),
            'standalone_lessons' => $standaloneLessons->values(),
            'is_enrolled' => $isEnrolled,
        ]);
    }

    public function apiEnroll(Request $request, Course $course)
    {
        $user = $request->user();
        if ($course->status !== 'published') {
            return response()->json(['message' => 'Course is not published.'], 404);
        }

        $existing = Enrollment::where('student_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        if ($existing && in_array($existing->status, ['active', 'completed'], true)) {
            return response()->json([
                'ok' => true,
                'already_enrolled' => true,
                'status' => $existing->status,
                'course_id' => $course->id,
            ], 200);
        }

        if ($closed = app(\App\Services\EnrollmentService::class)->closedReason($course)) {
            return response()->json(['message' => $closed], 422);
        }

        try {
            $enrollment = app(\App\Services\EnrollmentService::class)
                ->enroll($user, $course, 'self', $user);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => 'Could not enroll in this course.'], 500);
        }

        if ($enrollment->status === 'pending_payment') {
            return response()->json([
                'ok' => false,
                'status' => 'pending_payment',
                'checkout_href' => "/student/payments/{$course->id}/upload",
                'message' => 'Payment is required before enrollment can be activated.',
            ], 422);
        }

        Cache::forget("browse_student_state_v2_{$user->id}");
        app(\App\Services\DashboardAnalyticsService::class)->invalidateUserCache($user->id);

        return response()->json([
            'ok' => true,
            'already_enrolled' => false,
            'status' => 'active',
            'course_id' => $course->id,
            'continue_href' => "/student/my-courses/{$course->id}/continue",
        ], 201);
    }

    /**
     * One page of published courses with everything that is the same for every student.
     *
     * @param  array<int, int>     $categories
     * @param  array<int, string>  $levels
     * @param  array<int, int>     $first  majors whose courses stand before the others
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    private function buildCatalogPage(string $q, array $categories, array $levels, string $price, string $sort, int $page, bool $hasReviewsTable, CourseProgressService $progressService, array $first = [], array $scope = []): array
    {
        $query = $this->baseCatalogQuery($q, $categories, $levels, $price, $scope)
            ->with([
                'teacher:id,name,name_kh,email,avatar,role',
                'major:id,name,name_kh',
            ])
            ->withCount([
                'enrollments' => fn ($eq) => $eq->whereIn('status', ['active', 'completed']),
            ]);

        if ($hasReviewsTable) {
            $query->withCount('reviews')
                ->withAvg('reviews as reviews_avg_rating', 'rating');
        }

        if ($first) {
            $query->orderByRaw('CASE WHEN courses.major_id IN (' . implode(',', array_map('intval', $first)) . ') THEN 0 ELSE 1 END');
        }
        if ($sort === 'newest') {
            $query->orderByDesc('courses.created_at')->orderByDesc('courses.id');
        } elseif ($sort === 'title') {
            $query->orderBy('courses.title', 'asc')->orderByDesc('courses.id');
        } elseif ($sort === 'duration') {
            $query->orderByRaw('COALESCE((SELECT SUM(l.duration_seconds) FROM lessons l LEFT JOIN modules m ON l.module_id = m.id WHERE l.course_id = courses.id OR (l.course_id IS NULL AND m.course_id = courses.id)), 0) DESC')->orderByDesc('courses.id');
        } else {
            // 'popular'
            $query->orderByDesc('enrollments_count')->orderByDesc('courses.id');
        }

        $paginator = $query->paginate(self::PER_PAGE, ['*'], 'page', $page);
        $pageCourses = collect($paginator->items());

        // Resolve ownership for direct and module-linked lessons in one query.
        $courseLessonStatsByCourse = [];
        $pageCourseIds = $pageCourses->pluck('id')->all();

        if (!empty($pageCourseIds)) {
            $lessonRows = DB::table('lessons')
                ->leftJoin('modules', 'lessons.module_id', '=', 'modules.id')
                ->where(function ($ownership) use ($pageCourseIds) {
                    $ownership->whereIn('lessons.course_id', $pageCourseIds)
                        ->orWhere(function ($moduleOwnership) use ($pageCourseIds) {
                            $moduleOwnership->whereNull('lessons.course_id')
                                ->whereIn('modules.course_id', $pageCourseIds);
                        });
                })
                ->selectRaw('COALESCE(lessons.course_id, modules.course_id) as cid, COUNT(DISTINCT lessons.id) as l_count, COALESCE(SUM(lessons.duration_seconds), 0) as dur_sum')
                ->groupByRaw('COALESCE(lessons.course_id, modules.course_id)')
                ->get();

            foreach ($lessonRows as $row) {
                $courseLessonStatsByCourse[(int) $row->cid] = [
                    'count'    => (int) $row->l_count,
                    'duration' => (int) $row->dur_sum,
                ];
            }
        }

        $items = $pageCourses->map(function (Course $c) use ($courseLessonStatsByCourse, $progressService, $hasReviewsTable) {
            $lessonStats = $courseLessonStatsByCourse[$c->id] ?? ['count' => 0, 'duration' => 0];
            $lessonsCount = $lessonStats['count'];
            $durationSeconds = $lessonStats['duration'];

            $reviewsCount = $hasReviewsTable ? (int) ($c->reviews_count ?? 0) : 0;
            $avgRating = ($hasReviewsTable && $reviewsCount >= 3 && $c->reviews_avg_rating !== null)
                ? round((float) $c->reviews_avg_rating, 1)
                : null;

            $priceVal = (float) ($c->price ?? 0);
            $isFree = $priceVal <= 0;

            $thumb = $c->thumbnail ? trim((string) $c->thumbnail) : null;
            if ($thumb && !str_starts_with($thumb, 'http://') && !str_starts_with($thumb, 'https://') && !str_starts_with($thumb, '/')) {
                $cleanPath = ltrim($thumb, '/');
                if (Storage::disk('public')->exists($cleanPath)) {
                    $thumb = asset('storage/' . $cleanPath);
                } else {
                    $thumb = null;
                }
            }

            $teacherName = $c->teacher
                ? $progressService->cleanTeacherName($c->teacher, $c)
                : null;
            $teacherNameKh = $c->teacher
                ? $progressService->cleanTeacherNameKh($c->teacher, $c)
                : null;

            $levelKey = $c->level ? strtolower(trim((string) $c->level)) : null;

            return [
                'id'               => (int) $c->id,
                'slug'             => $c->code ?: ('course-' . $c->id),
                'code'             => $c->code ?: null,
                'title'            => $c->title,
                'titleKh'          => $c->title_kh ?: $c->title,
                'description'      => $c->description ? trim((string) $c->description) : null,
                'descriptionKh'    => $c->description_kh ? trim((string) $c->description_kh) : ($c->description ? trim((string) $c->description) : null),
                'thumbnail'        => $thumb ?: null,
                'majorId'          => $c->major_id ? (int) $c->major_id : null,
                'category'         => $c->major?->name ?: null,
                'categoryKh'       => $c->major?->name_kh ?: ($c->major?->name ?: null),
                'level'            => $levelKey,
                'levelLabel'       => $levelKey ? ucfirst($levelKey) : null,
                'lessonsCount'      => $lessonsCount,
                'lessonsDoneCount'  => 0,
                'durationSeconds'   => $durationSeconds,
                'duration'          => $this->formatDuration($durationSeconds),
                'enrollmentsCount'  => (int) ($c->enrollments_count ?? 0),
                'price'             => $priceVal,
                'priceDisplay'      => $isFree ? 'Free' : ('$' . number_format($priceVal, 2)),
                'isFree'            => $isFree,
                'rating'            => $avgRating,
                'reviewsCount'      => $reviewsCount,
                'isWishlisted'      => false,
                'isComingSoon'      => $lessonsCount === 0,
                'isOpen'            => Schema::hasColumn('courses', 'is_open') ? (bool) ($c->is_open ?? true) : true,
                'maxStudents'       => Schema::hasColumn('courses', 'max_students') ? ($c->max_students !== null ? (int) $c->max_students : null) : null,
                'cardState'         => $lessonsCount === 0 ? 'coming_soon' : 'not_enrolled',
                'enrollmentStatus'  => 'not_enrolled',
                'instructor'        => [
                    'name'    => $teacherName,
                    'name_kh' => $teacherNameKh ?: ($c->teacher?->name_kh ?: $teacherName),
                    'avatar'  => $c->teacher?->avatar_url ?: null,
                    'role'    => 'Instructor',
                ],
                'overviewHref'      => "/student/courses/{$c->id}/overview",
                'courseDetailsHref' => "/student/courses/{$c->id}",
                'browseShowHref'    => "/student/browse/{$c->id}",
                'continueHref'      => "/student/my-courses/{$c->id}/continue",
                'enrollHref'        => "/student/courses/{$c->id}/enroll",
                'checkoutHref'      => "/student/payments/{$c->id}/upload",
            ];
        })->values()->all();

        return [
            'items' => $items,
            'total' => (int) $paginator->total(),
        ];
    }

    /**
     * Counts and last-change times of this student's enrolments, lesson progress and wishlist,
     * read in one round-trip. Any change to those rows changes the string.
     */
    private function studentFingerprint(int $userId, bool $hasWishlistsTable): string
    {
        $sql = 'SELECT
            (SELECT COUNT(*) FROM enrollments WHERE student_id = ?) AS e_count,
            (SELECT MAX(updated_at) FROM enrollments WHERE student_id = ?) AS e_max,
            (SELECT COUNT(*) FROM lesson_progress WHERE user_id = ?) AS p_count,
            (SELECT MAX(updated_at) FROM lesson_progress WHERE user_id = ?) AS p_max';
        $bindings = [$userId, $userId, $userId, $userId];

        if ($hasWishlistsTable) {
            $sql .= ',
            (SELECT COUNT(*) FROM course_wishlists WHERE user_id = ?) AS w_count,
            (SELECT MAX(id) FROM course_wishlists WHERE user_id = ?) AS w_max';
            $bindings[] = $userId;
            $bindings[] = $userId;
        }

        $row = (array) (DB::selectOne($sql, $bindings) ?? []);

        return implode('|', array_map(fn ($v) => (string) $v, $row));
    }

    /**
     * Everything Browse needs about one student, as plain arrays keyed by course id:
     * enrolment status, lessons completed, the lesson to open next, and wishlisted courses.
     *
     * @return array{status: array<int, string>, done: array<int, int>, next: array<int, int>, wish: array<int, bool>}
     */
    private function buildStudentState(int $userId, bool $hasWishlistsTable): array
    {
        $statusByCourse = Enrollment::where('student_id', $userId)
            ->pluck('status', 'course_id')
            ->mapWithKeys(fn ($status, $cid) => [(int) $cid => (string) $status])
            ->all();

        $enrolledOrCompletedCourseIds = array_keys(array_filter($statusByCourse, fn ($s) => in_array($s, ['active', 'completed'], true)));

        $completedLessonIdsByCourse = [];
        $doneByCourse = [];
        if (!empty($enrolledOrCompletedCourseIds)) {
            $completedRows = LessonProgress::query()
                ->join('lessons', 'lesson_progress.lesson_id', '=', 'lessons.id')
                ->leftJoin('modules', 'lessons.module_id', '=', 'modules.id')
                ->where('lesson_progress.user_id', $userId)
                ->where(function ($cq) use ($enrolledOrCompletedCourseIds) {
                    $cq->whereIn('lessons.course_id', $enrolledOrCompletedCourseIds)
                        ->orWhereIn('modules.course_id', $enrolledOrCompletedCourseIds);
                })
                ->whereNotNull('lesson_progress.completed_at')
                ->selectRaw('COALESCE(lessons.course_id, modules.course_id) as resolved_course_id, lessons.id as lesson_id')
                ->distinct()
                ->get();

            foreach ($completedRows as $row) {
                $completedLessonIdsByCourse[(int) $row->resolved_course_id][(int) $row->lesson_id] = true;
            }
            foreach ($completedLessonIdsByCourse as $cid => $lidMap) {
                $doneByCourse[$cid] = count($lidMap);
            }
        }

        // The lesson each enrolled course opens on, so the card links straight to it (no 302)
        $nextLessonIdByCourse = [];
        if (!empty($enrolledOrCompletedCourseIds)) {
            $lessonRows = DB::table('lessons')
                ->leftJoin('modules', 'lessons.module_id', '=', 'modules.id')
                ->where(function ($lq) use ($enrolledOrCompletedCourseIds) {
                    $lq->whereIn('lessons.course_id', $enrolledOrCompletedCourseIds)
                        ->orWhereIn('modules.course_id', $enrolledOrCompletedCourseIds);
                })
                ->select(['lessons.id as lesson_id'])
                ->selectRaw('COALESCE(lessons.course_id, modules.course_id) as resolved_course_id')
                ->orderBy('modules.order')
                ->orderBy('lessons.order')
                ->orderBy('lessons.id')
                ->get();

            $firstLessonByCourse = [];
            foreach ($lessonRows as $lr) {
                $cid = (int) $lr->resolved_course_id;
                $lid = (int) $lr->lesson_id;
                if (!isset($firstLessonByCourse[$cid])) {
                    $firstLessonByCourse[$cid] = $lid;
                }
                if (!isset($nextLessonIdByCourse[$cid])) {
                    if (empty($completedLessonIdsByCourse[$cid][$lid])) {
                        $nextLessonIdByCourse[$cid] = $lid;
                    }
                }
            }
            foreach ($firstLessonByCourse as $cid => $firstLid) {
                if (!isset($nextLessonIdByCourse[$cid])) {
                    $nextLessonIdByCourse[$cid] = $firstLid;
                }
            }
        }

        $wishlisted = [];
        if ($hasWishlistsTable) {
            foreach (CourseWishlist::where('user_id', $userId)->pluck('course_id') as $cid) {
                $wishlisted[(int) $cid] = true;
            }
        }

        return [
            'status' => $statusByCourse,
            'done'   => $doneByCourse,
            'next'   => $nextLessonIdByCourse,
            'wish'   => $wishlisted,
        ];
    }

    /**
     * Put one student's state on a shared course card.
     *
     * @param  array<string, mixed>  $course
     * @param  array{status: array<int, string>, done: array<int, int>, next: array<int, int>, wish: array<int, bool>}  $state
     * @return array<string, mixed>
     */
    private function withStudentState(array $course, array $state): array
    {
        $cid = (int) $course['id'];
        $lessonsCount = (int) $course['lessonsCount'];
        $status = $state['status'][$cid] ?? null;
        $lessonsDoneCount = (int) ($state['done'][$cid] ?? 0);

        $isComingSoon = $lessonsCount === 0;
        $isCompleted = false;
        $isEnrolled = false;
        $isPendingPayment = false;

        if (!$isComingSoon && $status !== null) {
            if (in_array($status, ['active', 'completed'], true)) {
                if ($lessonsDoneCount >= $lessonsCount) {
                    $isCompleted = true;
                } else {
                    $isEnrolled = true;
                }
            } elseif ($status === 'pending_payment') {
                $isPendingPayment = true;
            }
        }

        $course['lessonsDoneCount'] = $lessonsDoneCount;
        $course['isWishlisted'] = !empty($state['wish'][$cid]);
        $isClosed = !$course['isOpen'];
        if ($isClosed === false && $course['maxStudents'] !== null) {
            $activeEnrollmentCount = Enrollment::where('course_id', $cid)
                ->whereIn('status', ['active', 'completed'])
                ->count();
            $isClosed = $activeEnrollmentCount >= (int) $course['maxStudents'];
        }
        $course['cardState'] = $isComingSoon
            ? 'coming_soon'
            : ($isCompleted
                ? 'completed'
                : ($isEnrolled
                    ? 'enrolled'
                    : ($isPendingPayment
                        ? 'pending_payment'
                        : ($isClosed ? 'closed' : 'not_enrolled'))));
        $course['enrollmentStatus'] = $isCompleted ? 'completed' : ($isEnrolled ? 'enrolled' : ($isPendingPayment ? 'pending_payment' : 'not_enrolled'));
        if (!empty($state['next'][$cid])) {
            $course['continueHref'] = "/student/my-courses/{$cid}/lessons/{$state['next'][$cid]}";
        }

        return $course;
    }

    public function show(Request $request, Course $course, CourseProgressService $progressService)
    {
        if ($course->status !== 'published') {
            $user = $request->user();
            $hasEnrollment = $user
                ? Enrollment::where('course_id', $course->id)->where('student_id', $user->id)->exists()
                : false;
            if (!$hasEnrollment) {
                abort(404);
            }
        }

        return app(CourseController::class)->overview($request, $progressService, $course);
    }

    public function storeWishlist(Request $request, Course $course)
    {
        if ($course->status !== 'published') {
            abort(404);
        }

        if (!Schema::hasTable('course_wishlists')) {
            if ($request->expectsJson() && !$request->header('X-Inertia')) {
                return response()->json(['ok' => false, 'message' => 'Wishlist unavailable.'], 503);
            }
            return back();
        }

        $user = $request->user();
        $existing = CourseWishlist::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        if ($request->boolean('toggle') && $existing) {
            $existing->delete();
            $wishlisted = false;
        } else {
            if (!$existing) {
                try {
                    CourseWishlist::firstOrCreate(
                        [
                            'user_id'   => $user->id,
                            'course_id' => $course->id,
                        ],
                        [
                            'created_at' => now(),
                        ]
                    );
                } catch (\Illuminate\Database\QueryException $e) {
                    // Concurrent double-click race on unique (user_id, course_id): verify row exists
                    if (!CourseWishlist::where('user_id', $user->id)->where('course_id', $course->id)->exists()) {
                        throw $e;
                    }
                }
            }
            $wishlisted = true;
        }

        Cache::forget("student_course_overview_{$user->id}_{$course->id}_v1");

        if ($request->expectsJson() && !$request->header('X-Inertia')) {
            return response()->json([
                'ok'         => true,
                'wishlisted' => $wishlisted,
                'course_id'  => $course->id,
            ]);
        }

        return back();
    }

    public function destroyWishlist(Request $request, Course $course)
    {
        if ($course->status !== 'published') {
            abort(404);
        }

        if (!Schema::hasTable('course_wishlists')) {
            if ($request->expectsJson() && !$request->header('X-Inertia')) {
                return response()->json(['ok' => false, 'message' => 'Wishlist unavailable.'], 503);
            }
            return back();
        }

        $user = $request->user();
        CourseWishlist::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->delete();

        Cache::forget("student_course_overview_{$user->id}_{$course->id}_v1");

        if ($request->expectsJson() && !$request->header('X-Inertia')) {
            return response()->json([
                'ok'         => true,
                'wishlisted' => false,
                'course_id'  => $course->id,
            ]);
        }

        return back();
    }

    /**
     * Build shared published catalog base query with optional filters.
     *
     * @param  array<int, int>     $categories
     * @param  array<int, string>  $levels
     */
    private function baseCatalogQuery(string $q, array $categories, array $levels, string $price, array $scope = []): Builder
    {
        $query = Course::query()->where('courses.status', 'published')
            ->when($scope, fn (Builder $own) => $own->whereIn('courses.major_id', $scope));

        if ($q !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
            $likeLower = '%' . mb_strtolower($escaped, 'UTF-8') . '%';
            $query->where(function (Builder $sub) use ($likeLower) {
                $sub->whereRaw('LOWER(courses.title) LIKE ?', [$likeLower])
                    ->orWhereRaw('LOWER(courses.title_kh) LIKE ?', [$likeLower])
                    ->orWhereRaw('LOWER(courses.description) LIKE ?', [$likeLower])
                    ->orWhereRaw('LOWER(courses.description_kh) LIKE ?', [$likeLower])
                    ->orWhereRaw('LOWER(courses.code) LIKE ?', [$likeLower])
                    ->orWhereHas('teacher', function (Builder $tq) use ($likeLower) {
                        $tq->whereRaw('LOWER(name) LIKE ?', [$likeLower])
                            ->orWhereRaw('LOWER(name_kh) LIKE ?', [$likeLower]);
                    })
                    ->orWhereHas('major', function (Builder $mq) use ($likeLower) {
                        $mq->whereRaw('LOWER(name) LIKE ?', [$likeLower])
                            ->orWhereRaw('LOWER(name_kh) LIKE ?', [$likeLower]);
                    });
            });
        }

        if (!empty($categories)) {
            $query->whereIn('courses.major_id', $categories);
        }

        if (!empty($levels)) {
            $query->whereIn(DB::raw('LOWER(courses.level)'), $levels);
        }

        if ($price === 'free') {
            $query->where(function (Builder $pq) {
                $pq->whereNull('courses.price')
                    ->orWhere('courses.price', '<=', 0);
            });
        } elseif ($price === 'paid') {
            $query->whereNotNull('courses.price')
                ->where('courses.price', '>', 0);
        }

        return $query;
    }

    private function formatDuration(int $seconds): ?string
    {
        if ($seconds <= 0) {
            return null;
        }
        $totalMinutes = (int) round($seconds / 60);
        if ($totalMinutes <= 0) {
            return '1m';
        }
        $hours = intdiv($totalMinutes, 60);
        $mins = $totalMinutes % 60;
        if ($hours > 0) {
            return $hours . 'h ' . str_pad((string) $mins, 2, '0', STR_PAD_LEFT) . 'm';
        }
        return $mins . 'm';
    }
}
