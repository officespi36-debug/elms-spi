<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\AssignmentSubmission;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\LearningSession;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Major;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Semester;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The figures of the admin dashboard, all counted from the database. Only Eloquent queries start here,
 * so the limits of an administrator of one faculty (AdminScope) apply. Only arrays are cached.
 */
class AdminDashboardService
{
    /** A student who learned nothing for this long, or whose quiz average is under the score, is at risk. */
    public const IDLE_DAYS = 14;
    public const LOW_SCORE = 50;

    public const PENDING_COURSE = ['pending', 'pending_approval'];
    public const PERIODS = ['today', 'yesterday', 'week', 'month', 'term', 'year', 'custom'];

    private const ZONE = 'Asia/Phnom_Penh';
    private const ENROLLED = ['active', 'completed'];
    private const ACTIVE_WITHIN_DAYS = 30;
    private const LISTED = 50;

    public function data(): array
    {
        // After a minute the last answer is still shown at once and counted again after the response.
        return Cache::flexible('admin.dashboard.real', [60, 1800], fn () => $this->build());
    }

    /** New students and enrollments in the period chosen in the top bar. */
    public function period(string $period, ?string $date): array
    {
        $period = in_array($period, self::PERIODS, true) ? $period : 'month';
        [$from, $to] = $this->bounds($period, $date);

        $key = 'admin.dashboard.period.'.$from->timestamp.'.'.$to->timestamp;

        return ['key' => $period] + Cache::remember($key, 60, function () use ($from, $to) {
            $between = [$from->utc(), $to->utc()];

            return $this->counts([
                'new_students' => User::where('role', 'student')->whereBetween('created_at', $between),
                'new_enrollments' => Enrollment::whereIn('status', self::ENROLLED)->whereBetween('enrolled_at', $between),
            ]);
        });
    }

    /** @return list<array{id: int, name: string, major: ?string, idle_days: ?int, quiz_avg: ?int}> worst first */
    public function atRisk(?Collection $activity = null): array
    {
        $activity ??= $this->activity();
        $now = CarbonImmutable::now();

        $risky = [];
        $enrolled = Enrollment::where('status', 'active')->toBase()
            ->selectRaw('student_id, min(coalesce(enrolled_at, created_at)) as since')->groupBy('student_id')->get();
        foreach ($enrolled as $row) {
            $seen = $activity->get($row->student_id);
            $last = max($seen['last'] ?? '', (string) $row->since);
            $idle = $last === '' ? 0 : (int) CarbonImmutable::parse($last)->diffInDays($now);
            $average = $seen['quiz_avg'] ?? null;
            $low = $average !== null && $average < self::LOW_SCORE;
            if ($idle >= self::IDLE_DAYS || $low) {
                $risky[$row->student_id] = [
                    'idle_days' => $idle >= self::IDLE_DAYS ? $idle : null,
                    'quiz_avg' => $low ? (int) round($average) : null,
                ];
            }
        }
        if ($risky === []) {
            return [];
        }

        return User::where('role', 'student')->where('is_active', true)->whereIn('id', array_keys($risky))
            ->with('major:id,name,name_kh')->get(['id', 'name', 'email', 'major_id'])
            ->map(fn ($student) => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'major' => $student->major?->name,
                'major_kh' => $student->major?->name_kh,
            ] + $risky[$student->id])
            ->sortByDesc(fn ($row) => ($row['quiz_avg'] !== null ? 100000 : 0) + (int) $row['idle_days'])
            ->values()->all();
    }

    private function build(): array
    {
        $courses = Course::select(['id', 'title', 'title_kh', 'major_id', 'teacher_id', 'status', 'submitted_at', 'created_at'])
            ->withCount([
                'enrollments as enrolled_count' => fn ($q) => $q->whereIn('status', self::ENROLLED),
                'enrollments as completed_count' => fn ($q) => $q->where('status', 'completed'),
            ])
            ->get();
        $majors = Major::with('department:id,name,name_kh')->get(['id', 'name', 'name_kh', 'code', 'department_id', 'is_active'])->keyBy('id');
        $students = User::where('role', 'student')->toBase()
            ->selectRaw('major_id, count(*) as total')->groupBy('major_id')->pluck('total', 'major_id')->map(fn ($n) => (int) $n);

        $counts = $this->counts([
            'teachers' => User::where('role', 'teacher'),
            'lessons' => Lesson::query(),
            'quizzes' => Quiz::where('type', '!=', 'assignment'),
            'departments' => Department::where('is_active', true),
            'faculties' => Faculty::where('is_active', true),
            'certificates' => Certificate::where('status', '!=', 'revoked'),
            'pending_teachers' => $this->pendingTeachers(),
            'waiting_announcements' => $this->waitingAnnouncements(),
            'started' => Enrollment::where('status', 'active')->whereExists(fn ($q) => $q->selectRaw('1')
                ->from('lesson_progress')
                ->join('lessons', 'lessons.id', '=', 'lesson_progress.lesson_id')
                ->leftJoin('modules', 'modules.id', '=', 'lessons.module_id')
                ->whereColumn('lesson_progress.user_id', 'enrollments.student_id')
                ->whereRaw('coalesce(lessons.course_id, modules.course_id) = enrollments.course_id')
                ->where(fn ($q) => $q->whereNotNull('lesson_progress.completed_at')
                    ->orWhere('lesson_progress.percent', '>', 0)
                    ->orWhere('lesson_progress.seconds_watched', '>', 0))),
        ]);

        $activity = $this->activity();
        $recently = now()->subDays(self::ACTIVE_WITHIN_DAYS)->toDateTimeString();
        $totalStudents = $students->sum();
        $enrolled = (int) $courses->sum('enrolled_count');
        $completed = (int) $courses->sum('completed_count');
        $atRisk = $this->atRisk($activity);
        $pending = $courses->whereIn('status', self::PENDING_COURSE)->sortByDesc('submitted_at')->values();
        $top = $courses->where('enrolled_count', '>', 0)
            ->sortBy([
                fn ($a, $b) => $b->completed_count / $b->enrolled_count <=> $a->completed_count / $a->enrolled_count,
                fn ($a, $b) => $b->enrolled_count <=> $a->enrolled_count,
            ])->take(5)->values();
        $teachers = User::whereIn('id', $top->concat($pending->take(self::LISTED))->pluck('teacher_id')->filter()->unique())->pluck('name', 'id');
        $major = fn ($course) => $majors->get($course->major_id);

        return [
            'stats' => [
                'total_students' => $totalStudents,
                'active_students' => $activity->filter(fn ($row) => $row['last'] >= $recently)->count(),
                'total_teachers' => $counts['teachers'],
                'teaching_teachers' => $courses->whereNotNull('teacher_id')->unique('teacher_id')->count(),
                'total_courses' => $courses->count(),
                'published_courses' => $courses->where('status', 'published')->count(),
                'at_risk_students' => count($atRisk),
                'completion_rate' => $this->percent($completed, $enrolled),
            ],
            'academicProgress' => [
                'completed_count' => $completed,
                'completed_pct' => $this->percent($completed, $enrolled),
                'in_progress_count' => $counts['started'],
                'in_progress_pct' => $this->percent($counts['started'], $enrolled),
                'not_started_count' => max(0, $enrolled - $completed - $counts['started']),
                'not_started_pct' => $this->percent(max(0, $enrolled - $completed - $counts['started']), $enrolled),
                'certificates_count' => $counts['certificates'],
                'total_enrolled' => $enrolled,
            ],
            'studentsByMajor' => $this->studentsByMajor($students, $majors, $totalStudents),
            'topCourses' => $top->map(fn ($course, $i) => [
                'id' => $course->id,
                'index' => $i + 1,
                'name' => $course->title,
                'name_kh' => $course->title_kh,
                'major' => $major($course)?->name,
                'major_kh' => $major($course)?->name_kh,
                'students' => $course->enrolled_count,
                'completed' => $course->completed_count,
                'pass' => $this->percent($course->completed_count, $course->enrolled_count).'%',
                'instructor' => $teachers->get($course->teacher_id),
            ])->all(),
            'academicStructure' => [
                'majors' => $majors->where('is_active', true)->count(),
                'departments' => $counts['departments'],
                'faculties' => $counts['faculties'],
                'lessons' => $counts['lessons'],
                'quizzes' => $counts['quizzes'],
            ],
            'adminAlerts' => $this->alerts($atRisk, $pending->map(fn ($course) => [
                'id' => $course->id,
                'title' => $course->title,
                'teacher' => $teachers->get($course->teacher_id),
                'major' => $major($course)?->name,
                'major_kh' => $major($course)?->name_kh,
            ])->all(), $counts),
            'recentActivities' => $this->recentActivities(),
            'deptWiseEnrollment' => $courses->where('enrolled_count', '>', 0)
                ->groupBy(fn ($course) => $major($course)?->department_id ?? 0)
                ->map(fn ($rows, $id) => [
                    'id' => $id,
                    'name' => $major($rows->first())?->department?->name,
                    'name_kh' => $major($rows->first())?->department?->name_kh,
                    'count' => (int) $rows->sum('enrolled_count'),
                    'pct' => $this->percent((int) $rows->sum('enrolled_count'), $enrolled),
                ])->sortByDesc('count')->take(6)->values()->all(),
            'enrollmentChartData' => $this->enrollmentChart(),
            'passRate' => $this->passRate(),
        ];
    }

    /**
     * Latest sign of learning and quiz average of each student, in one question to the database.
     * It counts in every faculty: who studies elsewhere is not idle. Only the students are limited.
     */
    private function activity(): Collection
    {
        $seen = fn ($query, string $user, string $time) => $query->withoutGlobalScope('faculty')->toBase()
            ->selectRaw("{$user} as person, max({$time}) as last_at, null as average")->groupBy($user);
        $rows = QuizAttempt::withoutGlobalScope('faculty')->whereNotNull('submitted_at')->toBase()
            ->selectRaw('user_id as person, max(submitted_at) as last_at, avg(score) as average')->groupBy('user_id')
            ->unionAll($seen(LessonProgress::query(), 'user_id', 'updated_at'))
            ->unionAll($seen(AssignmentSubmission::query(), 'user_id', 'submitted_at'))
            ->unionAll($seen(LearningSession::query(), 'user_id', 'last_heartbeat_at'))
            ->get();

        $students = User::where('role', 'student')->whereIn('id', $rows->pluck('person')->unique())->pluck('id')->flip();

        return $rows->whereIn('person', $students->keys())->groupBy('person')->map(function ($rows) {
            $average = $rows->pluck('average')->filter(fn ($value) => $value !== null)->first();

            return ['last' => (string) $rows->max('last_at'), 'quiz_avg' => $average === null ? null : (float) $average];
        });
    }

    /** The five largest majors, then everyone else together. */
    private function studentsByMajor(Collection $students, Collection $majors, int $total): array
    {
        [$known, $other] = $students->filter(fn ($count, $id) => $id !== '')->partition(fn ($count, $id) => $majors->has($id));
        $known = $known->sortDesc();
        $shown = $known->take(5)->map(fn ($count, $id) => [
            'id' => (int) $id,
            'name' => $majors->get($id)->name,
            'name_kh' => $majors->get($id)->name_kh,
            'count' => $count,
        ])->values();
        // Majors that were removed, or belong to another faculty, are counted here too.
        $rest = $known->skip(5)->sum() + $other->sum();
        if ($rest > 0) {
            $shown->push(['id' => -1, 'name' => 'Other majors', 'name_kh' => 'ជំនាញផ្សេងទៀត', 'count' => $rest]);
        }
        if ($students->get('', 0) > 0) {
            $shown->push(['id' => 0, 'name' => 'No major yet', 'name_kh' => 'មិនទាន់មានជំនាញ', 'count' => $students->get('')]);
        }

        return $shown->map(fn ($row) => $row + ['pct' => $this->percent($row['count'], $total)])->values()->all();
    }

    private function alerts(array $atRisk, array $courses, array $counts): array
    {
        return [
            ['type' => 'at_risk', 'count' => count($atRisk), 'items' => array_map(
                fn ($row) => array_diff_key($row, ['email' => 1]), array_slice($atRisk, 0, self::LISTED))],
            ['type' => 'courses_review', 'count' => count($courses), 'items' => array_slice($courses, 0, self::LISTED)],
            ['type' => 'teachers_review', 'count' => $counts['pending_teachers'], 'items' => $counts['pending_teachers'] === 0 ? [] : $this->pendingTeachers()
                ->latest()->take(self::LISTED)->get(['id', 'name', 'email'])
                ->map(fn ($row) => ['id' => $row->id, 'name' => $row->name, 'email' => $row->email])->all()],
            ['type' => 'announcements', 'count' => $counts['waiting_announcements'], 'items' => $counts['waiting_announcements'] === 0 ? [] : $this->waitingAnnouncements()
                ->latest()->take(self::LISTED)->get(['id', 'title_kh', 'title_en', 'audience_type', 'scheduled_at', 'created_at'])
                ->map(fn ($row) => [
                    'id' => $row->id,
                    'title' => $row->title_en ?: $row->title_kh,
                    'title_kh' => $row->title_kh ?: $row->title_en,
                    'at' => ($row->scheduled_at ?? $row->created_at)?->toIso8601String(),
                ])->all()],
        ];
    }

    public function pendingTeachers(): Builder
    {
        return User::where('role', 'teacher')->where('status', 'pending');
    }

    public function waitingAnnouncements(): Builder
    {
        return Announcement::where(fn ($q) => $q->whereNull('status')
            // Once its time has come, students already see it.
            ->orWhere(fn ($q) => $q->where('status', 'scheduled')->where(fn ($q) => $q->whereNull('scheduled_at')->orWhere('scheduled_at', '>', now()))));
    }

    private function recentActivities(): array
    {
        $items = collect();
        $add = fn (string $type, Collection $rows, string $person, string $time, callable $subject) => $rows
            ->each(fn ($row) => $row->{$person} && $row->{$time} ? $items->push([
                'type' => $type,
                'name' => $row->{$person}->name,
                'subject' => $subject($row),
                'score' => in_array($type, ['quiz', 'assignment'], true) && $row->score !== null ? (int) round((float) $row->score) : null,
                'at' => $row->{$time}->toIso8601String(),
            ]) : null);

        $add('enrollment', Enrollment::whereIn('status', self::ENROLLED)->whereNotNull('enrolled_at')->with(['student:id,name', 'course:id,title'])
            ->latest('enrolled_at')->take(5)->get(), 'student', 'enrolled_at', fn ($row) => $row->course?->title);
        $add('quiz', QuizAttempt::whereNotNull('submitted_at')->with(['user:id,name', 'quiz:id,title'])
            ->latest('submitted_at')->take(5)->get(['id', 'user_id', 'quiz_id', 'score', 'submitted_at']), 'user', 'submitted_at', fn ($row) => $row->quiz?->title);
        $add('assignment', AssignmentSubmission::whereNotNull('submitted_at')->with('user:id,name')
            ->latest('submitted_at')->take(5)->get(), 'user', 'submitted_at', fn ($row) => $row->title);
        $add('certificate', Certificate::where('status', '!=', 'revoked')->whereNotNull('issued_at')->with(['student:id,name', 'course:id,title'])
            ->latest('issued_at')->take(5)->get(), 'student', 'issued_at', fn ($row) => $row->course?->title);

        return $items->sortByDesc('at')->take(5)->values()->all();
    }

    /** Enrollments and completions of the last 7 days, 8 weeks and 12 months, in Cambodia time. */
    private function enrollmentChart(): array
    {
        $today = CarbonImmutable::now(self::ZONE)->startOfDay();
        $first = $today->startOfMonth()->subMonths(11)->utc();

        $enrolled = Enrollment::whereIn('status', self::ENROLLED)->where('enrolled_at', '>=', $first)->toBase()
            ->selectRaw('enrolled_at as at, count(*) as total')->groupBy('enrolled_at')->get();
        // A completion is dated by the last lesson finished; without one, by the change of the enrollment.
        $completed = Enrollment::where('enrollments.status', 'completed')->toBase()
            ->select('enrollments.updated_at')
            ->selectSub(DB::table('lesson_progress')
                ->join('lessons', 'lessons.id', '=', 'lesson_progress.lesson_id')
                ->leftJoin('modules', 'modules.id', '=', 'lessons.module_id')
                ->whereColumn('lesson_progress.user_id', 'enrollments.student_id')
                ->whereRaw('coalesce(lessons.course_id, modules.course_id) = enrollments.course_id')
                ->selectRaw('max(lesson_progress.completed_at)'), 'finished_at')
            ->get()
            ->map(fn ($row) => (object) ['at' => $row->finished_at ?? $row->updated_at, 'total' => 1]);

        $charts = [
            'daily' => ['Y-m-d', fn ($i) => $today->subDays(6 - $i), 7, fn ($day) => $day],
            'weekly' => ['Y-m-d', fn ($i) => $today->startOfWeek()->subWeeks(7 - $i), 8, fn ($day) => $day->startOfWeek()],
            'monthly' => ['Y-m', fn ($i) => $today->startOfMonth()->subMonths(11 - $i), 12, fn ($day) => $day],
        ];

        return array_map(function ($chart) use ($enrolled, $completed) {
            [$format, $step, $size, $bucket] = $chart;
            $keys = array_map(fn ($i) => $step($i)->format($format), range(0, $size - 1));
            $series = function (Collection $rows) use ($keys, $format, $bucket) {
                $totals = array_fill_keys($keys, 0);
                foreach ($rows as $row) {
                    $key = $row->at ? $bucket(CarbonImmutable::parse($row->at, 'UTC')->setTimezone(self::ZONE))->format($format) : '';
                    if (isset($totals[$key])) {
                        $totals[$key] += (int) $row->total;
                    }
                }

                return array_values($totals);
            };

            return ['categories' => $keys, 'enrollments' => $series($enrolled), 'completions' => $series($completed)];
        }, $charts);
    }

    /** Share of passed quizzes in each of the last 6 months; null where nobody took one. */
    private function passRate(): array
    {
        $month = CarbonImmutable::now(self::ZONE)->startOfMonth();
        $totals = [];
        for ($i = 5; $i >= 0; $i--) {
            $totals[$month->subMonths($i)->format('Y-m')] = [0, 0];
        }
        $rows = QuizAttempt::where('submitted_at', '>=', $month->subMonths(5)->utc())->whereNotNull('score')->toBase()
            ->selectRaw('submitted_at as at, passed, count(*) as total')->groupBy('submitted_at', 'passed')->get();
        foreach ($rows as $row) {
            $key = CarbonImmutable::parse($row->at, 'UTC')->setTimezone(self::ZONE)->format('Y-m');
            if (isset($totals[$key])) {
                $totals[$key][0] += $row->total;
                $totals[$key][1] += $row->passed ? $row->total : 0;
            }
        }

        return [
            'categories' => array_keys($totals),
            'rates' => array_map(fn ($t) => $t[0] ? $this->percent($t[1], $t[0]) : null, array_values($totals)),
        ];
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    private function bounds(string $period, ?string $date): array
    {
        $now = CarbonImmutable::now(self::ZONE);
        $yearStart = $now->setDate($now->month >= 9 ? $now->year : $now->year - 1, 9, 1)->startOfDay();

        return match ($period) {
            'today' => [$now->startOfDay(), $now->endOfDay()],
            'yesterday' => [$now->subDay()->startOfDay(), $now->subDay()->endOfDay()],
            'week' => [$now->startOfWeek(), $now->endOfDay()],
            'term' => [$this->termStart($now) ?? $yearStart, $now->endOfDay()],
            'year' => [$yearStart, $now->endOfDay()],
            'custom' => (function () use ($date, $now) {
                $day = $date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date) ? CarbonImmutable::parse($date, self::ZONE) : $now;

                return [$day->startOfDay(), $day->endOfDay()];
            })(),
            default => [$now->startOfMonth(), $now->endOfDay()],
        };
    }

    private function termStart(CarbonImmutable $now): ?CarbonImmutable
    {
        $start = Semester::whereDate('start_date', '<=', $now->toDateString())->whereDate('end_date', '>=', $now->toDateString())->max('start_date');

        return $start ? CarbonImmutable::parse($start, self::ZONE)->startOfDay() : null;
    }

    /** Several counts with one question to the database. @return array<string, int> */
    private function counts(array $queries): array
    {
        $query = DB::query();
        foreach ($queries as $name => $rows) {
            $query->selectSub((clone $rows)->toBase()->selectRaw('count(*)'), $name);
        }

        return array_map('intval', (array) $query->first());
    }

    private function percent(int $part, int $whole): int
    {
        return $whole > 0 ? min(100, (int) round($part / $whole * 100)) : 0;
    }
}
