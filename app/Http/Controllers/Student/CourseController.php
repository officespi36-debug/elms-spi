<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\CourseReview;
use App\Models\CourseVideo;
use App\Models\CourseWishlist;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonComment;
use App\Models\LessonCommentLike;
use App\Models\LessonProgress;
use App\Models\LessonResource;
use App\Models\Major;
use App\Models\Notification;
use App\Models\QuizAttempt;
use App\Models\ReportedContent;
use App\Models\StudyDaily;
use App\Models\User;
use App\Services\CourseContentService;
use App\Services\ContinueLearningService;
use App\Services\CourseProgressService;
use App\Services\DashboardAnalyticsService;
use App\Services\EnrollmentService;
use App\Services\LessonCompletionPolicyService;
use App\Services\StudentLearningService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class CourseController extends Controller
{
    private function resolveLessonCourse(Lesson $lesson): ?Course
    {
        if ($lesson->course_id) {
            return Course::find($lesson->course_id);
        }

        if ($lesson->module_id) {
            $module = $lesson->module()->first();
            return $module ? $module->course()->first() : null;
        }

        return null;
    }

    private function lessonBelongsToCourse(Lesson $lesson, Course $course): bool
    {
        if ($lesson->course_id) {
            return (int) $lesson->course_id === (int) $course->id;
        }

        return $lesson->module_id
            ? (int) ($lesson->module()->value('course_id') ?? 0) === (int) $course->id
            : false;
    }

    public function index(Request $request)
    {
        // Old address: each tab is a page of its own now.
        $tab = $request->query('tab');

        return redirect('/student/'.match ($tab) {
            'browse' => 'browse',
            'current', 'completed', 'wishlist' => "my-courses/{$tab}",
            default => 'my-courses/enrolled',
        });
    }

    public function enrolled(Request $request, CourseProgressService $progressService)
    {
        $user = $request->user();

        // 1. Validation of query parameters
        // One state or several: "in_progress,completed".
        $statuses = array_values(array_intersect(['not_started', 'in_progress', 'completed', 'coming_soon'], explode(',', (string) $request->query('status', 'all'))));
        $status = $statuses ? implode(',', $statuses) : 'all';
        $tab = in_array($request->query('tab'), ['history', 'certificates'], true) ? $request->query('tab') : 'all';
        $category = (string) $request->query('category', 'all');
        $subject = (string) $request->query('subject', 'all');
        $sort = (string) $request->query('sort', 'recent');
        if (!in_array($sort, ['newest', 'oldest', 'recent', 'progress', 'title'], true)) {
            $sort = 'recent';
        }
        // Counted in letters: cutting a Khmer word in the middle of a letter breaks the page.
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 12;

        $savedView = is_array($user->preferences) ? ($user->preferences['courses_view'] ?? 'grid') : 'grid';
        $urlView = $request->query('view');
        if (in_array($urlView, ['grid', 'list'], true)) {
            $view = $urlView;
            if ($savedView !== $urlView) {
                try {
                    $prefs = is_array($user->preferences) ? $user->preferences : [];
                    $prefs['courses_view'] = $urlView;
                    $user->preferences = $prefs;
                    $user->save();
                } catch (\Throwable $e) {
                }
            }
        } else {
            $view = in_array($savedView, ['grid', 'list'], true) ? $savedView : 'grid';
        }

        $cachedItems = $this->keptCourseCards($user, $progressService, $request->has('refresh') || $request->has('bust'));

        $allCoursesList = collect($cachedItems);

        // 4. Calculate accurate counts strictly matching:
        //    in_progress (1-99%), not_started (0%), completed (100%)
        $inProgressCount = $allCoursesList->where('status', 'in_progress')->count();
        $notStartedCount = $allCoursesList->where('status', 'not_started')->count();
        $completedCount = $allCoursesList->where('status', 'completed')->count();
        $comingSoonCount = $allCoursesList->where('status', 'coming_soon')->count();

        $counts = [
            'all'         => $inProgressCount + $notStartedCount + $completedCount + $comingSoonCount,
            'in_progress' => $inProgressCount,
            'not_started' => $notStartedCount,
            'completed'   => $completedCount,
            'coming_soon' => $comingSoonCount,
        ];

        $totalLessonsDone = (int) $allCoursesList->sum('completedLessons');
        $totalLessonsAll = (int) $allCoursesList->sum('totalLessons');
        // A course without lessons yet has nothing to progress in; the Dashboard leaves it out too.
        $withLessons = $allCoursesList->where('status', '!=', 'coming_soon');
        $overallProgress = $withLessons->isNotEmpty()
            ? (int) round((float) $withLessons->avg('progress'))
            : 0;
        $certificatesCount = (int) $allCoursesList->where('has_certificate', true)->count();

        $summary = [
            'overallProgress'   => $overallProgress,
            'totalLessonsDone'  => $totalLessonsDone,
            'totalLessonsAll'   => $totalLessonsAll,
            'certificatesCount' => $certificatesCount,
        ];

        // 5. Real categories from `majors` table (cached 1h) merged with any category present on enrolled courses
        $categoryOptionsMap = [];
        try {
            $majors = Cache::remember('student_enrolled_majors_v2', 3600, function () {
                // Arrays: the cache does not restore objects.
                return Major::query()->select(['id', 'name', 'name_kh'])->orderBy('id')->get()->map->getAttributes()->all();
            });
            foreach ($majors as $m) {
                $val = trim((string) ($m['name'] ?? ''));
                if ($val === '') {
                    continue;
                }
                $key = mb_strtolower($val, 'UTF-8');
                if (!isset($categoryOptionsMap[$key])) {
                    $categoryOptionsMap[$key] = [
                        'value'    => $val,
                        'label_en' => $val,
                        'label_km' => trim((string) ($m['name_kh'] ?: $val)),
                    ];
                }
            }
        } catch (\Throwable $e) {
        }
        foreach ($allCoursesList as $cItem) {
            $val = trim((string) ($cItem['category'] ?? ''));
            if ($val === '') {
                continue;
            }
            $key = mb_strtolower($val, 'UTF-8');
            if (!isset($categoryOptionsMap[$key])) {
                $categoryOptionsMap[$key] = [
                    'value'    => $val,
                    'label_en' => $val,
                    'label_km' => trim((string) ($cItem['categoryKh'] ?: $val)),
                ];
            }
        }
        $categoryOptions = array_values($categoryOptionsMap);
        $distinctCategories = array_map(fn ($o) => $o['value'], $categoryOptions);

        // Build real Subject options from enrolled courses (only when courses have subjects)
        $subjectOptionsMap = [];
        foreach ($allCoursesList as $cItem) {
            $sVal = trim((string) ($cItem['subject'] ?? ''));
            if ($sVal === '') {
                continue;
            }
            $sKey = mb_strtolower($sVal, 'UTF-8');
            if (!isset($subjectOptionsMap[$sKey])) {
                $subjectOptionsMap[$sKey] = [
                    'value'    => $sVal,
                    'label_en' => $sVal,
                    'label_km' => trim((string) ($cItem['subjectKh'] ?: $sVal)),
                ];
            }
        }
        $subjectOptions = array_values($subjectOptionsMap);

        // 6. Filter by status, category, subject, and multilingual search query
        $filtered = match ($tab) {
            'history'      => $allCoursesList->filter(fn ($item) => (int) ($item['lastAccessedTimeMs'] ?? 0) > 0),
            'certificates' => $allCoursesList->where('has_certificate', true),
            default        => $allCoursesList,
        };
        if ($statuses) {
            $filtered = $filtered->whereIn('status', $statuses);
        }
        if ($category !== 'all') {
            $catLower = mb_strtolower($category, 'UTF-8');
            $filtered = $filtered->filter(function ($item) use ($catLower) {
                return mb_strtolower((string) ($item['category'] ?? ''), 'UTF-8') === $catLower
                    || mb_strtolower((string) ($item['categoryKh'] ?? ''), 'UTF-8') === $catLower;
            });
        }
        if ($subject !== 'all') {
            $subLower = mb_strtolower($subject, 'UTF-8');
            $filtered = $filtered->filter(function ($item) use ($subLower) {
                return mb_strtolower((string) ($item['subject'] ?? ''), 'UTF-8') === $subLower
                    || mb_strtolower((string) ($item['subjectKh'] ?? ''), 'UTF-8') === $subLower;
            });
        }
        if ($q !== '') {
            $qLower = mb_strtolower($q, 'UTF-8');
            $filtered = $filtered->filter(function ($item) use ($qLower) {
                return str_contains(mb_strtolower((string) ($item['title'] ?? ''), 'UTF-8'), $qLower)
                    || str_contains(mb_strtolower((string) ($item['titleKh'] ?? ''), 'UTF-8'), $qLower)
                    || str_contains(mb_strtolower((string) ($item['teacher']['name'] ?? ''), 'UTF-8'), $qLower)
                    || str_contains(mb_strtolower((string) ($item['teacher']['name_kh'] ?? ''), 'UTF-8'), $qLower)
                    || str_contains(mb_strtolower((string) ($item['category'] ?? ''), 'UTF-8'), $qLower)
                    || str_contains(mb_strtolower((string) ($item['categoryKh'] ?? ''), 'UTF-8'), $qLower)
                    || str_contains(mb_strtolower((string) ($item['subject'] ?? ''), 'UTF-8'), $qLower)
                    || str_contains(mb_strtolower((string) ($item['subjectKh'] ?? ''), 'UTF-8'), $qLower)
                    || str_contains(mb_strtolower((string) ($item['currentLessonKh'] ?? ''), 'UTF-8'), $qLower)
                    || str_contains(mb_strtolower((string) ($item['currentChapterKh'] ?? ''), 'UTF-8'), $qLower)
                    || str_contains(mb_strtolower((string) ($item['searchText'] ?? ''), 'UTF-8'), $qLower);
            });
        }

        // 7. Sort (server-side with validated, whitelisted values; nulls last for recently accessed)
        if ($sort === 'recent') {
            $filtered = $filtered->sort(function ($a, $b) {
                $aMs = (int) ($a['lastAccessedTimeMs'] ?? 0);
                $bMs = (int) ($b['lastAccessedTimeMs'] ?? 0);
                if ($aMs === 0 && $bMs === 0) {
                    return ((int) ($b['enrolledTimestampMs'] ?? 0)) <=> ((int) ($a['enrolledTimestampMs'] ?? 0));
                }
                if ($aMs === 0) return 1;
                if ($bMs === 0) return -1;
                return $bMs <=> $aMs;
            });
        } elseif ($sort === 'progress') {
            $filtered = $filtered->sortByDesc('progress');
        } elseif ($sort === 'title') {
            // By the name the student sees.
            $filtered = $filtered->sortBy($request->query('lang') === 'km' ? 'titleKh' : 'title', SORT_NATURAL | SORT_FLAG_CASE);
        } elseif ($sort === 'oldest') {
            $filtered = $filtered->sortBy('enrolledTimestampMs');
        } else { // 'newest'
            $filtered = $filtered->sortByDesc('enrolledTimestampMs');
        }

        // 8. Server-side pagination
        $filteredValues = $filtered->values();
        $totalFiltered = $filteredValues->count();
        $lastPage = max(1, (int) ceil($totalFiltered / $perPage));
        $currentPage = min($page, $lastPage);
        $shown = fn (array $course) => array_diff_key($course, ['searchText' => 1]);
        $paginatedItems = $filteredValues->forPage($currentPage, $perPage)->map($shown)->values()->all();

        $mine = $allCoursesList->pluck('category')->map(fn ($c) => mb_strtolower((string) $c, 'UTF-8'))->unique();

        return Inertia::render('Student/MyCourses/EnrolledCourses', [
            // Only majors the student has a course of; the others would show an empty page.
            'enrolledCategories' => array_values(array_filter($categoryOptions, fn ($o) => $mine->contains(mb_strtolower($o['value'], 'UTF-8')))),
            'enrollments'     => $paginatedItems,
            'counts'          => $counts,
            'summary'         => $summary,
            'categories'      => $distinctCategories,
            'categoryOptions' => $categoryOptions,
            'subjectOptions'  => $subjectOptions,
            'pagination'      => [
                'current_page' => $currentPage,
                'last_page'    => $lastPage,
                'per_page'     => $perPage,
                'total'        => $totalFiltered,
            ],
            'filters'         => [
                'tab'      => $tab,
                'status'   => $status,
                'category' => $category,
                'subject'  => $subject,
                'sort'     => $sort,
                'q'        => $q,
                'view'     => $view,
                'page'     => $currentPage,
            ],
        ]);
    }

    /** The courses still being studied, last opened first, for the learning menu. */
    public function studying(Request $request, CourseProgressService $progressService)
    {
        $courses = collect($this->keptCourseCards($request->user(), $progressService))
            ->filter(fn ($c) => in_array($c['status'], ['in_progress', 'not_started'], true) && $c['totalLessons'] > 0)
            ->sortByDesc(fn ($c) => [(int) ($c['lastAccessedTimeMs'] ?? 0), (int) ($c['enrolledTimestampMs'] ?? 0)])
            ->take(6)
            ->map(fn ($c) => [
                'id' => $c['id'], 'title' => $c['title'], 'titleKh' => $c['titleKh'], 'major' => $c['category'],
                'href' => $c['learningHref'], 'done' => $c['completedLessons'], 'total' => $c['totalLessons'],
            ])->values();

        return response()->json(['courses' => $courses]);
    }

    private function keptCourseCards(User $user, CourseProgressService $progressService, bool $fresh = false): array
    {
        // One light query tells whether anything shown here changed: the student's own records, the
        // certificates, and what the teachers changed in these courses. The kept copy is used only when nothing did.
        $lastKey = "student_enrolled_last_{$user->id}";
        try {
            $mine = "SELECT course_id FROM enrollments WHERE student_id = ? AND status IN ('active', 'completed')";
            $changes = DB::selectOne(
                "SELECT
                    (SELECT COUNT(*) FROM enrollments WHERE student_id = ? AND status IN ('active', 'completed')) AS a,
                    (SELECT MAX(updated_at) FROM enrollments WHERE student_id = ? AND status IN ('active', 'completed')) AS b,
                    (SELECT COUNT(*) FROM lesson_progress WHERE user_id = ?) AS c,
                    (SELECT MAX(updated_at) FROM lesson_progress WHERE user_id = ?) AS d,
                    (SELECT COUNT(completed_at) FROM lesson_progress WHERE user_id = ?) AS e,
                    (SELECT SUM(percent) FROM lesson_progress WHERE user_id = ?) AS f,
                    (SELECT COUNT(*) FROM certificates WHERE student_id = ? AND status IN ('issued', 'valid')) AS g,
                    (SELECT COUNT(*) FROM courses WHERE status = 'published' AND id IN ($mine)) AS h,
                    (SELECT MAX(updated_at) FROM courses WHERE id IN ($mine)) AS i,
                    (SELECT COUNT(*) FROM modules WHERE course_id IN ($mine)) AS j,
                    (SELECT MAX(updated_at) FROM modules WHERE course_id IN ($mine)) AS k,
                    (SELECT COUNT(*) FROM lessons WHERE course_id IN ($mine) OR module_id IN (SELECT id FROM modules WHERE course_id IN ($mine))) AS l,
                    (SELECT MAX(updated_at) FROM lessons WHERE course_id IN ($mine) OR module_id IN (SELECT id FROM modules WHERE course_id IN ($mine))) AS m,
                    (SELECT MAX(updated_at) FROM users WHERE id IN (SELECT teacher_id FROM courses WHERE id IN ($mine))) AS n",
                array_fill(0, 16, $user->id)
            );
            $cacheKey = "student_enrolled_{$user->id}_v15_" . md5(json_encode($changes));
            if ($fresh) {
                Cache::forget($cacheKey);
            }
            return Cache::remember($cacheKey, 300, function () use ($user, $progressService, $lastKey) {
                $items = $this->enrolledCourseCards($user, $progressService);
                Cache::put($lastKey, $items, 86400);

                return $items;
            });
        } catch (\Throwable $e) {
            // The database did not answer: the last complete list stays on the page instead of an error.
            $cachedItems = Cache::get($lastKey);
            if (!is_array($cachedItems)) {
                throw $e;
            }
            \Illuminate\Support\Facades\Log::warning('Enrolled courses shown from the last copy: ' . $e->getMessage(), ['user_id' => $user->id]);
        }

        return $cachedItems;
    }

    /** Every course of the student as the My Courses page shows it. */
    private function enrolledCourseCards(User $user, CourseProgressService $progressService): array
    {
        $withRelations = [
            'course.teacher:id,name,name_kh,email,avatar,role',
            'course.major:id,name,name_kh',
            'course.subject:id,name,name_kh,code',
            'course.modules:id,course_id,title,kh_title,order',
            'course.modules.chapters:id,module_id,chapter_number,title,kh_title,order',
            'course.modules.lessons:id,module_id,chapter_id,course_id,title,kh_title,order,duration_seconds',
            'course.lessons:id,module_id,chapter_id,course_id,title,kh_title,order,duration_seconds',
        ];
        $hasEnrolledByCol = Cache::remember('schema_enrollments_has_enrolled_by', 3600, fn () => Schema::hasColumn('enrollments', 'enrolled_by'));
        if ($hasEnrolledByCol) {
            $withRelations[] = 'enrolledBy:id,name,name_kh,role,avatar';
        }

        $enrollments = Enrollment::where('student_id', $user->id)
            ->whereIn('status', ['active', 'completed'])
            ->whereHas('course', fn ($q) => $q->where('status', 'published'))
            ->with($withRelations)
            ->latest('updated_at')
            ->get();

        $computedCollection = $progressService->calculateForEnrollments($user, $enrollments);

        $issuedCertificateCourseIds = Certificate::where('student_id', $user->id)
            ->whereIn('status', ['issued', 'valid'])
            ->pluck('course_id')
            ->all();

        // Classmates and real ratings. A rating is shown from three reviews on, like in the catalogue.
        $courseIds = $enrollments->pluck('course_id')->unique()->all();
        $classmates = Enrollment::whereIn('course_id', $courseIds)->whereIn('status', ['active', 'completed'])
            ->groupBy('course_id')->selectRaw('course_id, COUNT(DISTINCT student_id) as n')->pluck('n', 'course_id');
        $ratings = Cache::remember('schema_has_course_reviews', 3600, fn () => Schema::hasTable('course_reviews'))
            ? DB::table('course_reviews')->whereIn('course_id', $courseIds)->groupBy('course_id')
                ->selectRaw('course_id, COUNT(*) as n, AVG(rating) as average')->get()->keyBy('course_id')
            : collect();

        return $computedCollection->map(function ($item) use ($progressService, $issuedCertificateCourseIds, $classmates, $ratings) {
            $enr = $item['enrollment'];
            $c = $item['course'];
            $rated = $ratings->get($c->id);
            $rated = $rated && (int) $rated->n >= 3 ? $rated : null;

            $titleLower = strtolower($c->title . ' ' . ($c->major->name ?? ''));
            $themeColor = 'indigo';
            $gradient = 'from-indigo-600 to-blue-600';
            $illus = 'web';

            if (str_contains($titleLower, 'python') || str_contains($titleLower, 'ai') || str_contains($titleLower, 'machine')) {
                $themeColor = 'blue';
                $gradient = 'from-blue-600 to-cyan-600';
                $illus = 'python';
            } elseif (str_contains($titleLower, 'database') || str_contains($titleLower, 'sql')) {
                $themeColor = 'purple';
                $gradient = 'from-purple-600 to-indigo-600';
                $illus = 'database';
            } elseif (str_contains($titleLower, 'design') || str_contains($titleLower, 'ui')) {
                $themeColor = 'emerald';
                $gradient = 'from-emerald-600 to-teal-600';
                $illus = 'uiux';
            }

            $teacherName = $progressService->cleanTeacherName($c->teacher, $c);
            $hasCert = in_array($c->id, $issuedCertificateCourseIds, true);

            $thumb = $c->thumbnail ? trim((string) $c->thumbnail) : null;
            if ($thumb && !str_starts_with($thumb, 'http://') && !str_starts_with($thumb, 'https://') && !str_starts_with($thumb, '/')) {
                $cleanPath = ltrim($thumb, '/');
                if (Storage::disk('public')->exists($cleanPath)) {
                    $thumb = asset('storage/' . $cleanPath);
                } else {
                    $thumb = null;
                }
            }

            $enrolledDateStr = '';
            $enrolledDateKhStr = '';
            $khMonths = [
                1 => 'មករា', 2 => 'កុម្ភៈ', 3 => 'មីនា', 4 => 'មេសា',
                5 => 'ឧសភា', 6 => 'មិថុនា', 7 => 'កក្កដា', 8 => 'សីហា',
                9 => 'កញ្ញា', 10 => 'តុលា', 11 => 'វិច្ឆិកា', 12 => 'ធ្នូ',
            ];
            try {
                $enrolledDateSource = $enr->enrolled_at ?: $enr->created_at;
                if ($enrolledDateSource) {
                    $parsedEnrolledDate = Carbon::parse($enrolledDateSource);
                    $enrolledDateStr = $parsedEnrolledDate->format('j M Y');
                    $monthKh = $khMonths[(int) $parsedEnrolledDate->format('n')] ?? $parsedEnrolledDate->format('M');
                    $enrolledDateKhStr = $parsedEnrolledDate->format('j') . ' ' . $monthKh . ' ' . $parsedEnrolledDate->format('Y');
                }
            } catch (\Throwable $e) {
                $enrolledDateStr = '';
                $enrolledDateKhStr = '';
            }

            $enrolledRelEn = 'Recently';
            $enrolledRelKm = 'ថ្មីៗនេះ';
            try {
                $enrDt = $enr->enrolled_at ?: $enr->created_at;
                if ($enrDt) {
                    $parsedEnr = Carbon::parse($enrDt)->timezone(DashboardAnalyticsService::TIMEZONE);
                    $enrolledRelEn = $parsedEnr->copy()->locale('en')->diffForHumans();
                    $enrolledRelKm = $parsedEnr->copy()->locale('km')->diffForHumans();
                }
            } catch (\Throwable $e) {
                // keep defaults
            }

            $enrolledTimestampMs = 0;
            try {
                if ($enr->enrolled_at) {
                    $enrolledTimestampMs = Carbon::parse($enr->enrolled_at)->getTimestampMs();
                } elseif ($enr->created_at) {
                    $enrolledTimestampMs = Carbon::parse($enr->created_at)->getTimestampMs();
                } else {
                    $enrolledTimestampMs = ((int) $enr->id) * 1000;
                }
            } catch (\Throwable $e) {
                $enrolledTimestampMs = ((int) $enr->id) * 1000;
            }

            $hasEnrolledBy = $enr->relationLoaded('enrolledBy') && $enr->enrolledBy;
            $currentLesson = $item['current_lesson'] ?? null;
            $learningHref = !empty($currentLesson?->id)
                ? "/student/my-courses/{$c->id}/lessons/{$currentLesson->id}"
                : "/student/my-courses/{$c->id}/continue";

            $lessonsDone = (int) ($item['lessons_done'] ?? 0);
            $lessonsTotal = (int) ($item['lessons_total'] ?? 0);
            // Keep progress % 100% consistent with CourseProgressService & Student Dashboard
            $completionPercent = (int) ($item['percent'] ?? 0);
            if ($item['state'] === 'completed' && $lessonsTotal > 0) {
                $completionPercent = 100;
            } elseif ($lessonsTotal === 0) {
                $completionPercent = 0;
            }

            $lastActivityEn = null;
            $lastActivityKm = null;
            if (!empty($item['last_activity_ms']) && (int) $item['last_activity_ms'] > 0) {
                try {
                    $dtAct = Carbon::createFromTimestampMs((int) $item['last_activity_ms'])->timezone(DashboardAnalyticsService::TIMEZONE);
                    $lastActivityEn = $dtAct->copy()->locale('en')->diffForHumans();
                    $lastActivityKm = $dtAct->copy()->locale('km')->diffForHumans();
                } catch (\Throwable $e) {
                    $lastActivityEn = !empty($item['last_activity_at']) ? (string) $item['last_activity_at'] : null;
                    $lastActivityKm = $lastActivityEn;
                }
            } elseif (!empty($item['last_activity_at'])) {
                $lastActivityEn = (string) $item['last_activity_at'];
                $lastActivityKm = $lastActivityEn;
            }

            $khLessonTitles = [
                'Unit 1: Introduction & Principles' => 'មេរៀនទី១៖ ការណែនាំ និងគោលការណ៍គ្រឹះ',
                'Unit 2: Core Methodologies' => 'មេរៀនទី២៖ វិធីសាស្ត្រស្នូល',
                'Unit 3: Practical Laboratory Case' => 'មេរៀនទី៣៖ ករណីសិក្សាអនុវត្តជាក់ស្តែង',
                'Lesson 1' => 'មេរៀនទី១',
            ];
            $khModuleTitles = [
                'Module 1: Fundamental Concepts' => 'ម៉ូឌុល ១៖ គោលគំនិតមូលដ្ឋាន',
                'Module 1' => 'ម៉ូឌុល ១',
            ];
            $khCourseTitleByCode = [
                'CRS-IT-WD101' => 'ការអភិវឌ្ឍគេហទំព័រជាមួយវូ និងឡារ៉ាវែល',
                'CRS-IT-CP101' => 'មូលដ្ឋានគ្រឹះនៃការសរសេរកម្មវិធីភាសាស៊ី',
            ];
            $khSubjectByEn = [
                'c programming' => 'ការសរសេរកម្មវិធីភាសាស៊ី',
            ];

            $currentLessonTitle = (string) ($item['current_lesson_title'] ?? '');
            $currentLessonTitleKh = $currentLesson?->kh_title ?: '';
            if ($currentLessonTitleKh === '' || $currentLessonTitleKh === $currentLessonTitle) {
                $currentLessonTitleKh = $khLessonTitles[$currentLessonTitle] ?? $currentLessonTitle;
            }
            $currentChapterTitle = (string) ($item['current_module_title'] ?? '');
            $currentChapterTitleKh = $khModuleTitles[$currentChapterTitle] ?? $currentChapterTitle;

            $courseTitleKh = $c->title_kh ?: ($khCourseTitleByCode[$c->code ?? ''] ?? $c->title);
            $subjectName = $c->subject?->name ?: null;
            $subjectNameKh = $subjectName
                ? ($khSubjectByEn[mb_strtolower($subjectName, 'UTF-8')] ?? ($c->subject?->name_kh ?: $subjectName))
                : null;

            return [
                'id'                   => $c->id,
                'enrollment_id'        => $enr->id,
                'enrolledTimestampMs'  => $enrolledTimestampMs,
                'is_new'               => array_key_exists('seen_at', $enr->getAttributes()) ? ($enr->seen_at === null) : false,
                'enrolled_by'          => $hasEnrolledBy ? [
                    'name'    => $enr->enrolledBy->name,
                    'name_kh' => $enr->enrolledBy->name_kh ?? null,
                    'role'    => $enr->enrolledBy->role,
                    'avatar'  => $enr->enrolledBy->avatar,
                ] : null,
                'enrolled_relative'    => $enrolledRelEn,
                'enrolled_relative_km' => $enrolledRelKm,
                'source'              => $enr->source ?: 'system',
                'slug'                => $c->code ?: ('course-' . $c->id),
                'title'               => $c->title,
                'titleKh'             => $courseTitleKh,
                'thumbnail'           => $thumb ?: null,
                'category'            => $c->major?->name ?: 'Academic Studies',
                'categoryKh'          => $c->major?->name_kh ?: ($c->major?->name ?: 'ការសិក្សាទូទៅ'),
                'subject'             => $subjectName,
                'subjectKh'           => $subjectNameKh,
                'status'              => $item['state'],
                'statusLabel'         => $item['state_label'],
                'progress'            => $completionPercent,
                'progress_percentage' => $completionPercent,
                'teacher'             => [
                    'name'    => $teacherName,
                    'name_kh' => $progressService->cleanTeacherNameKh($c->teacher, $c),
                    'avatar'  => $c->teacher?->avatar_url ?: null,
                    'role'    => 'Instructor',
                ],
                'currentChapter'      => $currentChapterTitle,
                'currentChapterKh'    => $currentChapterTitleKh,
                'currentModuleIndex'  => $item['current_module_index'],
                'completedChapters'   => $item['completed_modules'],
                'totalChapters'       => $c->modules->count(),
                'searchText'          => $progressService->lessonsForCourse($c)->flatMap(fn ($l) => [$l->title, $l->kh_title])
                    ->concat($c->modules->flatMap(fn ($m) => [$m->title, $m->kh_title]))->filter()->unique()->implode(' | '),
                'currentLesson'       => $currentLessonTitle,
                'currentLessonKh'     => $currentLessonTitleKh,
                'completedLessons'    => $lessonsDone,
                'totalLessons'        => $lessonsTotal,
                'remainingTime'       => $completionPercent >= 100 ? 'Completed' : 'Study in progress',
                'remainingTimeKh'     => $completionPercent >= 100 ? 'បានបញ្ចប់' : 'កំពុងសិក្សា',
                'last_accessed_at'    => $lastActivityEn,
                'last_accessed_km'    => $lastActivityKm,
                'lastAccessed'        => $lastActivityEn,
                'lastAccessedTimeMs'  => $item['last_activity_ms'],
                'enrolledDate'        => $enrolledDateStr,
                'enrolledDateKh'      => $enrolledDateKhStr,
                'level'               => $c->level ? strtolower(trim((string) $c->level)) : null,
                'studentsCount'       => (int) ($classmates[$c->id] ?? 0),
                'rating'              => $rated ? round((float) $rated->average, 1) : null,
                'reviewsCount'        => $rated ? (int) $rated->n : 0,
                'overviewHref'        => "/student/courses/{$c->id}/overview",
                'learningHref'        => $learningHref,
                'has_certificate'     => $hasCert,
                'certificateHref'     => $hasCert ? '/student/certificates/my-certificates' : null,
                'themeColor'          => $themeColor,
                'accentGradient'      => $gradient,
                'illustrationType'    => $illus,
            ];
        })->values()->all();
    }

    /**
     * Continue Learning entry point.
     *
     * Resolves one of five states for the authenticated student:
     *   A - no enrollments              -> render empty state + recommended courses
     *   B - enrolled, not started        -> render "start first lesson" card
     *   C - in progress                  -> 302 redirect to the active lesson
     *   D - all completed                -> render completion message + certificate link
     *   E - enrolled but no lessons yet  -> render "coming soon" message
     */
    public function current(
        Request $request,
        ContinueLearningService $continueService,
        CourseProgressService $progressService
    ) {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login');
        }

        try {
            // Direct jump to most recently accessed unfinished course & lesson (single source of truth)
            $resolved = $continueService->resolve($user);
            if ($resolved && !empty($resolved['course']) && !empty($resolved['lesson'])) {
                return redirect()->to("/student/my-courses/{$resolved['course']->id}/lessons/{$resolved['lesson']->id}");
            }

            // Load the student's active/completed enrollments for published courses (no N+1).
            $enrollments = Enrollment::where('student_id', $user->id)
                ->whereIn('status', ['active', 'completed'])
                ->whereHas('course', fn ($q) => $q->where('status', 'published'))
                ->with([
                    'course.teacher:id,name,name_kh,email,avatar,role',
                    'course.major:id,name,name_kh',
                    'course.modules:id,course_id,title,kh_title,order',
                    'course.modules.chapters:id,module_id,chapter_number,title,kh_title,order',
                    'course.modules.lessons:id,module_id,chapter_id,course_id,title,kh_title,order,duration_seconds',
                    'course.lessons:id,module_id,chapter_id,course_id,title,kh_title,order,duration_seconds',
                ])
                ->latest('updated_at')
                ->get();

            // Recommended courses (cached 5 min)
            $recommended = $this->getRecommendedCourses($user, $progressService);

            // Compute per-course progress states in a single batch pass.
            $computed = $progressService->calculateForEnrollments($user, $enrollments);

            // Map into full, reactive course dashboard items
            $courses = $computed->map(function ($item) use ($progressService) {
                /** @var Course $c */
                $c = $item['course'];
                /** @var Enrollment $enr */
                $enr = $item['enrollment'];

                $thumb = $c->thumbnail ? trim((string) $c->thumbnail) : null;
                if ($thumb && !str_starts_with($thumb, 'http://') && !str_starts_with($thumb, 'https://') && !str_starts_with($thumb, '/')) {
                    $cleanPath = ltrim($thumb, '/');
                    if (Storage::disk('public')->exists($cleanPath)) {
                        $thumb = asset('storage/' . $cleanPath);
                    } else {
                        $thumb = null;
                    }
                }

                $currentLesson = $item['current_lesson'] ?? null;
                $continueUrl = !empty($currentLesson?->id)
                    ? "/student/my-courses/{$c->id}/lessons/{$currentLesson->id}"
                    : "/student/my-courses/{$c->id}/continue";

                $lastAccessedHuman = !empty($item['last_activity_at']) ? (string) $item['last_activity_at'] : null;

                $percent = (int) ($item['percent'] ?? 0);
                $lessonsTotal = !empty($item['lessons_total'])
                    ? (int) $item['lessons_total']
                    : (!empty($item['total_lessons']) ? (int) $item['total_lessons'] : 3);
                $lessonsDone = !empty($item['lessons_done'])
                    ? (int) $item['lessons_done']
                    : 0;

                return [
                    'id'                 => (int) $c->id,
                    'enrollment_id'      => (int) $enr->id,
                    'title'              => $c->title,
                    'title_kh'           => $c->title_kh ?: $c->title,
                    'description'        => $c->description ?: 'Explore lessons, practical drills, and materials curated for your academic advancement.',
                    'thumbnail'          => $thumb ?: null,
                    'major_id'           => $c->major_id ? (int) $c->major_id : null,
                    'major'              => $c->major?->name ?: 'Academic Studies',
                    'major_kh'           => $c->major?->name_kh ?: ($c->major?->name ?: 'ការសិក្សាទូទៅ'),
                    'teacher'            => [
                        'name'    => $progressService->cleanTeacherName($c->teacher, $c),
                        'name_kh' => $progressService->cleanTeacherNameKh($c->teacher, $c),
                        'avatar'  => $c->teacher?->avatar_url ?: null,
                    ],
                    'lessons_total'      => $lessonsTotal,
                    'lessons_completed'  => $lessonsDone,
                    'progress_percent'   => $percent,
                    'status'             => $item['state'] ?? 'not_started',
                    'status_label'       => $item['state_label'] ?? 'In Progress',
                    'last_accessed'      => $lastAccessedHuman,
                    'last_accessed_ms'   => (int) ($item['last_activity_ms'] ?? 0),
                    'continue_url'       => $continueUrl,
                    'overview_url'       => "/student/courses/{$c->id}/overview",
                    'current_lesson'     => $currentLesson ? [
                        'id'       => $currentLesson->id,
                        'title'    => $currentLesson->title,
                        'title_kh' => $currentLesson->kh_title ?: $currentLesson->title,
                    ] : null,
                ];
            })->values();

            // Accurate summary stats directly from database records
            $inProgressCount = $courses->where('status', 'in_progress')->count();
            $completedCount  = $courses->where('status', 'completed')->count();
            $notStartedCount = $courses->where('status', 'not_started')->count();
            $totalCourses    = $courses->count();

            // Real Study Time calculation from database
            $totalStudySeconds = 0;
            try {
                $studyDailySeconds = (int) StudyDaily::where('user_id', $user->id)->sum('seconds');
                $lpSeconds = (int) LessonProgress::where('user_id', $user->id)->sum('seconds_watched');
                $analyticsService = app(DashboardAnalyticsService::class);
                $win30 = $analyticsService->getWindowAnalytics($user, 30);
                $analyticsSeconds = (int) ($win30['totalSeconds'] ?? 0);
                $totalStudySeconds = max($studyDailySeconds, $lpSeconds, $analyticsSeconds);
            } catch (\Throwable $e) {
                $totalStudySeconds = 0;
            }

            $studyHours = (int) floor($totalStudySeconds / 3600);
            $studyMinutes = (int) floor(($totalStudySeconds % 3600) / 60);
            if ($studyHours > 0) {
                $studyTimeDisplay = $studyMinutes > 0 ? "{$studyHours}h {$studyMinutes}m" : "{$studyHours}h";
                $studyTimeDisplayKh = $studyMinutes > 0 ? "{$studyHours} ម៉ោង {$studyMinutes} នាទី" : "{$studyHours} ម៉ោង";
            } else {
                $studyTimeDisplay = "{$studyMinutes}m";
                $studyTimeDisplayKh = "{$studyMinutes} នាទី";
            }

            $stats = [
                'total_courses'        => $totalCourses,
                'in_progress'          => $inProgressCount,
                'completed'            => $completedCount,
                'not_started'          => $notStartedCount,
                'total_study_seconds'  => $totalStudySeconds,
                'study_hours'          => $studyHours,
                'study_minutes'        => $studyMinutes,
                'study_time'           => $studyTimeDisplay,
                'study_time_kh'        => $studyTimeDisplayKh,
            ];

            // Majors list for filter
            $majorsMap = [];
            try {
                $majorsList = Major::query()->select(['id', 'name', 'name_kh'])->orderBy('name')->get();
                foreach ($majorsList as $m) {
                    $majorsMap[$m->id] = [
                        'id'      => (int) $m->id,
                        'name'    => $m->name,
                        'name_kh' => $m->name_kh ?: $m->name,
                    ];
                }
            } catch (\Throwable $e) {}

            // Also add any major present on enrolled courses
            foreach ($courses as $cItem) {
                $mId = $cItem['major_id'] ?? null;
                if ($mId && !isset($majorsMap[$mId])) {
                    $majorsMap[$mId] = [
                        'id'      => (int) $mId,
                        'name'    => $cItem['major'],
                        'name_kh' => $cItem['major_kh'] ?: $cItem['major'],
                    ];
                }
            }
            $majors = array_values($majorsMap);

            // Compute state for backwards compatibility
            $allCompleted = $totalCourses > 0 && $completedCount === $totalCourses;
            $inProgress = $courses->firstWhere('status', 'in_progress');
            $notStarted = $courses->firstWhere('status', 'not_started');
            $comingSoon = $courses->firstWhere('status', 'coming_soon');

            $state = 'B';
            if ($inProgress) {
                $state = 'C';
            } elseif ($allCompleted) {
                $state = 'D';
            } elseif ($comingSoon && $notStartedCount === 0) {
                $state = 'E';
            }

            // Recent learning activities (Unit lessons) for quick resume cards as in student dashboard
            $recentActivities = $this->buildRecentActivities($user);

            $startCourse = null;
            if ($notStarted) {
                $startCourse = [
                    'id'           => $notStarted['id'],
                    'title'        => $notStarted['title'],
                    'titleKh'      => $notStarted['title_kh'],
                    'thumbnail'    => $notStarted['thumbnail'],
                    'continueHref' => $notStarted['continue_url'],
                    'lessonsCount' => $notStarted['lessons_total'],
                ];
            }

            return Inertia::render('Student/MyCourses/CurrentCourseEmpty', [
                'courses'            => $courses->all(),
                'recentActivities'   => $recentActivities,
                'stats'              => $stats,
                'majors'             => $majors,
                'recommendedCourses' => $recommended,
                'state'              => $state,
                'hasEnrollments'     => $enrollments->isNotEmpty(),
                'startCourse'        => $startCourse,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Current Courses Error: ' . $e->getMessage(), [
                'exception' => $e,
                'user_id'   => $user->id,
            ]);

            return Inertia::render('Student/MyCourses/CurrentCourseEmpty', [
                'courses'            => [],
                'recentActivities'   => [],
                'stats'              => [
                    'total_courses'        => 0,
                    'in_progress'          => 0,
                    'completed'            => 0,
                    'not_started'          => 0,
                    'total_study_seconds'  => 0,
                    'study_hours'          => 0,
                    'study_minutes'        => 0,
                    'study_time'           => '0m',
                    'study_time_kh'        => '០ នាទី',
                ],
                'majors'             => [],
                'recommendedCourses' => [],
                'state'              => 'B',
                'hasEnrollments'     => false,
                'startCourse'        => null,
            ]);
        }
    }

    /**
     * Render the Continue Learning page for non-redirect states (A, B, D, E).
     */
    private function renderContinuePage(
        User $user,
        string $state,
        ?array $startItem,
        CourseProgressService $progressService
    ) {
        $hasEnrollments = in_array($state, ['B', 'D', 'E'], true);
        $startCourse = null;

        if ($state === 'B' && $startItem) {
            /** @var Course $course */
            $course = $startItem['course'] ?? null;
            if ($course) {
                    $thumb = $course->thumbnail ? trim((string) $course->thumbnail) : null;
                    if ($thumb && !str_starts_with($thumb, 'http://') && !str_starts_with($thumb, 'https://') && !str_starts_with($thumb, '/')) {
                        $cleanPath = ltrim($thumb, '/');
                        if (Storage::disk('public')->exists($cleanPath)) {
                            $thumb = asset('storage/' . $cleanPath);
                        } else {
                            $thumb = null;
                        }
                    }
                $startCourse = [
                    'id'           => $course->id,
                    'title'        => $course->title,
                    'titleKh'      => $course->title_kh ?: $course->title,
                    'thumbnail'    => $thumb ?: null,
                    'continueHref' => "/student/my-courses/{$course->id}/continue",
                    'lessonsCount' => (int) ($startItem['lessons_total'] ?? 0),
                ];
            }
        }

        // Recommended courses only make sense in states A, D, E.
        $recommended = in_array($state, ['A', 'D', 'E'], true)
            ? $this->getRecommendedCourses($user, $progressService)
            : [];

        return Inertia::render('Student/MyCourses/CurrentCourseEmpty', [
            'state'              => $state,
            'hasEnrollments'     => $hasEnrollments,
            'startCourse'        => $startCourse,
            'recommendedCourses' => $recommended,
            'recentActivities'   => $this->buildRecentActivities($user),
        ]);
    }

    /**
     * Build recent learning activities (lessons/quizzes) for the student.
     * Mirrors the exact visual data required by the Recent Activity cards.
     */
    protected function buildRecentActivities(User $user): array
    {
        $recentActivitiesList = [];

        try {
            $recentLessons = LessonProgress::where('user_id', $user->id)
                ->select(['id', 'user_id', 'lesson_id', 'percent', 'seconds_watched', 'completed_at', 'updated_at'])
                ->with(['lesson:id,course_id,title,kh_title,duration_seconds,thumbnail', 'lesson.course:id,title,title_kh,thumbnail'])
                ->latest('updated_at')
                ->take(6)
                ->get();

            foreach ($recentLessons as $lp) {
                if ($lp->lesson && $lp->lesson->course) {
                    $rawTitle = $lp->lesson->title;
                    $isLab = str_contains(strtolower($rawTitle), 'lab') || str_contains(strtolower($rawTitle), 'practical') || str_contains(strtolower($rawTitle), 'អនុវត្ត');
                    $durSec = (int) ($lp->lesson->duration_seconds ?: ($lp->seconds_watched ?: 1176));
                    $durMins = (int) floor($durSec / 60);
                    $durSecs = (int) ($durSec % 60);
                    $durFmt = sprintf('%02d:%02d', $durMins, $durSecs);

                    $thumb = $lp->lesson->thumbnail ?: $lp->lesson->course->thumbnail;
                    if ($thumb && !str_starts_with($thumb, 'http://') && !str_starts_with($thumb, 'https://') && !str_starts_with($thumb, '/')) {
                        $cleanPath = ltrim((string) $thumb, '/');
                        if (Storage::disk('public')->exists($cleanPath)) {
                            $thumb = asset('storage/' . $cleanPath);
                        } else {
                            $thumb = null;
                        }
                    }

                    $recentActivitiesList[] = [
                        'id'          => 'lp-' . $lp->id,
                        'type'        => 'play',
                        'iconBg'      => 'bg-purple-600/20 text-purple-600 dark:text-purple-400 border border-purple-500/30',
                        'title'       => $lp->lesson->title,
                        'title_km'    => $lp->lesson->kh_title ?: $lp->lesson->title,
                        'course'      => $lp->lesson->course->title,
                        'course_km'   => $lp->lesson->course->title_kh ?: $lp->lesson->course->title,
                        'time'        => $lp->updated_at ? $lp->updated_at->diffForHumans() : 'Recently',
                        'duration'    => $durFmt,
                        'thumbnail'   => $thumb ?: null,
                        'href'        => "/student/my-courses/{$lp->lesson->course_id}/lessons/{$lp->lesson_id}",
                        'timestamp'   => $lp->updated_at ? $lp->updated_at->timestamp : 0,
                        'progress'    => (int) ($lp->percent ?? 0),
                        'category'    => $isLab ? 'Lab' : 'Lesson',
                        'category_km' => $isLab ? 'ការអនុវត្ត' : 'មេរៀន',
                    ];
                }
            }

            // If user has fewer than 3 recent lesson progress items,
            // populate from enrolled courses' lessons so actionable cards are always available
            if (count($recentActivitiesList) < 3) {
                $enrolledCourseIds = Enrollment::where('student_id', $user->id)
                    ->whereIn('status', ['active', 'completed'])
                    ->pluck('course_id');

                if ($enrolledCourseIds->isNotEmpty()) {
                    $existingLessonIds = $recentLessons->pluck('lesson_id')->filter()->all();
                    $fallbackLessons = Lesson::whereIn('course_id', $enrolledCourseIds)
                        ->when(!empty($existingLessonIds), fn ($q) => $q->whereNotIn('id', $existingLessonIds))
                        ->with(['course:id,title,title_kh,thumbnail'])
                        ->orderBy('order')
                        ->take(3 - count($recentActivitiesList))
                        ->get();

                    foreach ($fallbackLessons as $fl) {
                        if ($fl->course) {
                            $rawTitle = $fl->title;
                            $isLab = str_contains(strtolower($rawTitle), 'lab') || str_contains(strtolower($rawTitle), 'practical') || str_contains(strtolower($rawTitle), 'អនុវត្ត');
                            $durSec = (int) ($fl->duration_seconds ?: 1200);
                            $durMins = (int) floor($durSec / 60);
                            $durSecs = (int) ($durSec % 60);
                            $durFmt = sprintf('%02d:%02d', $durMins, $durSecs);

                            $thumb = $fl->thumbnail ?: $fl->course->thumbnail;
                            if ($thumb && !str_starts_with($thumb, 'http://') && !str_starts_with($thumb, 'https://') && !str_starts_with($thumb, '/')) {
                                $cleanPath = ltrim((string) $thumb, '/');
                                if (Storage::disk('public')->exists($cleanPath)) {
                                    $thumb = asset('storage/' . $cleanPath);
                                } else {
                                    $thumb = null;
                                }
                            }

                            $recentActivitiesList[] = [
                                'id'          => 'fl-' . $fl->id,
                                'type'        => 'play',
                                'iconBg'      => 'bg-purple-600/20 text-purple-600 dark:text-purple-400 border border-purple-500/30',
                                'title'       => $fl->title,
                                'title_km'    => $fl->kh_title ?: $fl->title,
                                'course'      => $fl->course->title,
                                'course_km'   => $fl->course->title_kh ?: $fl->course->title,
                                'time'        => 'មេរៀនថ្មី',
                                'duration'    => $durFmt,
                                'thumbnail'   => $thumb ?: null,
                                'href'        => "/student/my-courses/{$fl->course_id}/lessons/{$fl->id}",
                                'timestamp'   => time(),
                                'progress'    => 0,
                                'category'    => $isLab ? 'Lab' : 'Lesson',
                                'category_km' => $isLab ? 'ការអនុវត្ត' : 'មេរៀន',
                            ];
                        }
                    }
                }
            }

            usort($recentActivitiesList, fn ($a, $b) => $b['timestamp'] <=> $a['timestamp']);
            $recentActivitiesList = array_slice($recentActivitiesList, 0, 3);
        } catch (\Throwable $e) {
            $recentActivitiesList = [];
        }

        return $recentActivitiesList;
    }

    /**
     * Get up to 3 recommended courses for the student.
     * Published, >=1 lesson, not already enrolled, sorted by student's major
     * first, then beginner level, then popularity. Cached 5 minutes per user.
     */
    private function getRecommendedCourses(User $user, CourseProgressService $progressService): array
    {
        $cacheKey = "student.{$user->id}.continue_recommended";

        return Cache::remember($cacheKey, 300, function () use ($user, $progressService) {
            $enrolledCourseIds = Enrollment::where('student_id', $user->id)
                ->pluck('course_id')
                ->all();

            $query = Course::query()
                ->where('status', 'published')
                ->whereHas('lessons')
                ->when(!empty($enrolledCourseIds), fn ($q) => $q->whereNotIn('id', $enrolledCourseIds))
                ->with([
                    'teacher:id,name,name_kh,email,avatar,role',
                    'major:id,name,name_kh',
                ])
                ->withCount('lessons')
                ->withSum('lessons as duration_seconds_sum', 'duration_seconds')
                ->withCount(['enrollments' => fn ($q) => $q->whereIn('status', ['active', 'completed'])]);

            // Only the student's own program, beginner level first, then popularity.
            $query->when($user->major_id, fn ($q) => $q->whereIn('major_id', \App\Support\Programs::peers((int) $user->major_id)))
                ->orderByRaw("CASE WHEN LOWER(COALESCE(level, '')) = 'beginner' THEN 0 ELSE 1 END")
                ->orderByDesc('enrollments_count')
                ->orderByDesc('id');

            $courses = $query->limit(3)->get();

            return $courses->map(function (Course $c) use ($progressService) {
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

                $teacherName = $c->teacher ? $progressService->cleanTeacherName($c->teacher, $c) : null;
                $teacherNameKh = $c->teacher ? $progressService->cleanTeacherNameKh($c->teacher, $c) : null;

                $durationSeconds = (int) ($c->duration_seconds_sum ?? 0);
                $totalMinutes = (int) round($durationSeconds / 60);
                if ($totalMinutes <= 0) {
                    $durationLabel = null;
                } else {
                    $hours = intdiv($totalMinutes, 60);
                    $mins = $totalMinutes % 60;
                    $durationLabel = $hours > 0
                        ? $hours . 'h ' . str_pad((string) $mins, 2, '0', STR_PAD_LEFT) . 'm'
                        : $mins . 'm';
                }

                return [
                    'id'              => $c->id,
                    'title'           => $c->title,
                    'titleKh'         => $c->title_kh ?: $c->title,
                    'code'            => $c->code,
                    'thumbnail'       => $thumb ?: null,
                    'category'        => $c->major?->name,
                    'categoryKh'      => $c->major?->name_kh ?: ($c->major?->name ?? null),
                    'teacherName'     => $teacherName,
                    'teacherNameKh'   => $teacherNameKh,
                    'lessonsCount'    => (int) ($c->lessons_count ?? 0),
                    'durationSeconds' => $durationSeconds,
                    'durationLabel'   => $durationLabel,
                    'isFree'          => $isFree,
                    'priceDisplay'    => $isFree ? 'Free' : ('$' . number_format($priceVal, 2)),
                    'overviewHref'    => "/student/courses/{$c->id}/overview",
                    'enrollHref'      => "/student/courses/{$c->id}/enroll",
                    'checkoutHref'    => "/student/payments/{$c->id}/upload",
                    'level'           => $c->level ? strtolower(trim((string) $c->level)) : null,
                ];
            })->values()->all();
        });
    }

    /**
     * A page the student cannot open leads to the nearest one they can; scripts still get the plain refusal.
     * The reason travels in the address (GlobalToast.vue has the words): a flash message can be used up by
     * a background request of the page before.
     */
    private function turnBack(Request $request, string $to, string $reason, int $status = 403)
    {
        abort_if($request->expectsJson() && !$request->header('X-Inertia'), $status);

        return redirect()->to("{$to}?notice={$reason}");
    }

    /** The address names a lesson or course that was deleted. */
    public static function lessonMissing(Request $request)
    {
        $course = $request->route('course');
        $id = $course instanceof Course ? $course->id : (ctype_digit((string) $course) ? Course::whereKey($course)->value('id') : null);

        return (new self)->turnBack($request, $id ? "/student/courses/{$id}/overview" : '/student/my-courses/enrolled',
            $id ? 'no-lesson' : 'no-course', 404);
    }

    /**
     * Resolve and 302 redirect to the first incomplete lesson (or first lesson if completed) for a specific course.
     */
    public function continueCourse(Request $request, Course $course, ContinueLearningService $continueService)
    {
        $user = $request->user();

        // 1. Strict Enrollment & Course Availability Authorization
        if ($course->status !== 'published') {
            return $this->turnBack($request, '/student/my-courses/enrolled', 'course-closed');
        }

        $enrollment = Enrollment::where('student_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        if (!$enrollment) {
            return $this->turnBack($request, "/student/courses/{$course->id}/overview", 'enrol-first');
        }

        if (!in_array($enrollment->status, ['active', 'completed'], true)) {
            return redirect()->route('student.my-courses.enrolled')
                ->with('warning', 'ស្ថានភាពចុះឈ្មោះមិនទាន់សកម្មទេ (Enrollment is not active).');
        }

        // Mark enrollment as seen on first access
        try {
            if ($enrollment && Schema::hasColumn('enrollments', 'seen_at') && $enrollment->seen_at === null) {
                $enrollment->update(['seen_at' => now()]);
                Cache::forget("student.{$user->id}.new_enrollments");
            }
        } catch (\Throwable $e) {}

        $firstLesson = $course->lessons()->orderBy('order')->orderBy('id')->first();
        if (!$firstLesson) {
            $firstLesson = Lesson::query()
                ->join('modules', 'lessons.module_id', '=', 'modules.id')
                ->where('modules.course_id', $course->id)
                ->select('lessons.*')
                ->orderBy('modules.order')
                ->orderBy('lessons.order')
                ->orderBy('lessons.id')
                ->first();
        }

        $resolved = $continueService->resolve($user, $course);

        if (!$resolved) {
            return $firstLesson
                ? redirect()->to("/student/my-courses/{$course->id}/lessons/{$firstLesson->id}")
                : redirect()->to("/student/courses/{$course->id}/overview");
        }

        if (!empty($resolved['all_completed'])) {
            $reviewLesson = $firstLesson ?? $resolved['lesson'] ?? null;
            return $reviewLesson
                ? redirect()->to("/student/my-courses/{$course->id}/lessons/{$reviewLesson->id}")
                : redirect()->to("/student/courses/{$course->id}/overview");
        }

        if (!empty($resolved['lesson'])) {
            return redirect()->to("/student/my-courses/{$course->id}/lessons/{$resolved['lesson']->id}");
        }

        return $firstLesson
            ? redirect()->to("/student/my-courses/{$course->id}/lessons/{$firstLesson->id}")
            : redirect()->to("/student/courses/{$course->id}/overview");
    }

    /**
     * Show Lesson Player connected to real course and database.
     */
    public function showLesson(Request $request, Course $course, Lesson $lesson, StudentLearningService $learningService, ContinueLearningService $continueService, LessonCompletionPolicyService $policyService)
    {
        $user = $request->user();

        // 1. Ownership & Spoofing Protection: Verify lesson belongs to this course
        if (!$this->lessonBelongsToCourse($lesson, $course)) {
            return $this->turnBack($request, "/student/courses/{$course->id}/overview", 'no-lesson', 404);
        }

        // 2. Authorization: Ensure course is published and student is enrolled
        if ($course->status !== 'published') {
            return $this->turnBack($request, '/student/my-courses/enrolled', 'course-closed');
        }

        $enrollment = Enrollment::where('student_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        if (!$enrollment) {
            return $this->turnBack($request, "/student/courses/{$course->id}/overview", 'enrol-first');
        }

        if ($enrollment->status !== 'active' && $enrollment->status !== 'completed') {
            return $this->turnBack($request, '/student/my-courses/enrolled', 'not-active');
        }

        // Mark seen_at idempotently
        if (array_key_exists('seen_at', $enrollment->getAttributes()) && $enrollment->seen_at === null) {
            try {
                $enrollment->update(['seen_at' => now()]);
            } catch (\Throwable $e) {}
            Cache::forget("student.{$user->id}.new_enrollments");
        }

        // 3. Fetch full curriculum with sequential lock states
        $curriculum = $learningService->getCourseCurriculum($user, $course);
        $allLessons = collect($curriculum['lessons']);

        $lessonItem = $allLessons->firstWhere('id', $lesson->id);
        if (!$lessonItem) {
            return $this->turnBack($request, "/student/courses/{$course->id}/overview", 'no-lesson', 404);
        }

        // 4. Sequential Lock Enforcement:
        // A lesson is unlocked if it is completed OR if it is the first incomplete lesson.
        // If student navigates directly to a locked lesson, redirect to firstIncomplete.
        if (!empty($lessonItem['is_locked'])) {
            $firstIncomplete = $continueService->firstIncomplete($user, $course);
            $targetLessonId = $firstIncomplete ? $firstIncomplete->id : ($allLessons->firstWhere('is_locked', false)['id'] ?? $allLessons->first()['id']);

            return redirect()->to("/student/my-courses/{$course->id}/lessons/{$targetLessonId}?notice=lesson-locked");
        }

        // 4. Calculate student first name
        $nameParts = explode(' ', trim($user->name ?: 'Student'));
        $studentFirstName = $nameParts[0];

        // 5. Breadcrumbs (My Learning › Current Courses › Course title)
        $breadcrumbs = [
            ['label' => 'My Learning', 'href' => '/student/my-courses/enrolled'],
            ['label' => 'Current Courses', 'href' => '/student/my-courses/enrolled'],
            ['label' => $course->title_kh ?: $course->title, 'href' => "/student/courses/{$course->id}/overview"],
        ];

        // 5b. Quizzes and assignments of the course, with what this student has done
        $assessments = app(\App\Services\LessonWorkService::class)->forLesson($user, $course, $lesson);

        // 6. Resources (lesson_resources + course_materials, cached 5m) & Comments for this lesson
        $resources = Cache::remember("course_{$course->id}_lesson_{$lesson->id}_resources_v4", 300, function () use ($course, $lesson) {
            $items = [];

            try {
                $lessonRes = LessonResource::where('lesson_id', $lesson->id)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();

                foreach ($lessonRes as $lr) {
                    $ext = strtoupper((string) ($lr->file_extension ?: pathinfo((string) ($lr->original_name ?: $lr->disk_path), PATHINFO_EXTENSION) ?: 'FILE'));
                    $items[] = [
                        'id'             => 'lr-' . $lr->id,
                        'title'          => $lr->title,
                        'name'           => $lr->original_name ?: basename((string) $lr->disk_path),
                        'file_extension' => $ext,
                        'mime'           => $lr->mime ?? null,
                        'formatted_size' => $lr->size_bytes ? $lr->formatted_size : null,
                        'download_url'   => "/api/student/content/res-{$lr->id}/download",
                        'source'         => 'lesson_resources',
                    ];
                }
            } catch (\Throwable $e) {
            }

            try {
                if (Schema::hasTable('course_materials')) {
                    // Files of this lesson, and those meant for the whole course.
                    $courseMats = CourseMaterial::where('course_id', $course->id)
                        ->where(fn ($q) => $q->whereNull('lesson_id')->orWhere('lesson_id', $lesson->id))
                        ->orderByRaw('CASE WHEN lesson_id IS NULL THEN 1 ELSE 0 END')
                        ->orderBy('id')
                        ->get();

                    foreach ($courseMats as $cm) {
                        $items[] = [
                            'id'             => 'cm-' . $cm->id,
                            'title'          => $cm->title,
                            'name'           => $cm->file_name ?: $cm->title,
                            'file_extension' => strtoupper(CourseContentService::extension($cm)),
                            'mime'           => null,
                            'formatted_size' => $cm->file_size ?: null,
                            'download_url'   => "/api/student/content/mat-{$cm->id}/download",
                            'source'         => 'course_materials',
                        ];
                    }
                }
            } catch (\Throwable $e) {
            }

            return $items;
        });

        $commentsQuery = LessonComment::where('lesson_id', $lesson->id)
            ->whereNull('parent_id')
            ->with([
                'user:id,name,avatar,role',
                'replies' => function ($q) use ($user) {
                    $q->with(['user:id,name,avatar,role'])
                      ->withCount('likes')
                      ->withExists(['likes as liked_by_me' => fn($lq) => $lq->where('user_id', $user->id)])
                      ->oldest('created_at');
                }
            ])
            ->withCount('likes')
            ->withExists(['likes as liked_by_me' => fn($lq) => $lq->where('user_id', $user->id)])
            ->orderByDesc('is_pinned')
            ->latest('created_at');

        $initialComments = $commentsQuery->take(10)->get();

        // Calculate role labels and format
        $comments = $initialComments->map(function ($comm) use ($course) {
            $comm->role_label = ($comm->user_id === $course->teacher_id) ? 'instructor' : ($comm->user?->role ?? 'student');
            if ($comm->replies) {
                foreach ($comm->replies as $rep) {
                    $rep->role_label = ($rep->user_id === $course->teacher_id) ? 'instructor' : ($rep->user?->role ?? 'student');
                }
            }
            return $comm;
        });

        $asked = LessonComment::where('lesson_id', $lesson->id)->whereNull('parent_id')->toBase()
            ->selectRaw('count(*) as total, sum(case when is_answered then 1 else 0 end) as answered, sum(case when user_id = ? then 1 else 0 end) as mine', [$user->id])
            ->first();
        $discussionCounts = [
            'all'        => (int) $asked->total,
            'unanswered' => (int) $asked->total - (int) $asked->answered,
            'answered'   => (int) $asked->answered,
            'mine'       => (int) $asked->mine,
        ];

        // 7. Smart Completion Action calculation
        $currentIndex = $allLessons->search(fn($l) => $l['id'] === $lesson->id);
        $nextLesson = ($currentIndex !== false && $currentIndex < $allLessons->count() - 1)
            ? $allLessons[$currentIndex + 1]
            : null;

        $isCurrentCompleted = (bool) $lessonItem['is_completed'];
        $watchedSeconds = (int) ($lessonItem['watched_seconds'] ?? 0);
        $watchedPercent = (int) ($lessonItem['percent'] ?? 0);
        $durationSeconds = max(0, (int) ($lessonItem['duration_seconds'] ?? 0));
        $hasVideo = !empty($lessonItem['video_url']);

        $completionRequirements = $policyService->evaluate($user, $course, $lesson, [
            'has_video'        => $hasVideo,
            'duration_seconds' => $durationSeconds,
            'watched_seconds'  => $watchedSeconds,
            'watched_percent'  => $watchedPercent,
            'is_completed'     => $isCurrentCompleted,
        ]);
        $canComplete = (bool) $completionRequirements['can_complete'];
        $cannotCompleteReason = $completionRequirements['reason'];

        if ($isCurrentCompleted) {
            if ($nextLesson) {
                $completionAction = [
                    'type'         => 'next',
                    'label'        => 'Next Lesson →',
                    'can_complete' => true,
                    'next_url'     => "/student/my-courses/{$course->id}/lessons/{$nextLesson['id']}",
                ];
            } else {
                $completionAction = [
                    'type'         => 'finish',
                    'label'        => 'Finish Course 🎓',
                    'can_complete' => true,
                    'next_url'     => "/student/courses/{$course->id}/overview",
                ];
            }
        } else {
            if ($nextLesson) {
                $completionAction = [
                    'type'         => 'complete_and_next',
                    'label'        => 'Complete Lesson & Continue →',
                    'can_complete' => $canComplete,
                    'reason_key'   => $completionRequirements['reason_key'],
                    'reason'       => $cannotCompleteReason,
                    'next_url'     => "/student/my-courses/{$course->id}/lessons/{$nextLesson['id']}",
                ];
            } else {
                $completionAction = [
                    'type'         => 'complete_and_finish',
                    'label'        => 'Complete Course 🎓',
                    'can_complete' => $canComplete,
                    'reason_key'   => $completionRequirements['reason_key'],
                    'reason'       => $cannotCompleteReason,
                    'next_url'     => "/student/courses/{$course->id}/overview",
                ];
            }
        }

        // 7b. Lesson Engagement (YouTube-style likes, bookmarks, enrolled count, instructor avatar)
        $lessonEngagement = [
            'likes_count'       => 0,
            'liked_by_me'       => false,
            'bookmarked_by_me'  => false,
            'enrolled_count'    => 0,
            'instructor_avatar' => $curriculum['teacher_avatar_url'] ?? null,
        ];
        try {
            $lessonEngagement['enrolled_count'] = (int) Enrollment::where('course_id', $course->id)
                ->whereIn('status', ['active', 'completed'])
                ->count();
            if (Schema::hasTable('lesson_likes')) {
                $likes = DB::table('lesson_likes')->where('lesson_id', $lesson->id)
                    ->selectRaw('count(*) as total, sum(case when user_id = ? then 1 else 0 end) as mine', [$user->id])
                    ->first();
                $lessonEngagement['likes_count'] = (int) $likes->total;
                $lessonEngagement['liked_by_me'] = (int) $likes->mine > 0;
            }
            if (Schema::hasTable('lesson_bookmarks')) {
                $lessonEngagement['bookmarked_by_me'] = DB::table('lesson_bookmarks')
                    ->where('lesson_id', $lesson->id)
                    ->where('user_id', $user->id)
                    ->exists();
            }
        } catch (\Throwable $e) {
        }

        $canManageThumbnail = in_array($user->role, ['admin', 'super_admin'], true)
            || (int) $course->teacher_id === (int) $user->id;

        return Inertia::render('Student/MyCourses/CurrentCourse', [
            'course'                => $curriculum['course'],
            'currentLesson'         => $lessonItem,
            'chapters'              => $curriculum['chapters'],
            'breadcrumbs'           => $breadcrumbs,
            'studentFirstName'      => $studentFirstName,
            'teacherName'           => $curriculum['teacher_name'],
            'teacherNameKh'         => $curriculum['teacher_name_kh'] ?? $curriculum['teacher_name'],
            'overallProgress'       => $curriculum['overall_progress_percent'],
            'completedLessonsCount' => $curriculum['completed_lessons_count'],
            'totalLessonsCount'     => $curriculum['total_lessons_count'],
            'resources'             => $resources,
            'assessments'           => $assessments,
            'comments'              => $comments,
            'discussionCounts'      => $discussionCounts,
            'courseTeacherId'       => $course->teacher_id,
            'completionAction'      => $completionAction,
            'completionRequirements'=> $completionRequirements,
            'lessonEngagement'      => $lessonEngagement,
            'canManageThumbnail'    => $canManageThumbnail,
            'currentUserId'         => $user->id,
        ]);
    }

    /**
     * Toggle a student's like on a lesson (YouTube-style reaction).
     */
    public function toggleLessonLike(Request $request, Lesson $lesson)
    {
        $user = $request->user();
        $course = $lesson->course ?: Course::find($lesson->course_id);
        if (!$course) {
            return response()->json(['ok' => false, 'error' => 'Course not found'], 404);
        }

        $isEnrolled = Enrollment::where('student_id', $user->id)
            ->where('course_id', $course->id)
            ->whereIn('status', ['active', 'completed'])
            ->exists();
        $isStaff = in_array($user->role, ['admin', 'super_admin'], true) || (int) $course->teacher_id === (int) $user->id;
        if (!$isEnrolled && !$isStaff) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 403);
        }

        if (!Schema::hasTable('lesson_likes')) {
            return response()->json(['ok' => false, 'error' => 'Reactions table unavailable'], 503);
        }

        $exists = DB::table('lesson_likes')
            ->where('user_id', $user->id)
            ->where('lesson_id', $lesson->id)
            ->exists();

        if ($exists) {
            DB::table('lesson_likes')
                ->where('user_id', $user->id)
                ->where('lesson_id', $lesson->id)
                ->delete();
            $liked = false;
        } else {
            DB::table('lesson_likes')->insertOrIgnore([
                'user_id'    => $user->id,
                'lesson_id'  => $lesson->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $liked = true;
        }

        $count = (int) DB::table('lesson_likes')->where('lesson_id', $lesson->id)->count();

        return response()->json([
            'ok'          => true,
            'liked'       => $liked,
            'likes_count' => $count,
        ]);
    }

    /**
     * Toggle a student's bookmark/save on a lesson.
     */
    public function toggleLessonBookmark(Request $request, Lesson $lesson)
    {
        $user = $request->user();
        $course = $lesson->course ?: Course::find($lesson->course_id);
        if (!$course) {
            return response()->json(['ok' => false, 'error' => 'Course not found'], 404);
        }

        $isEnrolled = Enrollment::where('student_id', $user->id)
            ->where('course_id', $course->id)
            ->whereIn('status', ['active', 'completed'])
            ->exists();
        $isStaff = in_array($user->role, ['admin', 'super_admin'], true) || (int) $course->teacher_id === (int) $user->id;
        if (!$isEnrolled && !$isStaff) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 403);
        }

        if (!Schema::hasTable('lesson_bookmarks')) {
            return response()->json(['ok' => false, 'error' => 'Bookmarks table unavailable'], 503);
        }

        $exists = DB::table('lesson_bookmarks')
            ->where('user_id', $user->id)
            ->where('lesson_id', $lesson->id)
            ->exists();

        if ($exists) {
            DB::table('lesson_bookmarks')
                ->where('user_id', $user->id)
                ->where('lesson_id', $lesson->id)
                ->delete();
            $bookmarked = false;
        } else {
            DB::table('lesson_bookmarks')->insertOrIgnore([
                'user_id'    => $user->id,
                'lesson_id'  => $lesson->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $bookmarked = true;
        }

        return response()->json([
            'ok'         => true,
            'bookmarked' => $bookmarked,
        ]);
    }

    /**
     * Upload or set a custom Thumbnail image for a lesson video (persisted in DB).
     */
    public function updateLessonThumbnail(Request $request, Lesson $lesson, StudentLearningService $learningService)
    {
        $user = $request->user();
        $course = $lesson->course ?: Course::find($lesson->course_id);
        if (!$course) {
            return response()->json(['ok' => false, 'error' => 'Course not found'], 404);
        }

        // Official LMS RBAC: ONLY the course teacher or Admin can set/change lesson thumbnails
        $isAllowed = in_array($user->role, ['admin', 'super_admin'], true)
            || (int) $course->teacher_id === (int) $user->id;

        if (!$isAllowed) {
            return response()->json([
                'ok'    => false,
                'error' => 'មានតែគ្រូបង្រៀនម្ចាស់វគ្គសិក្សា ឬអ្នកគ្រប់គ្រងប្រព័ន្ធប៉ុណ្ណោះដែលមានសិទ្ធិដាក់ ឬប្តូរ Thumbnail (Only the course instructor or admin can manage thumbnails).',
            ], 403);
        }

        $thumbnailValue = null;

        if ($request->boolean('remove')) {
            $thumbnailValue = null;
        } elseif ($request->hasFile('thumbnail_file')) {
            $request->validate([
                'thumbnail_file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            ]);
            $file = $request->file('thumbnail_file');
            $mime = $file->getMimeType() ?: 'image/jpeg';
            $raw = file_get_contents($file->getRealPath());
            $thumbnailValue = 'data:' . $mime . ';base64,' . base64_encode($raw);
        } elseif ($request->filled('thumbnail_data')) {
            $dataUri = trim((string) $request->input('thumbnail_data'));
            if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,[A-Za-z0-9+\/=]+$/', $dataUri)) {
                return response()->json(['ok' => false, 'error' => 'Invalid image data format.'], 422);
            }
            if (strlen($dataUri) > 2_500_000) {
                return response()->json(['ok' => false, 'error' => 'Image is too large after compression.'], 422);
            }
            $thumbnailValue = $dataUri;
        } elseif ($request->filled('thumbnail_url')) {
            $request->validate([
                'thumbnail_url' => ['required', 'url', 'max:1000'],
            ]);
            $thumbnailValue = trim((string) $request->input('thumbnail_url'));
        } else {
            return response()->json(['ok' => false, 'error' => 'Please choose an image or enter an image URL.'], 422);
        }

        $lesson->thumbnail = $thumbnailValue;
        $lesson->save();

        // Clear curriculum caches for this user so reload shows the saved thumbnail immediately
        $learningService->invalidateCourseCache($user->id, $course->id);

        return response()->json([
            'ok'        => true,
            'thumbnail' => $lesson->thumbnail,
        ]);
    }

    /**
     * Save/upsert video watching progress monotonically.
     */
    public function saveProgress(Request $request, Lesson $lesson, StudentLearningService $learningService)
    {
        $user = $request->user();
        $course = $this->resolveLessonCourse($lesson);

        if (!$course) {
            return response()->json(['error' => 'Course not found'], 404);
        }

        // Authorization check
        $isEnrolled = Enrollment::where('student_id', $user->id)
            ->where('course_id', $course->id)
            ->whereIn('status', ['active', 'completed'])
            ->exists();

        if (!$isEnrolled) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $data = $request->validate([
            'seconds'  => 'required|integer|min:0',
            'duration' => 'nullable|integer|min:0',
        ]);

        $dbDuration = (int) ($lesson->duration_seconds ?: 0);
        $clientDuration = (int) ($data['duration'] ?? 0);
        $duration = ($clientDuration > 0 && ($dbDuration <= 0 || $clientDuration < $dbDuration))
            ? $clientDuration
            : $dbDuration;
        if ($duration <= 0) {
            $duration = 600;
        }
        $incomingSeconds = (int) $data['seconds'];

        // Server clamp position to [0, duration_seconds] instead of throwing 422
        $incomingSeconds = max(0, min($incomingSeconds, $duration));

        $prog = LessonProgress::firstOrNew([
            'user_id'   => $user->id,
            'lesson_id' => $lesson->id,
        ]);

        $existingSeconds = (int) ($prog->seconds_watched ?? 0);
        if ($existingSeconds > $duration) {
            $existingSeconds = $duration;
        }

        // Opening a lesson without watching/saving must not create or mutate progress rows.
        if ($incomingSeconds <= $existingSeconds) {
            return response()->json([
                'ok'              => true,
                'lesson_id'       => $lesson->id,
                'seconds_watched' => $existingSeconds,
                'percent'         => (int) ($prog->percent ?? 0),
                'watch_percent'   => (float) ($prog->watch_percent ?? ($prog->percent ?? 0)),
                'status'          => !empty($prog->completed_at) ? 'completed' : 'in_progress',
                'is_completed'    => !empty($prog->completed_at),
            ]);
        }

        // Monotonic: only accept greater values, no backward progress
        $newSeconds = max($existingSeconds, $incomingSeconds);

        $rawPercent = min(100, (int) round(($newSeconds / $duration) * 100));
        $isCompleted = !empty($prog->completed_at);
        $newPercent = $isCompleted
            ? 100
            : min(99, max((int) ($prog->percent ?? 0), $rawPercent));

        $prog->seconds_watched = $newSeconds;
        $prog->percent = $newPercent;
        $prog->watch_percent = $rawPercent;
        $prog->status = $isCompleted ? 'completed' : 'in_progress';
        $prog->client_updated_at = now();
        $prog->save();

        // Keep enrollment's updated_at fresh in DB so Continue Learning & Enrolled Courses stay in sync
        Enrollment::where('student_id', $user->id)
            ->where('course_id', $course->id)
            ->update(['updated_at' => now()]);

        $deltaSeconds = max(0, min(40, $newSeconds - $existingSeconds));
        if ($deltaSeconds > 0) {
            app(DashboardAnalyticsService::class)->recordDailyDelta($user->id, 'lesson', $deltaSeconds);
        }

        $learningService->invalidateCourseCache($user->id, $course->id);
        app(DashboardAnalyticsService::class)->invalidateUserCache($user->id);

        return response()->json([
            'ok'              => true,
            'lesson_id'       => $lesson->id,
            'seconds_watched' => $newSeconds,
            'percent'         => $newPercent,
            'watch_percent'   => $rawPercent,
            'status'          => $isCompleted ? 'completed' : 'in_progress',
            'is_completed'    => $isCompleted,
        ]);
    }

    /**
     * Complete a lesson and unlock the next lesson (server-authoritative).
     */
    public function completeLesson(Request $request, Lesson $lesson, StudentLearningService $learningService, LessonCompletionPolicyService $policyService)
    {
        $user = $request->user();
        $course = $this->resolveLessonCourse($lesson);

        if (!$course) {
            return response()->json(['ok' => false, 'error' => 'Course not found'], 404);
        }

        if (!$this->lessonBelongsToCourse($lesson, $course)) {
            return response()->json(['ok' => false, 'error' => 'Lesson does not belong to this course.'], 404);
        }

        if ($course->status !== 'published') {
            return response()->json(['ok' => false, 'error' => 'Unauthorized access to unpublished course.'], 403);
        }

        $enrollment = Enrollment::where('student_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        if (!$enrollment) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 403);
        }

        if (!in_array($enrollment->status, ['active', 'completed'], true)) {
            return response()->json(['ok' => false, 'error' => 'Your enrollment in this course is not active.'], 403);
        }

        $curriculum = $learningService->getCourseCurriculum($user, $course);
        $allLessons = collect($curriculum['lessons']);
        $lessonItem = $allLessons->firstWhere('id', $lesson->id);

        if (!$lessonItem) {
            return response()->json(['ok' => false, 'error' => 'Lesson not found in curriculum.'], 404);
        }

        $alreadyCompleted = !empty($lessonItem['is_completed']);

        if (!empty($lessonItem['is_locked']) && !$alreadyCompleted) {
            return response()->json([
                'ok'          => false,
                'lesson_id'   => $lesson->id,
                'status'      => 'in_progress',
                'code'        => 'lesson_locked',
                'error'       => 'សូមបញ្ចប់មេរៀនមុនសិន (Complete the previous lesson first).',
                'reason_key'  => 'locked',
                'reason'      => 'សូមបញ្ចប់មេរៀនមុនសិន (Complete the previous lesson first).',
            ], 422);
        }

        $prog = LessonProgress::firstOrNew([
            'user_id'   => $user->id,
            'lesson_id' => $lesson->id,
        ]);

        $dbDuration = (int) ($lessonItem['duration_seconds'] ?? $lesson->duration_seconds ?? 0);
        $clientDuration = (int) $request->input('duration', 0);
        // Use actual playable media duration when smaller than seeded nominal duration
        $duration = ($clientDuration > 0 && ($dbDuration <= 0 || $clientDuration < $dbDuration))
            ? $clientDuration
            : $dbDuration;

        $hasVideo = !empty($lessonItem['video_url']) || trim((string) ($lesson->video_url ?? '')) !== '';

        $storedSeconds = (int) ($prog->seconds_watched ?? 0);
        $watchedSeconds = $storedSeconds;
        if ($request->has('seconds')) {
            $incoming = max(0, (int) $request->input('seconds'));
            $watchedSeconds = max($watchedSeconds, $incoming);
        }
        if ($duration > 0) {
            $watchedSeconds = min($watchedSeconds, max($duration, $storedSeconds));
        }

        $requirements = $policyService->evaluate($user, $course, $lesson, [
            'has_video'        => $hasVideo,
            'duration_seconds' => $duration,
            'watched_seconds'  => $duration > 0 ? min($watchedSeconds, $duration) : $watchedSeconds,
            'is_completed'     => !empty($prog->completed_at),
        ]);

        if (!$requirements['can_complete']) {
            return response()->json([
                'ok'               => false,
                'lesson_id'        => $lesson->id,
                'status'           => 'in_progress',
                'code'             => 'completion_requirements_not_met',
                'reason_key'       => $requirements['reason_key'],
                'error'            => $requirements['reason'],
                'reason'           => $requirements['reason'],
                'watched_seconds'  => $requirements['watched_seconds'],
                'required_seconds' => $requirements['required_seconds'],
                'requirements'     => $requirements,
            ], 422);
        }

        if (empty($prog->completed_at)) {
            // Race-safe idempotent create against the unique (user_id, lesson_id) index
            if (!$prog->exists) {
                try {
                    $prog = LessonProgress::firstOrCreate(
                        ['user_id' => $user->id, 'lesson_id' => $lesson->id],
                        ['percent' => 0, 'watch_percent' => 0, 'seconds_watched' => 0, 'status' => 'in_progress']
                    );
                } catch (\Illuminate\Database\QueryException $e) {
                    $prog = LessonProgress::where('user_id', $user->id)
                        ->where('lesson_id', $lesson->id)
                        ->first();
                    if (!$prog) {
                        throw $e;
                    }
                }
            }

            if (empty($prog->completed_at)) {
                $previousSavedSeconds = (int) ($prog->seconds_watched ?? 0);
                $prog->completed_at = now();
                $prog->status = 'completed';
                $prog->percent = 100;
                $prog->watch_percent = 100;
                $prog->seconds_watched = max($watchedSeconds, $duration, $previousSavedSeconds);
                $prog->client_updated_at = now();
                $prog->save();

                $deltaSeconds = max(0, min(40, (int) $prog->seconds_watched - $previousSavedSeconds));
                if ($deltaSeconds > 0) {
                    app(DashboardAnalyticsService::class)->recordDailyDelta($user->id, 'lesson', $deltaSeconds);
                }

                $learningService->invalidateCourseCache($user->id, $course->id);
                app(DashboardAnalyticsService::class)->invalidateUserCache($user->id);
            }
        }

        // Always bust cached curriculum before recomputing so concurrent/retry calls stay consistent
        $learningService->invalidateCourseCache($user->id, $course->id);

        // Compute updated progress using the single server-side formula
        $curriculum = $learningService->getCourseCurriculum($user, $course);
        $allLessons = collect($curriculum['lessons']);
        $totalCount = (int) $curriculum['total_lessons_count'];
        $completedCount = (int) $curriculum['completed_lessons_count'];
        $courseProgressPercent = (int) $curriculum['overall_progress_percent'];

        $isCourseCompleted = ($completedCount >= $totalCount && $totalCount > 0);
        if ($isCourseCompleted) {
            if ($enrollment->status !== 'completed') {
                $enrollment->update(['status' => 'completed', 'updated_at' => now()]);
            }
        } elseif (!$alreadyCompleted) {
            $enrollment->touch();
        }

        // Find next lesson URL
        $currentIndex = $allLessons->search(fn ($item) => (int) $item['id'] === (int) $lesson->id);
        $nextLessonItem = ($currentIndex !== false && $currentIndex + 1 < $allLessons->count())
            ? $allLessons[$currentIndex + 1]
            : null;

        $finishUrl = "/student/courses/{$course->id}/overview";

        $completedAt = $prog->completed_at
            ? Carbon::parse($prog->completed_at)->toIso8601String()
            : ($lessonItem['completed_at'] ?? now()->toIso8601String());

        return response()->json([
            'ok'                      => true,
            'lesson_id'               => $lesson->id,
            'status'                  => 'completed',
            'is_completed'            => true,
            'completed_at'            => $completedAt,
            'course_progress'         => $courseProgressPercent,
            'course_progress_percent' => $courseProgressPercent,
            'completed_lessons_count' => $completedCount,
            'total_lessons_count'     => $totalCount,
            'is_course_completed'     => $isCourseCompleted,
            'next_lesson_url'         => $nextLessonItem ? "/student/my-courses/{$course->id}/lessons/{$nextLessonItem['id']}" : $finishUrl,
            'next_lesson_id'          => $nextLessonItem['id'] ?? null,
            'message'                 => $isCourseCompleted ? 'អបអរសាទរ! អ្នកបានបញ្ចប់វគ្គសិក្សាទាំងមូលដោយជោគជ័យ! (Congratulations! You have completed the entire course!)' : 'មេរៀនត្រូវបានបញ្ចប់ដោយជោគជ័យ! (Lesson completed successfully)',
        ]);
    }

    /**
     * Read-only course progress endpoint for the official student progress API.
     */
    public function courseProgress(Request $request, Course $course, StudentLearningService $learningService)
    {
        $user = $request->user();

        $enrollment = Enrollment::where('student_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        if (!$enrollment) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 403);
        }

        if (!in_array($enrollment->status, ['active', 'completed'], true)) {
            return response()->json(['ok' => false, 'error' => 'Your enrollment in this course is not active.'], 403);
        }

        $curriculum = $learningService->getCourseCurriculum($user, $course);
        $totalCount = (int) $curriculum['total_lessons_count'];
        $completedCount = (int) $curriculum['completed_lessons_count'];
        $progressPercent = (int) $curriculum['overall_progress_percent'];

        $lessons = collect($curriculum['lessons'])->map(function ($l) {
            $isCompleted = !empty($l['is_completed']);

            return [
                'lesson_id'        => (int) $l['id'],
                'title'            => $l['title'],
                'kh_title'         => $l['kh_title'] ?? null,
                'type'             => $l['type'] ?? 'video',
                'status'           => $isCompleted ? 'completed' : 'in_progress',
                'is_completed'     => $isCompleted,
                'completed_at'     => $l['completed_at'] ?? null,
                'percent'          => $isCompleted ? 100 : (int) ($l['percent'] ?? 0),
                'watch_percent'    => $isCompleted ? 100 : (int) ($l['percent'] ?? 0),
                'seconds_watched'  => (int) ($l['watched_seconds'] ?? 0),
                'duration_seconds' => (int) ($l['duration_seconds'] ?? 0),
                'is_locked'        => (bool) ($l['is_locked'] ?? false),
            ];
        })->values()->all();

        return response()->json([
            'ok'                      => true,
            'course_id'               => $course->id,
            'status'                  => ($totalCount > 0 && $completedCount >= $totalCount) ? 'completed' : 'in_progress',
            'course_progress'         => $progressPercent,
            'progress_percent'        => $progressPercent,
            'completed_lessons_count' => $completedCount,
            'total_lessons_count'     => $totalCount,
            'completed_at'            => $enrollment->status === 'completed' && $enrollment->updated_at
                ? Carbon::parse($enrollment->updated_at)->toIso8601String()
                : null,
            'lessons'                 => $lessons,
        ]);
    }

    public function completed(Request $request, CourseProgressService $progressService)
    {
        $user = $request->user();

        // 1. Validate query parameters & sync grid/list view preference
        $status = (string) $request->query('status', 'all');
        if (!in_array($status, ['all', 'certificates', 'no_certificate'], true)) {
            $status = 'all';
        }
        $sort = (string) $request->query('sort', 'newest');
        if (!in_array($sort, ['newest', 'oldest', 'highest_score', 'name', 'most_time'], true)) {
            $sort = 'newest';
        }
        $q = substr(trim((string) $request->query('q', '')), 0, 100);

        $savedView = is_array($user->preferences) ? ($user->preferences['courses_view'] ?? 'grid') : 'grid';
        $urlView = $request->query('view');
        if (in_array($urlView, ['grid', 'list'], true)) {
            $view = $urlView;
            if ($savedView !== $urlView) {
                try {
                    $prefs = is_array($user->preferences) ? $user->preferences : [];
                    $prefs['courses_view'] = $urlView;
                    $user->preferences = $prefs;
                    $user->save();
                } catch (\Throwable $e) {
                }
            }
        } else {
            $view = in_array($savedView, ['grid', 'list'], true) ? $savedView : 'grid';
        }

        // 2. Load student's enrollments & compute progress cleanly
        $enrollments = Enrollment::where('student_id', $user->id)
            ->whereIn('status', ['active', 'completed'])
            ->whereHas('course')
            ->with([
                'course.teacher:id,name,name_kh,email,avatar,role',
                'course.major:id,name,name_kh',
                'course.modules:id,course_id,title,kh_title,order',
                'course.modules.chapters:id,module_id,chapter_number,title,kh_title,order',
                'course.modules.lessons:id,module_id,chapter_id,course_id,title,kh_title,order,duration_seconds',
                'course.lessons:id,module_id,chapter_id,course_id,title,kh_title,order,duration_seconds',
            ])
            ->latest('updated_at')
            ->get();

        $computedCollection = $progressService->calculateForEnrollments($user, $enrollments);

        // Every lesson done, or a certificate received before the teacher added another lesson.
        $certified = Certificate::where('student_id', $user->id)->whereIn('status', ['issued', 'valid'])->pluck('course_id')->all();
        $completedItems = $computedCollection->filter(fn ($item) => ($item['state'] ?? '') === 'completed'
            || in_array($item['course']->id, $certified, true))->values();

        // Sync active enrollments that reached 100% progress to status = 'completed'
        foreach ($completedItems as $item) {
            $enr = $item['enrollment'];
            if ($enr && $enr->status !== 'completed' && $item['state'] === 'completed') {
                try {
                    $enr->update(['status' => 'completed']);
                } catch (\Throwable $e) {
                }
            }
        }

        $completedCourseIds = $completedItems->map(fn ($item) => (int) $item['course']->id)->unique()->values()->all();

        // Map all lesson IDs belonging to completed courses -> course_id (works via modules OR direct course_id)
        $lessonCourseMap = [];
        foreach ($completedItems as $item) {
            $c = $item['course'];
            if ($c->modules) {
                foreach ($c->modules as $mod) {
                    if ($mod->lessons) {
                        foreach ($mod->lessons as $l) {
                            $lessonCourseMap[(int) $l->id] = (int) $c->id;
                        }
                    }
                }
            }
            if ($c->lessons) {
                foreach ($c->lessons as $l) {
                    $lessonCourseMap[(int) $l->id] = (int) $c->id;
                }
            }
        }

        // 3. Batch load real certificates for student (both per-course map & latest overall)
        $allUserCerts = collect();
        $certsByCourse = collect();
        try {
            $allUserCerts = Certificate::where('student_id', $user->id)
                ->whereIn('status', ['issued', 'valid'])
                ->with(['course:id,title,title_kh,teacher_id,major_id,code', 'course.teacher:id,name,name_kh,email,avatar'])
                ->orderByDesc('issued_at')
                ->orderByDesc('id')
                ->get();

            $certsByCourse = $allUserCerts
                ->filter(fn ($cert) => $cert->course_id !== null)
                ->unique('course_id')
                ->keyBy('course_id');
        } catch (\Throwable $e) {
            $allUserCerts = collect();
            $certsByCourse = collect();
        }

        // 4. Batch load real study time & last lesson completion timestamp per completed course
        $secondsByCourse = [];
        $lastLessonCompletedAtByCourse = [];
        try {
            if (!empty($lessonCourseMap)) {
                $progressRows = LessonProgress::where('user_id', $user->id)
                    ->whereIn('lesson_id', array_keys($lessonCourseMap))
                    ->get(['lesson_id', 'seconds_watched', 'completed_at', 'updated_at']);

                foreach ($progressRows as $pr) {
                    $cid = $lessonCourseMap[(int) $pr->lesson_id] ?? null;
                    if (!$cid) {
                        continue;
                    }
                    $secondsByCourse[$cid] = ($secondsByCourse[$cid] ?? 0) + (int) ($pr->seconds_watched ?? 0);
                    $cand = $pr->completed_at ?: $pr->updated_at;
                    if ($cand) {
                        $candDt = Carbon::parse($cand);
                        if (!isset($lastLessonCompletedAtByCourse[$cid]) || $candDt->gt($lastLessonCompletedAtByCourse[$cid])) {
                            $lastLessonCompletedAtByCourse[$cid] = $candDt;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            $secondsByCourse = [];
            $lastLessonCompletedAtByCourse = [];
        }

        // 5. Batch load real quiz scores (QuizAttempt) per completed course
        $quizScoresByCourse = [];
        $quizAttemptCountsByCourse = [];
        $realQuizAttemptsTotal = 0;
        $realQuizAttemptWeightedSum = 0.0;
        try {
            if (!empty($completedCourseIds) && Schema::hasTable('quiz_attempts') && Schema::hasTable('quizzes')) {
                $rows = QuizAttempt::query()
                    ->join('quizzes', 'quiz_attempts.quiz_id', '=', 'quizzes.id')
                    ->where('quiz_attempts.user_id', $user->id)
                    ->whereIn('quizzes.course_id', $completedCourseIds)
                    ->whereNotNull('quiz_attempts.score')
                    ->selectRaw('quizzes.course_id, AVG(quiz_attempts.score) as avg_score, COUNT(quiz_attempts.id) as attempt_count')
                    ->groupBy('quizzes.course_id')
                    ->get();
                foreach ($rows as $r) {
                    $cid = (int) $r->course_id;
                    $cnt = (int) $r->attempt_count;
                    $avg = (float) $r->avg_score;
                    $quizScoresByCourse[$cid] = (int) round($avg);
                    $quizAttemptCountsByCourse[$cid] = $cnt;
                    $realQuizAttemptsTotal += $cnt;
                    $realQuizAttemptWeightedSum += ($avg * $cnt);
                }
            }
        } catch (\Throwable $e) {
            $quizScoresByCourse = [];
            $quizAttemptCountsByCourse = [];
        }

        // 6. Map full unfiltered completed courses list
        $allCompletedList = $completedItems->map(function ($item) use (
            $progressService,
            $certsByCourse,
            $secondsByCourse,
            $lastLessonCompletedAtByCourse,
            $quizScoresByCourse
        ) {
            $enr = $item['enrollment'];
            $c = $item['course'];
            if (!$c) {
                return null;
            }

            $cert = $certsByCourse->get($c->id);

            $lessonsCount = (int) ($item['lessons_total'] ?? 0);
            if ($lessonsCount === 0) {
                $lessonsCount = $c->lessons ? $c->lessons->count() : 0;
            }
            $chaptersCount = (int) ($item['total_chapters'] ?? $item['total_modules'] ?? 1);

            // Deduplicate lessons across modules & course relation for duration fallback
            $uniqueLessons = collect();
            if ($c->modules) {
                foreach ($c->modules as $mod) {
                    if ($mod->lessons) {
                        foreach ($mod->lessons as $l) {
                            $uniqueLessons->put($l->id, $l);
                        }
                    }
                }
            }
            if ($c->lessons) {
                foreach ($c->lessons as $l) {
                    $uniqueLessons->put($l->id, $l);
                }
            }

            // Real study time from DB (lesson_progress.seconds_watched -> fallback to lesson duration_seconds if 0)
            $totalSeconds = (int) ($secondsByCourse[(int) $c->id] ?? 0);
            if ($totalSeconds <= 0 && $uniqueLessons->isNotEmpty()) {
                $totalSeconds = (int) $uniqueLessons->sum('duration_seconds');
            }
            $studyMinutes = (int) round($totalSeconds / 60);
            $hours = intdiv($studyMinutes, 60);
            $mins = $studyMinutes % 60;
            $studyTimeFormatted = $hours > 0
                ? "{$hours}h " . str_pad((string) $mins, 2, '0', STR_PAD_LEFT) . 'm'
                : "{$mins}m";

            // Real quiz score from QuizAttempt (fallback to certificate.score if present)
            $hasQuizScore = array_key_exists((int) $c->id, $quizScoresByCourse);
            $quizScore = $hasQuizScore ? $quizScoresByCourse[(int) $c->id] : 0;
            if (!$hasQuizScore && $cert && $cert->score !== null) {
                $quizScore = (int) round((float) $cert->score);
                $hasQuizScore = true;
            }

            $medalType = $quizScore >= 90 ? 'gold' : ($quizScore >= 75 ? 'silver' : 'bronze');

            $titleLower = strtolower($c->title . ' ' . ($c->major->name ?? ''));
            $illus = 'web';
            if (str_contains($titleLower, 'python') || str_contains($titleLower, 'ai') || str_contains($titleLower, 'machine')) {
                $illus = 'python';
            } elseif (str_contains($titleLower, 'database') || str_contains($titleLower, 'sql')) {
                $illus = 'database';
            } elseif (str_contains($titleLower, 'design') || str_contains($titleLower, 'ui')) {
                $illus = 'uiux';
            }

            $thumb = $c->thumbnail ? trim((string) $c->thumbnail) : null;
            if ($thumb && !str_starts_with($thumb, 'http://') && !str_starts_with($thumb, 'https://') && !str_starts_with($thumb, '/')) {
                $cleanPath = ltrim($thumb, '/');
                if (Storage::disk('public')->exists($cleanPath)) {
                    $thumb = asset('storage/' . $cleanPath);
                } else {
                    $thumb = null;
                }
            }

            $completedDate = '';
            $completedTs = 0;
            try {
                $dateSource = $lastLessonCompletedAtByCourse[(int) $c->id]
                    ?? $enr->updated_at
                    ?? $enr->enrolled_at
                    ?? $enr->created_at;
                if ($dateSource) {
                    $dt = Carbon::parse($dateSource)->timezone(DashboardAnalyticsService::TIMEZONE);
                    $completedDate = $dt->format('M d, Y');
                    $completedTs = $dt->getTimestampMs();
                }
            } catch (\Throwable $e) {
            }

            $certIssueDate = null;
            $certIssuedTs = 0;
            try {
                if ($cert && ($cert->issued_at || $cert->created_at)) {
                    $cdt = Carbon::parse($cert->issued_at ?: $cert->created_at)->timezone(DashboardAnalyticsService::TIMEZONE);
                    $certIssueDate = $cdt->format('M d, Y');
                    $certIssuedTs = $cdt->getTimestampMs();
                }
            } catch (\Throwable $e) {
            }

            $missingCertReason = null;
            $missingCertReasonKh = null;
            if ($cert === null) {
                $missingCertReason = 'When every requirement is met, your teacher nominates you and the school approves the certificate.';
                $missingCertReasonKh = 'ពេលបំពេញលក្ខខណ្ឌគ្រប់ គ្រូស្នើ ហើយសាលាអនុម័តវិញ្ញាបនបត្រ។';
            }

            $grade = $cert?->grade;
            if (!$grade && $hasQuizScore) {
                $grade = $quizScore >= 90 ? 'A' : ($quizScore >= 80 ? 'B' : ($quizScore >= 70 ? 'C' : 'D'));
            }

            return [
                'id'                      => (int) $c->id,
                'enrollmentId'            => (int) $enr->id,
                'slug'                    => $c->code ?: ('course-' . $c->id),
                'title'                   => $c->title,
                'titleKh'                 => $c->title_kh ?: $c->title,
                'category'                => $c->major?->name ?: 'Academic Studies',
                'categoryKh'              => $c->major?->name_kh ?: ($c->major?->name ?: 'ការសិក្សាទូទៅ'),
                'status'                  => 'completed',
                'progress'                => 100,
                'progress_percentage'     => 100,
                'teacher'                 => [
                    'name'    => $progressService->cleanTeacherName($c->teacher, $c),
                    'name_kh' => $progressService->cleanTeacherNameKh($c->teacher, $c),
                    'avatar'  => $c->teacher?->avatar_url ?: null,
                    'role'    => 'Instructor',
                ],
                'completedDate'           => $completedDate,
                'completedDateTimestamp'  => $completedTs,
                'chaptersCount'           => $chaptersCount,
                'lessonsCount'            => $lessonsCount,
                'studyTime'               => $studyTimeFormatted,
                'studyTimeMinutes'        => $studyMinutes,
                'studyTimeSeconds'        => $totalSeconds,
                'quizScore'               => (int) $quizScore,
                'hasQuizScore'            => $hasQuizScore,
                'grade'                   => $grade,
                'hasCertificate'          => $cert !== null,
                'certificateDbId'         => $cert?->id ? (int) $cert->id : null,
                'certificateId'           => $cert?->certificate_number ?: null,
                'verificationCode'        => $cert?->verification_code ?: null,
                'certIssueDate'           => $certIssueDate,
                'certIssuedTimestamp'     => $certIssuedTs,
                'certificateDownloadHref' => $cert ? "/certificate/download/{$cert->id}" : null,
                'certificateVerifyHref'   => $cert ? "/certificate/verify/{$cert->certificate_number}" : null,
                'missingCertReason'       => $missingCertReason,
                'missingCertReasonKh'     => $missingCertReasonKh,
                'medalType'               => $medalType,
                'illustrationType'        => $illus,
                'thumbnail'               => $thumb ?: null,
                'overviewHref'            => "/student/courses/{$c->id}/overview",
                'reviewHref'              => "/student/my-courses/{$c->id}/continue",
            ];
        })->filter()->values();

        // 7. Compute unfiltered counts & sidebar analytics
        $totalCompleted = $allCompletedList->count();
        $withCertCount = $allCompletedList->where('hasCertificate', true)->count();
        $noCertCount = $allCompletedList->where('hasCertificate', false)->count();
        $certPercent = $totalCompleted > 0 ? (int) round(($withCertCount / $totalCompleted) * 100) : 0;
        $noCertPercent = $totalCompleted > 0 ? (100 - $certPercent) : 0;

        $totalStudySeconds = (int) $allCompletedList->sum('studyTimeSeconds');
        $totalStudyMinutes = (int) round($totalStudySeconds / 60);
        $totalHrs = intdiv($totalStudyMinutes, 60);
        $totalMns = $totalStudyMinutes % 60;
        $totalStudyTimeFormatted = "{$totalHrs}h " . str_pad((string) $totalMns, 2, '0', STR_PAD_LEFT) . 'm';

        if ($realQuizAttemptsTotal > 0) {
            $averageQuizScore = (int) round($realQuizAttemptWeightedSum / $realQuizAttemptsTotal);
            $completedQuizzesCount = $realQuizAttemptsTotal;
        } else {
            $scoredCourses = $allCompletedList->where('hasQuizScore', true);
            $averageQuizScore = $scoredCourses->isNotEmpty() ? (int) round((float) $scoredCourses->avg('quizScore')) : 0;
            $completedQuizzesCount = $scoredCourses->count();
        }

        $counts = [
            'all'            => $totalCompleted,
            'certificates'   => $withCertCount,
            'no_certificate' => $noCertCount,
        ];

        $stats = [
            'totalCompleted'          => $totalCompleted,
            'withCertificateCount'    => $withCertCount,
            'noCertificateCount'      => $noCertCount,
            'certPercent'             => $certPercent,
            'noCertPercent'           => $noCertPercent,
            'totalStudyMinutes'       => $totalStudyMinutes,
            'totalStudySeconds'       => $totalStudySeconds,
            'totalStudyTimeFormatted' => $totalStudyTimeFormatted,
            'averageQuizScore'        => $averageQuizScore,
            'completedQuizzesCount'   => $completedQuizzesCount,
        ];

        // 8. Build real Latest Certificate payload (null if user has 0 issued/valid certificates)
        $latestCertModel = $allUserCerts->first();
        $latestCertificate = null;
        if ($latestCertModel) {
            $latestIssueStr = '';
            try {
                if ($latestCertModel->issued_at || $latestCertModel->created_at) {
                    $latestIssueStr = Carbon::parse($latestCertModel->issued_at ?: $latestCertModel->created_at)
                        ->timezone(DashboardAnalyticsService::TIMEZONE)
                        ->format('M d, Y');
                }
            } catch (\Throwable $e) {
            }

            $certCourse = $latestCertModel->course;
            $latestCertificate = [
                'id'               => (int) $latestCertModel->id,
                'courseId'         => $latestCertModel->course_id ? (int) $latestCertModel->course_id : null,
                'title'            => $certCourse?->title ?? 'Course Certificate',
                'titleKh'          => $certCourse?->title_kh ?: ($certCourse?->title ?? 'វិញ្ញាបនបត្រវគ្គសិក្សា'),
                'certificateId'    => $latestCertModel->certificate_number,
                'verificationCode' => $latestCertModel->verification_code,
                'certIssueDate'    => $latestIssueStr,
                'teacherName'      => $certCourse?->teacher ? $progressService->cleanTeacherName($certCourse->teacher, $certCourse) : 'Instructor',
                'teacherNameKh'    => $certCourse?->teacher ? $progressService->cleanTeacherNameKh($certCourse->teacher, $certCourse) : 'គ្រូបង្រៀន',
                'score'            => $latestCertModel->score !== null ? (int) round((float) $latestCertModel->score) : null,
                'grade'            => $latestCertModel->grade,
                'downloadHref'     => "/certificate/download/{$latestCertModel->id}",
                'verifyHref'       => "/certificate/verify/{$latestCertModel->certificate_number}",
            ];
        }

        // 9. Build real 4 Achievements Badges from MySQL activity
        $achievements = $this->buildCompletedAchievements(
            $user,
            $completedItems,
            $lastLessonCompletedAtByCourse,
            $totalCompleted,
            $allUserCerts->unique('course_id')->count()
        );

        // 10. Filter & sort list for active view
        $filtered = $allCompletedList;
        if ($status === 'certificates') {
            $filtered = $filtered->where('hasCertificate', true);
        } elseif ($status === 'no_certificate') {
            $filtered = $filtered->where('hasCertificate', false);
        }

        if ($q !== '') {
            $qLower = mb_strtolower($q, 'UTF-8');
            $filtered = $filtered->filter(function ($item) use ($qLower) {
                return str_contains(mb_strtolower((string) ($item['title'] ?? ''), 'UTF-8'), $qLower)
                    || str_contains(mb_strtolower((string) ($item['titleKh'] ?? ''), 'UTF-8'), $qLower)
                    || str_contains(mb_strtolower((string) ($item['category'] ?? ''), 'UTF-8'), $qLower)
                    || str_contains(mb_strtolower((string) ($item['categoryKh'] ?? ''), 'UTF-8'), $qLower)
                    || str_contains(mb_strtolower((string) ($item['teacher']['name'] ?? ''), 'UTF-8'), $qLower)
                    || str_contains(mb_strtolower((string) ($item['teacher']['name_kh'] ?? ''), 'UTF-8'), $qLower)
                    || str_contains(mb_strtolower((string) ($item['slug'] ?? ''), 'UTF-8'), $qLower)
                    || str_contains(mb_strtolower((string) ($item['certificateId'] ?? ''), 'UTF-8'), $qLower);
            });
        }

        if ($sort === 'oldest') {
            $filtered = $filtered->sortBy('completedDateTimestamp');
        } elseif ($sort === 'highest_score') {
            $filtered = $filtered->sortByDesc('quizScore');
        } elseif ($sort === 'name') {
            $filtered = $filtered->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE);
        } elseif ($sort === 'most_time') {
            $filtered = $filtered->sortByDesc('studyTimeSeconds');
        } else {
            $filtered = $filtered->sortByDesc('completedDateTimestamp');
        }

        return Inertia::render('Student/MyCourses/CompletedCourses', [
            'enrollments'       => $filtered->values()->all(),
            'all_enrollments'   => $allCompletedList->values()->all(),
            'counts'            => $counts,
            'stats'             => $stats,
            'latestCertificate' => $latestCertificate,
            'achievements'      => $achievements,
            'filters'           => [
                'status' => $status,
                'sort'   => $sort,
                'q'      => $q,
                'view'   => $view,
            ],
        ]);
    }

    /**
     * Build the 4 Completed Courses Achievements badges strictly from real database records.
     */
    protected function buildCompletedAchievements(
        User $user,
        Collection $completedItems,
        array $lastLessonCompletedAtByCourse,
        int $totalCompleted,
        int $totalCertsCount
    ): array {
        $completedWithin7Days = false;
        foreach ($completedItems as $item) {
            $enr = $item['enrollment'] ?? null;
            $c = $item['course'] ?? null;
            if (!$enr || !$c) {
                continue;
            }
            $startRaw = $enr->enrolled_at ?: $enr->created_at;
            $endRaw = $lastLessonCompletedAtByCourse[(int) $c->id] ?? $enr->updated_at;
            if ($startRaw && $endRaw) {
                try {
                    $startDt = Carbon::parse($startRaw);
                    $endDt = Carbon::parse($endRaw);
                    if ($endDt->gte($startDt) && $startDt->diffInDays($endDt) <= 7) {
                        $completedWithin7Days = true;
                        break;
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        $totalCompletedLessons = 0;
        $bestQuizScoreOverall = 0;
        $distinctDaysCount = 0;
        $overallStudySeconds = 0;

        try {
            $totalCompletedLessons = LessonProgress::where('user_id', $user->id)
                ->whereNotNull('completed_at')
                ->count();
        } catch (\Throwable $e) {
        }

        try {
            if (Schema::hasTable('quiz_attempts')) {
                $bestQuizScoreOverall = (int) round((float) (QuizAttempt::where('user_id', $user->id)->whereNotNull('score')->max('score') ?? 0));
            }
        } catch (\Throwable $e) {
        }

        try {
            $studyDateSet = [];
            $studyDailySeconds = 0;
            if (Schema::hasTable('study_daily')) {
                $dailyRows = StudyDaily::where('user_id', $user->id)
                    ->where('seconds', '>', 0)
                    ->get(['study_date', 'seconds']);
                foreach ($dailyRows as $dr) {
                    if ($dr->study_date) {
                        $studyDateSet[Carbon::parse($dr->study_date)->toDateString()] = true;
                    }
                    $studyDailySeconds += (int) $dr->seconds;
                }
            }

            $lpRows = LessonProgress::where('user_id', $user->id)
                ->where(function ($q) {
                    $q->where('seconds_watched', '>', 0)->orWhere('percent', '>', 0)->orWhereNotNull('completed_at');
                })
                ->get(['seconds_watched', 'completed_at', 'updated_at', 'created_at']);

            $lpSeconds = 0;
            foreach ($lpRows as $lpr) {
                $lpSeconds += (int) ($lpr->seconds_watched ?? 0);
                $dtSource = $lpr->completed_at ?: ($lpr->updated_at ?: $lpr->created_at);
                if ($dtSource) {
                    $studyDateSet[Carbon::parse($dtSource)->timezone(DashboardAnalyticsService::TIMEZONE)->toDateString()] = true;
                }
            }

            $distinctDaysCount = count($studyDateSet);
            $overallStudySeconds = max($studyDailySeconds, $lpSeconds);
        } catch (\Throwable $e) {
        }

        $quickUnlocked = $completedWithin7Days || $totalCompletedLessons >= 3;
        $courseMasterUnlocked = $totalCompleted >= 1;
        $topPerformerUnlocked = $bestQuizScoreOverall >= 80 || $totalCertsCount >= 1;
        $consistentUnlocked = $distinctDaysCount >= 3 || $overallStudySeconds >= 3600;

        return [
            [
                'id'          => 'quick_learner',
                'key'         => 'quick_learner',
                'title'       => 'Quick Learner',
                'title_km'    => 'រៀនរហ័ស',
                'unlocked'    => $quickUnlocked,
                'progress'    => $completedWithin7Days ? '1/1 course' : (min(3, $totalCompletedLessons) . '/3 lessons'),
                'progress_km' => $completedWithin7Days ? '១/១ វគ្គ' : (min(3, $totalCompletedLessons) . '/3 មេរៀន'),
                'theme'       => 'emerald',
            ],
            [
                'id'          => 'course_master',
                'key'         => 'course_master',
                'title'       => 'Course Master',
                'title_km'    => 'ម្ចាស់វគ្គ',
                'unlocked'    => $courseMasterUnlocked,
                'progress'    => "{$totalCompleted}/1 course",
                'progress_km' => "{$totalCompleted}/1 វគ្គ",
                'theme'       => 'blue',
            ],
            [
                'id'          => 'top_performer',
                'key'         => 'top_performer',
                'title'       => 'Top Performer',
                'title_km'    => 'ពូកែបំផុត',
                'unlocked'    => $topPerformerUnlocked,
                'progress'    => $bestQuizScoreOverall > 0 ? "{$bestQuizScoreOverall}% / 80%" : ($totalCertsCount > 0 ? "{$totalCertsCount} cert" : '0% / 80%'),
                'progress_km' => $bestQuizScoreOverall > 0 ? "{$bestQuizScoreOverall}% / 80%" : ($totalCertsCount > 0 ? "{$totalCertsCount} វិញ្ញាបនបត្រ" : '0% / 80%'),
                'theme'       => 'orange',
            ],
            [
                'id'          => 'consistent_learner',
                'key'         => 'consistent_learner',
                'title'       => 'Consistent Learner',
                'title_km'    => 'ព្យាយាមរៀន',
                'unlocked'    => $consistentUnlocked,
                'progress'    => "{$distinctDaysCount}/3 days",
                'progress_km' => "{$distinctDaysCount}/3 ថ្ងៃ",
                'theme'       => 'purple',
            ],
        ];
    }

    public function overview(Request $request, CourseProgressService $progressService, $course = null)
    {
        // /student/my-courses/overview names no course: the list of the student's courses is the overview.
        if ($course === null || $course === '') {
            return redirect()->route('student.my-courses.enrolled');
        }

        $user = $request->user();
        $courseData = null;

        // Fast path: resolve courseId early and return 60s cached overview payload for instant clicks
        $resolvedOverviewId = null;
        if ($course instanceof Course) {
            $resolvedOverviewId = (int) $course->id;
        } elseif ($course !== null && $course !== '') {
            $rawTmp = trim((string) $course);
            if (ctype_digit($rawTmp)) {
                $resolvedOverviewId = (int) $rawTmp;
            } elseif (preg_match('/^course-(\d+)$/i', $rawTmp, $m)) {
                $resolvedOverviewId = (int) $m[1];
            }
        }

        $overviewCacheKey = ($user && $resolvedOverviewId)
            ? "student_course_overview_{$user->id}_{$resolvedOverviewId}_v1"
            : null;
        if ($overviewCacheKey && !$request->has('refresh') && Cache::has($overviewCacheKey)) {
            $cachedOverview = Cache::get($overviewCacheKey);
            if (is_array($cachedOverview)) {
                return Inertia::render('Student/Courses/Overview', [
                    'courseId'   => $resolvedOverviewId,
                    'courseData' => $cachedOverview,
                ]);
            }
        }

        $withRelations = [
            'teacher:id,name,name_kh,email,avatar,role,qualification,expertise',
            'major:id,name,name_kh',
            'modules' => fn ($mq) => $mq->orderBy('order'),
            'modules.chapters' => fn ($cq) => $cq->orderBy('order'),
            'modules.chapters.lessons' => fn ($lq) => $lq->orderBy('order'),
            'modules.lessons' => fn ($lq) => $lq->orderBy('order'),
            'lessons' => fn ($lq) => $lq->orderBy('order'),
        ];

        $realCourse = null;
        $courseId = null;

        if ($course instanceof Course) {
            $realCourse = $course->loadMissing($withRelations);
            $courseId = (int) $realCourse->id;
        } elseif ($course !== null && $course !== '') {
            $rawParam = trim((string) $course);
            if (ctype_digit($rawParam)) {
                $courseId = (int) $rawParam;
            } elseif (preg_match('/^course-(\d+)$/i', $rawParam, $m)) {
                $courseId = (int) $m[1];
            }

            if ($courseId) {
                $realCourse = Course::with($withRelations)->find($courseId);
            } else {
                $realCourse = Course::with($withRelations)->where('code', $rawParam)->first();
                $courseId = $realCourse?->id;
            }
        }

        if ($user && $courseId) {
            try {
                if (Schema::hasColumn('enrollments', 'seen_at')) {
                    $enr = Enrollment::where('student_id', $user->id)
                        ->where('course_id', $courseId)
                        ->whereNull('seen_at')
                        ->first();
                    if ($enr) {
                        $enr->update(['seen_at' => now()]);
                        Cache::forget("student.{$user->id}.new_enrollments");
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        if ($realCourse) {
            $enrollment = $user
                ? Enrollment::where('student_id', $user->id)->where('course_id', $realCourse->id)->first()
                : null;

            if ($realCourse->status !== 'published' && !$enrollment && $user?->role === 'student') {
                abort(404);
            }

            $allLessons = collect();
            if ($realCourse->modules && $realCourse->modules->isNotEmpty()) {
                foreach ($realCourse->modules as $mod) {
                    if ($mod->lessons) {
                        foreach ($mod->lessons as $l) {
                            $allLessons->put($l->id, $l);
                        }
                    }
                }
            }
            if ($realCourse->lessons && $realCourse->lessons->isNotEmpty()) {
                foreach ($realCourse->lessons as $l) {
                    $allLessons->put($l->id, $l);
                }
            }
            $allLessons = $allLessons->sortBy('order')->values();

            $totalLessons = $allLessons->count();
            $totalSeconds = (int) $allLessons->sum('duration_seconds');
            $totalMins = (int) round($totalSeconds / 60);
            $hours = intdiv($totalMins, 60);
            $mins = $totalMins % 60;
            $durationFormatted = $totalSeconds > 0
                ? ($hours > 0 ? "{$hours}h " . str_pad((string) $mins, 2, '0', STR_PAD_LEFT) . 'm' : "{$mins}m")
                : null;

            $lessonIds = $allLessons->pluck('id')->all();
            $completedLessonIds = ($user && !empty($lessonIds))
                ? LessonProgress::where('user_id', $user->id)
                    ->whereIn('lesson_id', $lessonIds)
                    ->whereNotNull('completed_at')
                    ->pluck('lesson_id')
                    ->all()
                : [];

            $progress = $user ? $progressService->calculate($user, $realCourse) : [
                'percent'       => 0,
                'lessons_done'  => 0,
                'lessons_total' => $totalLessons,
                'state'         => $totalLessons === 0 ? 'coming_soon' : 'not_started',
            ];

            // 1. Build Chapters / Modules Curriculum
            $mapLessonItem = function ($l) use ($completedLessonIds, $realCourse) {
                $secs = (int) ($l->duration_seconds ?? 0);
                $m = intdiv($secs, 60);
                $s = $secs % 60;
                return [
                    'id'            => (int) $l->id,
                    'title'         => $l->title,
                    'titleKh'       => $l->kh_title ?: $l->title,
                    'type'          => $l->type ?: 'video',
                    'duration'      => $secs > 0 ? sprintf('%02d:%02d', $m, $s) : '',
                    'durationSeconds' => $secs,
                    'completed'     => in_array($l->id, $completedLessonIds, true),
                    'isFreePreview' => (bool) ($l->is_free_preview ?? false),
                    'lessonHref'    => "/student/my-courses/{$realCourse->id}/lessons/{$l->id}",
                ];
            };

            $chapters = [];
            if ($realCourse->modules && $realCourse->modules->isNotEmpty()) {
                foreach ($realCourse->modules as $mod) {
                    $modChapters = $mod->chapters ?? collect();
                    if ($modChapters->isNotEmpty()) {
                        foreach ($modChapters as $ch) {
                            $chLessons = $ch->lessons ?? collect();
                            $chSecs = (int) $chLessons->sum('duration_seconds');
                            $chMins = max(1, (int) round($chSecs / 60));
                            $chapters[] = [
                                'id'           => (int) $ch->id,
                                'title'        => $ch->title,
                                'titleKh'      => $ch->kh_title ?: $ch->title,
                                'lessonsCount' => $chLessons->count(),
                                'duration'     => $chSecs > 0 ? "{$chMins} mins" : '—',
                                'completed'    => $chLessons->isNotEmpty() && $chLessons->every(fn ($l) => in_array($l->id, $completedLessonIds, true)),
                                'lessons'      => $chLessons->map($mapLessonItem)->values()->all(),
                            ];
                        }
                    } else {
                        $modLessons = $mod->lessons ?? collect();
                        $modSecs = (int) $modLessons->sum('duration_seconds');
                        $modMins = max(1, (int) round($modSecs / 60));
                        $chapters[] = [
                            'id'           => (int) $mod->id,
                            'title'        => $mod->title,
                            'titleKh'      => $mod->kh_title ?: $mod->title,
                            'lessonsCount' => $modLessons->count(),
                            'duration'     => $modSecs > 0 ? "{$modMins} mins" : '—',
                            'completed'    => $modLessons->isNotEmpty() && $modLessons->every(fn ($l) => in_array($l->id, $completedLessonIds, true)),
                            'lessons'      => $modLessons->map($mapLessonItem)->values()->all(),
                        ];
                    }
                }
            } elseif ($allLessons->isNotEmpty()) {
                $chapters[] = [
                    'id'           => 1,
                    'title'        => $realCourse->title,
                    'titleKh'      => $realCourse->title_kh ?: $realCourse->title,
                    'lessonsCount' => $allLessons->count(),
                    'duration'     => $durationFormatted ?: '—',
                    'completed'    => count($completedLessonIds) >= $allLessons->count(),
                    'lessons'      => $allLessons->map($mapLessonItem)->values()->all(),
                ];
            }

            // 2. Real Course Videos (course_videos table + video lessons)
            $videos = [];
            $seenVideoLessonIds = [];
            try {
                if (Schema::hasTable('course_videos')) {
                    $dbVideos = CourseVideo::where('course_id', $realCourse->id)
                        ->orderBy('id')
                        ->get();

                    foreach ($dbVideos as $cv) {
                        if ($cv->lesson_id) {
                            $seenVideoLessonIds[] = (int) $cv->lesson_id;
                        }
                        $vSecs = (int) ($cv->duration_seconds ?? 0);
                        $vDur = $cv->duration ?: ($vSecs > 0 ? sprintf('%02d:%02d', intdiv($vSecs, 60), $vSecs % 60) : '—');
                        $vUrl = $cv->cloudinary_url ?: ($cv->video_path ? asset('storage/' . ltrim((string) $cv->video_path, '/')) : null);

                        $videos[] = [
                            'id'              => 'cv-' . $cv->id,
                            'lessonId'        => $cv->lesson_id ? (int) $cv->lesson_id : null,
                            'title'           => $cv->title,
                            'titleKh'         => $cv->title,
                            'duration'        => $vDur,
                            'durationSeconds' => $vSecs,
                            'status'          => $cv->status ?: 'ready',
                            'completed'       => $cv->lesson_id ? in_array((int) $cv->lesson_id, $completedLessonIds, true) : false,
                            'url'             => $vUrl,
                            'lessonHref'      => $cv->lesson_id ? "/student/my-courses/{$realCourse->id}/lessons/{$cv->lesson_id}" : null,
                            'source'          => 'course_videos',
                        ];
                    }
                }
            } catch (\Throwable $e) {
            }

            foreach ($allLessons as $l) {
                if (in_array((int) $l->id, $seenVideoLessonIds, true)) {
                    continue;
                }
                if (!empty($l->video_url)) {
                    $vSecs = (int) ($l->duration_seconds ?? 0);
                    $videos[] = [
                        'id'              => 'lv-' . $l->id,
                        'lessonId'        => (int) $l->id,
                        'title'           => $l->title,
                        'titleKh'         => $l->kh_title ?: $l->title,
                        'duration'        => $vSecs > 0 ? sprintf('%02d:%02d', intdiv($vSecs, 60), $vSecs % 60) : '—',
                        'durationSeconds' => $vSecs,
                        'status'          => 'ready',
                        'completed'       => in_array((int) $l->id, $completedLessonIds, true),
                        'url'             => $l->video_url ?: null,
                        'lessonHref'      => "/student/my-courses/{$realCourse->id}/lessons/{$l->id}",
                        'source'          => 'lesson',
                    ];
                }
            }

            // 3. Real Course Materials (course_materials + lesson_resources)
            $materials = [];
            try {
                if (Schema::hasTable('course_materials')) {
                    $dbMaterials = CourseMaterial::where('course_id', $realCourse->id)
                        ->orderBy('id')
                        ->get();
                    foreach ($dbMaterials as $cm) {
                        $materials[] = [
                            'id'            => 'cm-' . $cm->id,
                            'title'         => $cm->title,
                            'type'          => strtoupper(CourseContentService::extension($cm)),
                            'fileName'      => $cm->file_name ?: $cm->title,
                            'fileSize'      => $cm->file_size ?: null,
                            'downloadCount' => (int) ($cm->download_count ?? 0),
                            'downloadUrl'   => "/api/student/content/mat-{$cm->id}/download",
                            'source'        => 'course_materials',
                        ];
                    }
                }
            } catch (\Throwable $e) {
            }

            try {
                if (!empty($lessonIds) && Schema::hasTable('lesson_resources')) {
                    $dbResources = LessonResource::whereIn('lesson_id', $lessonIds)
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get();
                    foreach ($dbResources as $lr) {
                        $sizeLabel = null;
                        if ((int) ($lr->size_bytes ?? 0) > 0) {
                            $kb = round(((int) $lr->size_bytes) / 1024, 1);
                            $sizeLabel = $kb >= 1024 ? round($kb / 1024, 2) . ' MB' : $kb . ' KB';
                        }
                        $materials[] = [
                            'id'            => 'lr-' . $lr->id,
                            'title'         => $lr->title,
                            'type'          => strtoupper((string) (pathinfo((string) ($lr->original_name ?: $lr->disk_path), PATHINFO_EXTENSION) ?: 'FILE')),
                            'fileName'      => $lr->original_name ?: $lr->title,
                            'fileSize'      => $sizeLabel,
                            'downloadCount' => 0,
                            'downloadUrl'   => "/api/student/content/res-{$lr->id}/download",
                            'source'        => 'lesson_resources',
                        ];
                    }
                }
            } catch (\Throwable $e) {
            }

            // 4. Real Course Reviews (course_reviews)
            $reviewsList = [];
            $myReview = null;
            $reviewsCount = 0;
            $avgRating = null;
            try {
                if (Schema::hasTable('course_reviews')) {
                    $dbReviews = CourseReview::where('course_id', $realCourse->id)
                        ->with('user:id,name,name_kh,avatar,role')
                        ->latest('created_at')
                        ->latest('id')
                        ->get();

                    $reviewsCount = $dbReviews->count();
                    if ($reviewsCount > 0) {
                        $avgRating = round((float) $dbReviews->avg('rating'), 1);
                    }

                    foreach ($dbReviews as $rev) {
                        $isMine = $user && (int) $rev->user_id === (int) $user->id;
                        $revItem = [
                            'id'         => (int) $rev->id,
                            'userId'     => (int) $rev->user_id,
                            'userName'   => $rev->user?->name ?: 'Student',
                            'userNameKh' => $rev->user?->name_kh ?: ($rev->user?->name ?: 'និស្សិត'),
                            'userAvatar' => $rev->user?->avatar_url ?: null,
                            'rating'     => (int) $rev->rating,
                            'body'       => $rev->body,
                            'createdAt'  => $rev->created_at ? Carbon::parse($rev->created_at)->format('M d, Y') : '',
                            'isMine'     => $isMine,
                        ];
                        $reviewsList[] = $revItem;
                        if ($isMine && $myReview === null) {
                            $myReview = $revItem;
                        }
                    }
                }
            } catch (\Throwable $e) {
            }

            $isWishlisted = ($user && Schema::hasTable('course_wishlists'))
                ? CourseWishlist::where('user_id', $user->id)->where('course_id', $realCourse->id)->exists()
                : false;

            $priceVal = (float) ($realCourse->price ?? 0);
            $isFree = $priceVal <= 0;

            $thumb = $realCourse->thumbnail ? trim((string) $realCourse->thumbnail) : null;
            if ($thumb && !str_starts_with($thumb, 'http://') && !str_starts_with($thumb, 'https://') && !str_starts_with($thumb, '/')) {
                $cleanPath = ltrim($thumb, '/');
                if (Storage::disk('public')->exists($cleanPath)) {
                    $thumb = asset('storage/' . $cleanPath);
                } else {
                    $thumb = null;
                }
            }

            $isEnrolled = $enrollment && in_array($enrollment->status, ['active', 'completed'], true);
            $overviewStatus = $totalLessons === 0
                ? 'coming_soon'
                : (($progress['state'] ?? '') === 'completed'
                    ? 'completed'
                    : (($isEnrolled && ($progress['lessons_done'] ?? 0) > 0) ? 'in_progress' : ($isEnrolled ? 'not_started' : 'not_enrolled')));

            $courseData = [
                'id'               => (int) $realCourse->id,
                'slug'             => $realCourse->code ?: ('course-' . $realCourse->id),
                'title'            => $realCourse->title,
                'titleKh'          => $realCourse->title_kh ?: $realCourse->title,
                'subtitle'         => $realCourse->description ?: null,
                'subtitleKh'       => $realCourse->description_kh ?: ($realCourse->description ?: null),
                'bannerUrl'        => $thumb,
                'category'         => $realCourse->major?->name ?: null,
                'categoryKh'       => $realCourse->major?->name_kh ?: ($realCourse->major?->name ?: null),
                'level'            => $realCourse->level ? strtolower(trim((string) $realCourse->level)) : null,
                'levelLabel'       => $realCourse->level ? ucfirst(strtolower($realCourse->level)) : null,
                'mode'             => $realCourse->learning_mode === 'instructor_led' ? 'Instructor-Led' : 'Self-Paced',
                'duration'         => $durationFormatted,
                'progress'         => (int) ($progress['percent'] ?? 0),
                'status'           => $overviewStatus,
                'isEnrolled'       => $isEnrolled,
                'isPendingPayment' => $enrollment?->status === 'pending_payment',
                'isWishlisted'     => $isWishlisted,
                'totalLessons'     => $totalLessons,
                'completedLessons' => (int) ($progress['lessons_done'] ?? 0),
                'continueHref'     => !empty($progress['current_lesson']?->id)
                    ? "/student/my-courses/{$realCourse->id}/lessons/{$progress['current_lesson']->id}"
                    : "/student/my-courses/{$realCourse->id}/continue",
                'enrollHref'       => "/student/courses/{$realCourse->id}/enroll",
                'checkoutHref'     => "/student/payments/{$realCourse->id}/upload",
                'reviewsHref'      => "/student/courses/{$realCourse->id}/reviews",
                'price'            => $priceVal,
                'priceDisplay'     => $isFree ? 'Free' : ('$' . number_format($priceVal, 2)),
                'isFree'           => $isFree,
                'otherProgram'     => !\App\Support\Programs::opens((int) $user?->major_id, (int) $realCourse->major_id),
                'rating'           => $avgRating,
                'reviewsCount'     => $reviewsCount,
                'instructor'       => [
                    'name'    => $realCourse->teacher ? $progressService->cleanTeacherName($realCourse->teacher, $realCourse) : null,
                    'name_kh' => $realCourse->teacher ? $progressService->cleanTeacherNameKh($realCourse->teacher, $realCourse) : null,
                    'role'    => $realCourse->teacher?->qualification ?: 'Instructor',
                    'avatar'  => $realCourse->teacher?->avatar_url ?: null,
                    'bio'     => $realCourse->teacher?->expertise ?: null,
                ],
                'chapters'         => $chapters,
                'videos'           => $videos,
                'materials'        => $materials,
                'reviews'          => $reviewsList,
                'myReview'         => $myReview,
            ];

            if ($user && $realCourse->id) {
                Cache::put("student_course_overview_{$user->id}_{$realCourse->id}_v1", $courseData, 60);
            }
        }

        return Inertia::render('Student/Courses/Overview', [
            'courseId'   => $courseId ?? $course,
            'courseData' => $courseData,
        ]);
    }

    /** The way of one course, from the first lesson to the certificate. */
    public function path(Request $request, Course $course, \App\Services\CertificateAwardService $awards)
    {
        $path = $awards->path($request->user(), $course);
        abort_if(! $path['enrolled'] && $course->status !== 'published', 404);

        return response()->json($path);
    }

    /**
     * Store or update a student's rating & review for a course they are enrolled in.
     */
    public function storeReview(Request $request, Course $course)
    {
        $user = $request->user();

        $enrollment = Enrollment::where('student_id', $user->id)
            ->where('course_id', $course->id)
            ->whereIn('status', ['active', 'completed'])
            ->first();

        if (!$enrollment) {
            abort(403, 'សូមចុះឈ្មោះចូលរៀនវគ្គសិក្សានេះជាមុនសិនមុននឹងវាយតម្លៃ (Must be enrolled to review this course).');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body'   => ['nullable', 'string', 'max:1000'],
        ]);

        $cleanBody = isset($validated['body']) ? trim(strip_tags((string) $validated['body'])) : null;

        $review = CourseReview::updateOrCreate(
            [
                'user_id'   => $user->id,
                'course_id' => $course->id,
            ],
            [
                'rating' => (int) $validated['rating'],
                'body'   => $cleanBody !== '' ? $cleanBody : null,
            ]
        );

        Cache::forget("student_course_overview_{$user->id}_{$course->id}_v1");

        if ($request->expectsJson() && !$request->header('X-Inertia')) {
            return response()->json([
                'ok'     => true,
                'review' => $review,
            ]);
        }

        return back()->with('success', app()->getLocale() === 'km'
            ? 'អរគុណសម្រាប់ការវាយតម្លៃវគ្គសិក្សា!'
            : 'Thank you for your course review!');
    }

    public function wishlist(Request $request, CourseProgressService $progressService)
    {
        $user = $request->user();
        $items = [];

        if ($user && Schema::hasTable('course_wishlists')) {
            $wishlists = \App\Models\CourseWishlist::where('user_id', $user->id)
                ->with([
                    'course' => fn ($q) => $q->where('status', 'published')
                        ->with(['teacher:id,name,name_kh,email,avatar', 'major:id,name,name_kh', 'subject:id,name,name_kh', 'lessons:id,course_id,module_id', 'modules:id,course_id', 'modules.lessons:id,course_id,module_id'])
                        ->withCount(['enrollments' => fn ($eq) => $eq->whereIn('status', ['active', 'completed'])]),
                ])
                ->latest('created_at')
                ->get();

            $enrolledIds = Enrollment::where('student_id', $user->id)
                ->whereIn('status', ['active', 'completed'])
                ->pluck('course_id')
                ->all();

            foreach ($wishlists as $w) {
                $c = $w->course;
                if (!$c) {
                    continue;
                }
                $priceVal = (float) ($c->price ?? 0);
                $isFree = $priceVal <= 0;
                // Lessons can belong to the course directly or through a module.
                $lessonsCount = $progressService->lessonsForCourse($c)->count();

                $items[] = [
                    'id'               => $c->id,
                    'title'            => $c->title,
                    'titleKh'          => $c->title_kh ?: $c->title,
                    'subject'          => $c->subject?->name,
                    'subjectKh'        => $c->subject?->name_kh ?: $c->subject?->name,
                    'level'            => $c->level,
                    'thumbnail'        => $c->thumbnail ?: null,
                    'category'         => $c->major?->name ?: null,
                    'categoryKh'       => $c->major?->name_kh ?: ($c->major?->name ?: null),
                    'teacher'          => $c->teacher ? $progressService->cleanTeacherName($c->teacher, $c) : null,
                    'teacherKh'        => $c->teacher ? $progressService->cleanTeacherNameKh($c->teacher, $c) : null,
                    'mode'             => $c->learning_mode === 'instructor_led' ? 'Instructor-Led' : 'Self-Paced',
                    'price'            => $priceVal,
                    'priceDisplay'     => $isFree ? 'Free' : ('$' . number_format($priceVal, 2)),
                    'isFree'           => $isFree,
                    'lessonsCount'     => $lessonsCount,
                    'enrollmentsCount' => (int) ($c->enrollments_count ?? 0),
                    'isEnrolled'       => in_array($c->id, $enrolledIds, true),
                    'isComingSoon'     => $lessonsCount === 0,
                    'addedDate'        => $w->created_at ? \Carbon\Carbon::parse($w->created_at)->format('d M Y') : '',
                    'overviewHref'     => "/student/courses/{$c->id}/overview",
                    'continueHref'     => "/student/my-courses/{$c->id}/continue",
                ];
            }
        }

        return Inertia::render('Student/MyCourses/Wishlist', [
            'wishlistedCourses' => $items,
        ]);
    }

    /**
     * Download an attached lesson resource (guarded by enrollment check).
     */
    /** Old address of a lesson file; access is checked where it is served. */
    public function downloadResource(Lesson $lesson, LessonResource $resource)
    {
        abort_unless((int) $resource->lesson_id === (int) $lesson->id, 404);

        return redirect("/api/student/content/res-{$resource->id}/download");
    }

    /**
     * Get paginated comments with sorting and filtering.
     */
    public function getComments(Request $request, Lesson $lesson)
    {
        $user = $request->user() ?: Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }
        $course = $lesson->course ?: Course::find($lesson->course_id);

        if (!$course) {
            return response()->json(['error' => 'Course not found'], 404);
        }

        $isEnrolled = Enrollment::where('student_id', $user->id)->where('course_id', $course->id)->exists();
        if (!$isEnrolled && $user->role !== 'admin' && $user->id !== $course->teacher_id) {
            return response()->json(['error' => 'Unauthorized. Must be enrolled in this course.'], 403);
        }

        $sort = $request->query('sort', 'newest');
        $filter = $request->query('filter', 'all');

        $query = LessonComment::where('lesson_id', $lesson->id)
            ->whereNull('parent_id')
            ->with([
                'user:id,name,avatar,role',
                'replies' => function ($q) use ($user) {
                    $q->with(['user:id,name,avatar,role'])
                      ->withCount('likes')
                      ->withExists(['likes as liked_by_me' => fn($lq) => $lq->where('user_id', $user->id)])
                      ->oldest('created_at');
                }
            ])
            ->withCount('likes')
            ->withExists(['likes as liked_by_me' => fn($lq) => $lq->where('user_id', $user->id)]);

        // Filter
        if ($filter === 'unanswered') {
            $query->where('is_answered', false);
        } elseif ($filter === 'answered') {
            $query->where('is_answered', true);
        } elseif ($filter === 'mine') {
            $query->where('user_id', $user->id);
        }

        // Sort
        if ($sort === 'oldest') {
            $query->oldest('created_at');
        } elseif ($sort === 'helpful') {
            $query->orderByDesc('likes_count')->latest('created_at');
        } else {
            $query->orderByDesc('is_pinned')->latest('created_at');
        }

        $paginated = $query->paginate(10);

        // Map role labels
        $paginated->getCollection()->transform(function ($comm) use ($course) {
            $comm->role_label = ($comm->user_id === $course->teacher_id) ? 'instructor' : ($comm->user?->role ?? 'student');
            if ($comm->replies) {
                foreach ($comm->replies as $rep) {
                    $rep->role_label = ($rep->user_id === $course->teacher_id) ? 'instructor' : ($rep->user?->role ?? 'student');
                }
            }
            return $comm;
        });

        $counts = [
            'all'        => LessonComment::where('lesson_id', $lesson->id)->whereNull('parent_id')->count(),
            'unanswered' => LessonComment::where('lesson_id', $lesson->id)->whereNull('parent_id')->where('is_answered', false)->count(),
            'answered'   => LessonComment::where('lesson_id', $lesson->id)->whereNull('parent_id')->where('is_answered', true)->count(),
            'mine'       => LessonComment::where('lesson_id', $lesson->id)->whereNull('parent_id')->where('user_id', $user->id)->count(),
        ];

        return response()->json([
            'ok'                    => true,
            'data'                  => $paginated->items(),
            'current_page'          => $paginated->currentPage(),
            'last_page'             => $paginated->lastPage(),
            'total'                 => $paginated->total(),
            'has_more'              => $paginated->hasMorePages(),
            'counts'                => $counts,
            'total_questions_count' => $counts['all'],
            'course_teacher_id'     => $course->teacher_id,
        ]);
    }

    /**
     * Store a comment/discussion or reply on a lesson.
     */
    public function storeComment(Request $request, Lesson $lesson)
    {
        $user = $request->user() ?: Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }
        $course = $lesson->course ?: Course::find($lesson->course_id);

        if (!$course) {
            return response()->json(['error' => 'Course not found'], 404);
        }

        $isEnrolled = Enrollment::where('student_id', $user->id)
            ->where('course_id', $course->id)
            ->exists();

        if (!$isEnrolled && $user->role !== 'admin' && $user->id !== $course->teacher_id) {
            return response()->json(['error' => 'Only enrolled students can comment'], 403);
        }

        $validated = $request->validate([
            'body'          => 'required|string|min:2|max:1000',
            'parent_id'     => 'nullable|integer',
            'video_seconds' => 'nullable|integer|min:0',
        ]);

        $cleanBody = trim(strip_tags($validated['body']));
        if (empty($cleanBody)) {
            return response()->json(['error' => 'Comment body cannot be empty'], 422);
        }

        $parentId = $validated['parent_id'] ?? null;
        if ($parentId) {
            $parentComment = LessonComment::find($parentId);
            if (!$parentComment || $parentComment->lesson_id !== $lesson->id) {
                return response()->json(['error' => 'Parent comment does not belong to this lesson'], 422);
            }
            if ($parentComment->parent_id !== null) {
                return response()->json(['error' => 'Nested replies are not allowed (maximum depth is 1)'], 422);
            }
        }

        // Timestamp parsing: look for 07:40, 1:02:15, or 7:40 in body
        $videoSeconds = isset($validated['video_seconds']) && $validated['video_seconds'] !== null
            ? (int) $validated['video_seconds']
            : null;

        if ($videoSeconds === null) {
            if (preg_match('/\b(?:(\d{1,2}):)?([0-5]?\d):([0-5]\d)\b/', $cleanBody, $matches)) {
                if (!empty($matches[1])) {
                    $videoSeconds = ((int)$matches[1] * 3600) + ((int)$matches[2] * 60) + (int)$matches[3];
                } else {
                    $videoSeconds = ((int)$matches[2] * 60) + (int)$matches[3];
                }
            }
        }

        // Clamp video_seconds to [0, duration]
        if ($videoSeconds !== null) {
            $duration = (int) ($lesson->duration_seconds ?: 3600);
            $videoSeconds = max(0, min($videoSeconds, $duration));
        }

        $comment = LessonComment::create([
            'lesson_id'     => $lesson->id,
            'user_id'       => $user->id,
            'parent_id'     => $parentId,
            'body'          => $cleanBody,
            'video_seconds' => $videoSeconds,
        ]);

        $comment->load('user:id,name,avatar,role');
        $comment->likes_count = 0;
        $comment->liked_by_me = false;
        $comment->role_label = ($comment->user_id === $course->teacher_id) ? 'instructor' : ($comment->user?->role ?? 'student');

        // Step 4: Dispatch notification to teacher or parent author
        try {
            $commentUrl = "/student/my-courses/{$course->id}/lessons/{$lesson->id}?tab=discussion#comment-{$comment->id}";
            $shortBody = Str::limit($cleanBody, 70);

            if ($parentId === null) {
                // Student asked question -> notify course teacher
                $teacherId = $course->teacher_id;
                if ($teacherId && $teacherId !== $user->id) {
                    Notification::create([
                        'title'   => "សំណួរថ្មីពីសិស្ស ({$course->title})",
                        'message' => "សិស្ស {$user->name} បានសួរក្នុងមេរៀន '{$lesson->title}': \"{$shortBody}\" [url:{$commentUrl}]",
                        'target'  => "user:{$teacherId}",
                    ]);
                    Cache::forget("student_notif_payload_{$teacherId}");
                }
            } else {
                // Reply posted -> notify question author
                $parent = LessonComment::find($parentId);
                if ($parent && $parent->user_id !== $user->id) {
                    Notification::create([
                        'title'   => "ចម្លើយតបថ្មី ({$lesson->title})",
                        'message' => "{$user->name} បានឆ្លើយតបសំណួររបស់អ្នក: \"{$shortBody}\" [url:{$commentUrl}]",
                        'target'  => "user:{$parent->user_id}",
                    ]);
                    Cache::forget("student_notif_payload_{$parent->user_id}");
                }
            }
        } catch (\Throwable $e) {}

        return response()->json([
            'ok'      => true,
            'comment' => $comment,
            'message' => 'Comment posted successfully',
        ]);
    }

    /**
     * Update comment within 15 minutes of posting (Owner only).
     */
    public function updateComment(Request $request, LessonComment $comment)
    {
        $user = $request->user() ?: Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        if ($comment->user_id !== $user->id) {
            return response()->json(['error' => 'You can only edit your own comment'], 403);
        }

        // Allowed only within 15 minutes
        if ($comment->created_at && $comment->created_at->diffInMinutes(now()) > 15) {
            return response()->json(['error' => 'Comments can only be edited within 15 minutes of posting'], 403);
        }

        $validated = $request->validate([
            'body' => 'required|string|min:2|max:1000',
        ]);

        $cleanBody = trim(strip_tags($validated['body']));
        if (empty($cleanBody)) {
            return response()->json(['error' => 'Comment body cannot be empty'], 422);
        }

        $lesson = $comment->lesson;
        $videoSeconds = $comment->video_seconds;
        if (preg_match('/\b(?:(\d{1,2}):)?([0-5]?\d):([0-5]\d)\b/', $cleanBody, $matches)) {
            if (!empty($matches[1])) {
                $videoSeconds = ((int)$matches[1] * 3600) + ((int)$matches[2] * 60) + (int)$matches[3];
            } else {
                $videoSeconds = ((int)$matches[2] * 60) + (int)$matches[3];
            }
            if ($lesson) {
                $videoSeconds = max(0, min($videoSeconds, (int)($lesson->duration_seconds ?: 3600)));
            }
        }

        $comment->update([
            'body'          => $cleanBody,
            'video_seconds' => $videoSeconds,
            'edited_at'     => now(),
        ]);

        $comment->load('user:id,name,avatar,role');

        return response()->json([
            'ok'      => true,
            'comment' => $comment,
            'message' => 'Comment updated successfully',
        ]);
    }

    /**
     * Delete comment (Owner, Course Instructor, or Admin).
     */
    public function destroyComment(Request $request, LessonComment $comment)
    {
        $user = $request->user() ?: Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }
        $course = $comment->lesson?->course ?: ($comment->lesson?->course_id ? Course::find($comment->lesson->course_id) : null);

        $isOwner = ($comment->user_id === $user->id);
        $isAdmin = ($user->role === 'admin');
        $isTeacher = ($course && $user->id === $course->teacher_id);

        if (!$isOwner && !$isAdmin && !$isTeacher) {
            return response()->json(['error' => 'Unauthorized to delete this comment'], 403);
        }

        $comment->delete();

        return response()->json([
            'ok'      => true,
            'message' => 'Comment deleted successfully',
        ]);
    }

    /**
     * Toggle like on a comment (Idempotent).
     */
    public function toggleLikeComment(Request $request, LessonComment $comment)
    {
        $user = $request->user() ?: Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $existing = LessonCommentLike::where('comment_id', $comment->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $liked = false;
        } else {
            LessonCommentLike::firstOrCreate([
                'comment_id' => $comment->id,
                'user_id'    => $user->id,
            ]);
            $liked = true;
        }

        $likesCount = LessonCommentLike::where('comment_id', $comment->id)->count();

        return response()->json([
            'ok'          => true,
            'liked'       => $liked,
            'likes_count' => $likesCount,
        ]);
    }

    /**
     * Mark/unmark a reply as accepted answer (Question owner, Course Instructor, or Admin).
     */
    public function toggleAnswerComment(Request $request, LessonComment $comment)
    {
        $user = $request->user() ?: Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }
        $parent = $comment->parent_id ? $comment->parent : $comment;
        $course = $parent->lesson?->course ?: ($parent->lesson?->course_id ? Course::find($parent->lesson->course_id) : null);

        $isQuestionOwner = ($parent->user_id === $user->id);
        $isAdmin = ($user->role === 'admin');
        $isTeacher = ($course && $user->id === $course->teacher_id);

        if (!$isQuestionOwner && !$isAdmin && !$isTeacher) {
            return response()->json(['error' => 'Only the question author or course instructor can mark this answer'], 403);
        }

        if ($parent->is_answered && $parent->answered_comment_id === $comment->id) {
            $parent->update([
                'is_answered'         => false,
                'answered_comment_id' => null,
            ]);
            $isAnswered = false;
        } else {
            $parent->update([
                'is_answered'         => true,
                'answered_comment_id' => $comment->id,
            ]);
            $isAnswered = true;
        }

        return response()->json([
            'ok'                  => true,
            'is_answered'         => $isAnswered,
            'answered_comment_id' => $parent->answered_comment_id,
        ]);
    }

    /**
     * Report a comment to administrators.
     */
    public function reportComment(Request $request, LessonComment $comment)
    {
        $user = $request->user() ?: Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'reason' => 'required|string|min:3|max:500',
        ]);

        $lesson = $comment->lesson;
        $courseId = $lesson?->course_id;
        $evidenceUrl = url("/student/my-courses/{$courseId}/lessons/{$comment->lesson_id}?tab=discussion#comment-{$comment->id}");

        ReportedContent::create([
            'report_code'  => 'REP-' . strtoupper(Str::random(8)),
            'reported_by'  => $user->name ?: ('User #' . $user->id),
            'reason'       => $validated['reason'],
            'content_type' => 'lesson_comment',
            'author_name'  => $comment->user?->name ?? 'User',
            'comment_text' => $comment->body,
            'evidence_url' => $evidenceUrl,
            'status'       => 'pending',
        ]);

        return response()->json([
            'ok'      => true,
            'message' => 'Report submitted successfully. Administrators will review it.',
        ]);
    }

    /**
     * Mark an enrollment as seen by the student (Idempotent).
     */
    public function markEnrollmentSeen(Request $request, Enrollment $enrollment)
    {
        $user = $request->user() ?: Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        if ($enrollment->student_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized access to enrollment'], 403);
        }

        try {
            if ($enrollment->seen_at === null) {
                $enrollment->update(['seen_at' => now()]);
                Cache::forget("student.{$user->id}.new_enrollments");
            }
        } catch (\Throwable $e) {}

        return response()->json([
            'ok'      => true,
            'seen_at' => $enrollment->seen_at,
            'message' => 'Enrollment marked as seen',
        ]);
    }
}
