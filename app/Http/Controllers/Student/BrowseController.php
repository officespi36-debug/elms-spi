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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

class BrowseController extends Controller
{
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
            'category.*' => ['integer', 'exists:majors,id'],
            'major_id'   => ['nullable', 'integer', 'exists:majors,id'],
            'level'      => ['nullable', 'array'],
            'level.*'    => ['string', 'in:beginner,intermediate,advanced'],
            'price'      => ['nullable', 'string', 'in:all,free,paid'],
            'sort'       => ['nullable', 'string', 'in:popular,newest,title,duration'],
            'view'       => ['nullable', 'string', 'in:grid,list'],
            'page'       => ['nullable', 'integer', 'min:1'],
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

        // Lightweight state stamp so cache updates immediately when catalog rows change
        $catalogState = Cache::remember('browse_catalog_state_v1', 15, function () {
            $row = Course::where('status', 'published')
                ->selectRaw('COUNT(*) as total_count, MAX(updated_at) as max_updated')
                ->first();

            return [
                'total_count' => (int) ($row->total_count ?? 0),
                'max_updated' => $row->max_updated ? (string) $row->max_updated : null,
            ];
        });
        $totalPublished = (int) ($catalogState['total_count'] ?? 0);
        $stateStamp = $totalPublished . ':' . ($catalogState['max_updated'] ?? '');

        $filterHash = md5(json_encode([
            'q'          => $q,
            'categories' => $selectedCategories,
            'levels'     => $selectedLevels,
            'price'      => $price,
            'state'      => $stateStamp,
        ]));

        // Self-excluding facet counts cached for 60s by filter hash
        $facets = Cache::remember("browse_facets_v2_{$filterHash}", 60, function () use ($q, $selectedCategories, $selectedLevels, $price, $totalPublished) {
            // 1. Category (major) facet counts (excluding self filter: category)
            $catBase = $this->baseCatalogQuery($q, [], $selectedLevels, $price);
            $catCounts = $catBase
                ->selectRaw('courses.major_id, COUNT(*) as agg_count')
                ->groupBy('courses.major_id')
                ->pluck('agg_count', 'major_id');

            $majors = Major::query()
                ->select('id', 'name', 'name_kh', 'is_active')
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
            $lvlBase = $this->baseCatalogQuery($q, $selectedCategories, [], $price);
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
            $priceBase = $this->baseCatalogQuery($q, $selectedCategories, $selectedLevels, 'all');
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

        // Main paginated catalog query (0 N+1)
        $query = $this->baseCatalogQuery($q, $selectedCategories, $selectedLevels, $price)
            ->with([
                'teacher:id,name,name_kh,email,avatar,role',
                'major:id,name,name_kh',
            ])
            ->withCount('lessons')
            ->withSum('lessons as duration_seconds_sum', 'duration_seconds')
            ->withCount([
                'enrollments' => fn ($eq) => $eq->whereIn('status', ['active', 'completed']),
            ]);

        if ($hasReviewsTable) {
            $query->withCount('reviews')
                ->withAvg('reviews as reviews_avg_rating', 'rating');
        }

        if ($sort === 'newest') {
            $query->orderByDesc('courses.created_at')->orderByDesc('courses.id');
        } elseif ($sort === 'title') {
            $query->orderBy('courses.title', 'asc')->orderByDesc('courses.id');
        } elseif ($sort === 'duration') {
            $query->orderByRaw('COALESCE((SELECT SUM(l.duration_seconds) FROM lessons l LEFT JOIN modules m ON l.module_id = m.id WHERE l.course_id = courses.id OR m.course_id = courses.id), 0) DESC')->orderByDesc('courses.id');
        } else {
            // 'popular'
            $query->orderByDesc('enrollments_count')->orderByDesc('courses.id');
        }

        $courses = $query->paginate(12)->withQueryString();
        $pageCourseIds = collect($courses->items())->pluck('id')->all();

        // Fallback batch query for courses whose lessons are linked via modules (lessons.course_id IS NULL)
        $moduleLessonStatsByCourse = [];
        $zeroDirectLessonCourseIds = collect($courses->items())
            ->filter(fn (Course $c) => (int) ($c->lessons_count ?? 0) === 0)
            ->pluck('id')
            ->all();

        if (!empty($zeroDirectLessonCourseIds)) {
            $modRows = DB::table('lessons')
                ->join('modules', 'lessons.module_id', '=', 'modules.id')
                ->whereIn('modules.course_id', $zeroDirectLessonCourseIds)
                ->selectRaw('modules.course_id as cid, COUNT(DISTINCT lessons.id) as l_count, COALESCE(SUM(lessons.duration_seconds), 0) as dur_sum')
                ->groupBy('modules.course_id')
                ->get();

            foreach ($modRows as $mr) {
                $moduleLessonStatsByCourse[(int) $mr->cid] = [
                    'count'    => (int) $mr->l_count,
                    'duration' => (int) $mr->dur_sum,
                ];
            }
        }

        // Batch per-user enrollment, completion, next-lesson resolution, and wishlist lookup (0 N+1)
        $enrollmentsByCourse = collect();
        $completedLessonsByCourse = [];
        $completedLessonIdsByCourse = [];
        $nextLessonIdByCourse = [];
        $wishlistedIds = [];

        if ($user && !empty($pageCourseIds)) {
            $enrollmentsByCourse = Enrollment::where('student_id', $user->id)
                ->whereIn('course_id', $pageCourseIds)
                ->get()
                ->keyBy('course_id');

            $activeCourseIds = $enrollmentsByCourse
                ->filter(fn ($e) => $e->status === 'active')
                ->keys()
                ->all();

            $enrolledOrCompletedCourseIds = $enrollmentsByCourse
                ->filter(fn ($e) => in_array($e->status, ['active', 'completed'], true))
                ->keys()
                ->all();

            if (!empty($activeCourseIds)) {
                $completedRows = LessonProgress::query()
                    ->join('lessons', 'lesson_progress.lesson_id', '=', 'lessons.id')
                    ->leftJoin('modules', 'lessons.module_id', '=', 'modules.id')
                    ->where('lesson_progress.user_id', $user->id)
                    ->where(function ($cq) use ($activeCourseIds) {
                        $cq->whereIn('lessons.course_id', $activeCourseIds)
                            ->orWhereIn('modules.course_id', $activeCourseIds);
                    })
                    ->where(function ($pq) {
                        $pq->whereNotNull('lesson_progress.completed_at')
                            ->orWhere('lesson_progress.percent', '>=', 90);
                    })
                    ->selectRaw('COALESCE(lessons.course_id, modules.course_id) as resolved_course_id, lessons.id as lesson_id')
                    ->distinct()
                    ->get();

                foreach ($completedRows as $row) {
                    $cid = (int) $row->resolved_course_id;
                    $lid = (int) $row->lesson_id;
                    $completedLessonIdsByCourse[$cid][$lid] = true;
                }
                foreach ($completedLessonIdsByCourse as $cid => $lidMap) {
                    $completedLessonsByCourse[$cid] = count($lidMap);
                }
            }

            // Resolve direct target lesson ID per enrolled/completed course in 1 batch query (eliminates 302 redirect round-trip)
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
                    $enrollment = $enrollmentsByCourse->get($cid);
                    if ($enrollment && $enrollment->status === 'active' && !isset($nextLessonIdByCourse[$cid])) {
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

            if ($hasWishlistsTable) {
                $wishlistedIds = CourseWishlist::where('user_id', $user->id)
                    ->whereIn('course_id', $pageCourseIds)
                    ->pluck('course_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }
        }

        $formattedCourses = $courses->through(function (Course $c) use (
            $enrollmentsByCourse,
            $completedLessonsByCourse,
            $nextLessonIdByCourse,
            $moduleLessonStatsByCourse,
            $wishlistedIds,
            $progressService,
            $hasReviewsTable
        ) {
            $lessonsCount = (int) ($c->lessons_count ?? 0);
            $durationSeconds = (int) ($c->duration_seconds_sum ?? 0);
            if ($lessonsCount === 0 && isset($moduleLessonStatsByCourse[$c->id])) {
                $lessonsCount = $moduleLessonStatsByCourse[$c->id]['count'];
                $durationSeconds = $moduleLessonStatsByCourse[$c->id]['duration'];
            }
            $enrollment = $enrollmentsByCourse->get($c->id);

            $lessonsDoneCount = (int) ($completedLessonsByCourse[$c->id] ?? 0);
            $isComingSoon = $lessonsCount === 0;
            $isCompleted = false;
            $isEnrolled = false;
            $isPendingPayment = false;

            if (!$isComingSoon && $enrollment) {
                if ($enrollment->status === 'completed') {
                    $isCompleted = true;
                } elseif ($enrollment->status === 'active') {
                    if ($lessonsCount > 0 && $lessonsDoneCount >= $lessonsCount) {
                        $isCompleted = true;
                    } else {
                        $isEnrolled = true;
                    }
                } elseif ($enrollment->status === 'pending_payment') {
                    $isPendingPayment = true;
                }
            }

            $cardState = $isComingSoon
                ? 'coming_soon'
                : ($isCompleted ? 'completed' : ($isEnrolled ? 'enrolled' : ($isPendingPayment ? 'pending_payment' : 'not_enrolled')));

            $reviewsCount = $hasReviewsTable ? (int) ($c->reviews_count ?? 0) : 0;
            $avgRating = ($hasReviewsTable && $reviewsCount >= 3 && $c->reviews_avg_rating !== null)
                ? round((float) $c->reviews_avg_rating, 1)
                : null;

            $priceVal = (float) ($c->price ?? 0);
            $isFree = $priceVal <= 0;

            $thumb = $c->thumbnail ? trim((string) $c->thumbnail) : null;
            if ($thumb && !str_starts_with($thumb, 'http://') && !str_starts_with($thumb, 'https://') && !str_starts_with($thumb, '/')) {
                $thumb = asset('storage/' . ltrim($thumb, '/'));
            }

            $teacherName = $c->teacher
                ? $progressService->cleanTeacherName($c->teacher, $c)
                : null;
            $teacherNameKh = $c->teacher
                ? $progressService->cleanTeacherNameKh($c->teacher, $c)
                : null;

            $levelKey = $c->level ? strtolower(trim((string) $c->level)) : null;

            return [
                'id'               => $c->id,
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
                'lessonsDoneCount'  => $lessonsDoneCount,
                'durationSeconds'   => $durationSeconds,
                'duration'          => $this->formatDuration($durationSeconds),
                'enrollmentsCount'  => (int) ($c->enrollments_count ?? 0),
                'price'             => $priceVal,
                'priceDisplay'      => $isFree ? 'Free' : ('$' . number_format($priceVal, 2)),
                'isFree'            => $isFree,
                'rating'            => $avgRating,
                'reviewsCount'      => $reviewsCount,
                'isWishlisted'      => in_array((int) $c->id, $wishlistedIds, true),
                'isComingSoon'      => $isComingSoon,
                'cardState'         => $cardState,
                'enrollmentStatus'  => $isCompleted ? 'completed' : ($isEnrolled ? 'enrolled' : ($isPendingPayment ? 'pending_payment' : 'not_enrolled')),
                'instructor'        => [
                    'name'    => $teacherName,
                    'name_kh' => $teacherNameKh ?: ($c->teacher?->name_kh ?: $teacherName),
                    'avatar'  => $c->teacher?->avatar_url ?: null,
                    'role'    => 'Instructor',
                ],
                'overviewHref'      => "/student/courses/{$c->id}/overview",
                'courseDetailsHref' => "/student/courses/{$c->id}",
                'browseShowHref'    => "/student/browse/{$c->id}",
                'continueHref'      => !empty($nextLessonIdByCourse[$c->id])
                    ? "/student/my-courses/{$c->id}/lessons/{$nextLessonIdByCourse[$c->id]}"
                    : "/student/my-courses/{$c->id}/continue",
                'enrollHref'        => "/student/courses/{$c->id}/enroll",
                'checkoutHref'      => "/student/payments/{$c->id}/upload",
            ];
        });

        return Inertia::render('Student/Browse/Index', [
            'courses'        => $formattedCourses,
            'facets'         => $facets,
            'totalPublished' => $totalPublished,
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
    private function baseCatalogQuery(string $q, array $categories, array $levels, string $price): Builder
    {
        $query = Course::query()->where('courses.status', 'published');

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
