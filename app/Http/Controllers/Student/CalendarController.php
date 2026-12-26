<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AssignmentSubmission;
use App\Models\Deadline;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Semester;
use App\Models\TeacherSchedule;
use App\Models\User;
use App\Support\LocalTime;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class CalendarController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $tab = $request->query('tab', 'live-class');
        $data = $this->buildStudentCalendarData($user);

        return Inertia::render('Student/Calendar/Index', [
            'activeTab'       => $tab,
            'enrolledCourses' => $data['enrolledCourses'],
            'liveSchedules'   => $data['liveSchedules'],
            'upcomingQuizzes' => $data['upcomingQuizzes'],
            'assignmentsDue'  => $data['assignmentsDue'],
            'academicEvents'  => $data['academicEvents'],
            'calendarEvents'  => $data['calendarEvents'],
        ]);
    }

    public function liveClassSchedule(Request $request)
    {
        $user = $request->user();
        $data = $this->buildStudentCalendarData($user);

        return Inertia::render('Student/Calendar/LiveClassSchedule', [
            'enrolledCourses' => $data['enrolledCourses'],
            'liveSchedules'   => $data['liveSchedules'],
            'calendarEvents'  => $data['calendarEvents'],
        ]);
    }

    public function upcomingQuiz(Request $request)
    {
        $user = $request->user();
        $data = $this->buildStudentCalendarData($user);

        return Inertia::render('Student/Calendar/UpcomingQuiz', [
            'enrolledCourses' => $data['enrolledCourses'],
            'upcomingQuizzes' => $data['upcomingQuizzes'],
        ]);
    }

    public function assignmentDue(Request $request)
    {
        $user = $request->user();
        $data = $this->buildStudentCalendarData($user);

        return Inertia::render('Student/Calendar/AssignmentDue', [
            'enrolledCourses' => $data['enrolledCourses'],
            'assignmentsDue'  => $data['assignmentsDue'],
        ]);
    }

    public function academicEvents(Request $request)
    {
        $user = $request->user();
        $data = $this->buildStudentCalendarData($user);

        return Inertia::render('Student/Calendar/AcademicEvents', [
            'academicEvents' => $data['academicEvents'],
        ]);
    }

    /**
     * Cached schema capability map so remote MySQL/PostgreSQL never pays 20+ metadata round-trips per request.
     *
     * @return array<string, bool>
     */
    protected function schemaFlags(): array
    {
        static $flags = null;
        if ($flags !== null) {
            return $flags;
        }

        $flags = Cache::remember('student_calendar_schema_flags_v1', 3600, function () {
            $tables = [
                'enrollments',
                'courses',
                'teacher_schedules',
                'modules',
                'majors',
                'deadlines',
                'quizzes',
                'questions',
                'quiz_attempts',
                'assignment_submissions',
                'academic_years',
                'semesters',
            ];

            $map = [];
            foreach ($tables as $t) {
                $map["t:$t"] = Schema::hasTable($t);
            }

            $cols = [
                ['enrollments', 'status'],
                ['teacher_schedules', 'major_id'],
                ['teacher_schedules', 'type'],
                ['teacher_schedules', 'status'],
                ['teacher_schedules', 'start_at'],
                ['deadlines', 'status'],
                ['deadlines', 'due_at'],
                ['quizzes', 'status'],
                ['assignment_submissions', 'quiz_id'],
                ['academic_years', 'is_active'],
                ['academic_years', 'start_date'],
                ['semesters', 'is_active'],
                ['semesters', 'start_date'],
            ];

            foreach ($cols as [$t, $c]) {
                $map["c:$t.$c"] = !empty($map["t:$t"]) && Schema::hasColumn($t, $c);
            }

            return $map;
        });

        return $flags;
    }

    protected function hasTableCached(string $table): bool
    {
        $flags = $this->schemaFlags();
        return $flags["t:$table"] ?? false;
    }

    protected function hasColumnCached(string $table, string $column): bool
    {
        $flags = $this->schemaFlags();
        return $flags["c:$table.$column"] ?? false;
    }

    /**
     * Build 100% real schedule, quiz, assignment deadline, and academic event data
     * for the authenticated student, cached per user for instant navigation.
     *
     * @param User|null $user
     * @return array<string, mixed>
     */
    protected function buildStudentCalendarData(?User $user): array
    {
        if (!$user) {
            return [
                'enrolledCourses' => [],
                'liveSchedules'   => [],
                'upcomingQuizzes' => [],
                'assignmentsDue'  => [],
                'academicEvents'  => [],
                'calendarEvents'  => [],
            ];
        }

        return Cache::remember("student_calendar_data_{$user->id}_v1", 90, function () use ($user) {
            return $this->computeStudentCalendarData($user);
        });
    }

    /**
     * @param User $user
     * @return array<string, mixed>
     */
    protected function computeStudentCalendarData(User $user): array
    {
        $now = Carbon::now();
        $enrolledCourses = [];
        $enrolledCourseIds = collect();
        $liveSchedules = [];
        $upcomingQuizzes = [];
        $assignmentsDue = [];
        $calendarEvents = [];

        // 1. Enrolled courses
        try {
            if ($this->hasTableCached('enrollments') && $this->hasTableCached('courses')) {
                $enrollQuery = Enrollment::where('student_id', $user->id);
                if ($this->hasColumnCached('enrollments', 'status')) {
                    $enrollQuery->whereIn('status', ['active', 'completed']);
                }
                $enrollments = $enrollQuery->with('course')->get();

                $enrolledCourseIds = $enrollments->pluck('course_id')->filter()->unique()->values();

                $enrolledCourses = $enrollments
                    ->map(fn ($e) => $e->course)
                    ->filter()
                    ->unique('id')
                    ->values()
                    ->map(fn ($c) => [
                        'id'       => (int) $c->id,
                        'title'    => $c->title ?? 'Course',
                        'title_kh' => ($c->title_kh ?? null) ?: ($c->title ?? 'វគ្គសិក្សា'),
                        'code'     => $c->code ?? null,
                    ])
                    ->values()
                    ->all();
            }
        } catch (\Throwable $e) {
            Log::warning('Student Calendar enrollments query failed', ['error' => $e->getMessage()]);
        }

        // 2. TeacherSchedule (live_class, qa_session, office_hour, exam)
        try {
            if ($this->hasTableCached('teacher_schedules') && ($enrolledCourseIds->isNotEmpty() || !empty($user->major_id))) {
                $with = ['teacher', 'course'];
                if ($this->hasTableCached('modules')) {
                    $with[] = 'module';
                }
                if ($this->hasTableCached('majors')) {
                    $with[] = 'major';
                }

                $schedQuery = TeacherSchedule::with($with)
                    ->where(function ($q) use ($enrolledCourseIds, $user) {
                        if ($enrolledCourseIds->isNotEmpty()) {
                            $q->whereIn('course_id', $enrolledCourseIds);
                        }
                        if (!empty($user->major_id) && $this->hasColumnCached('teacher_schedules', 'major_id')) {
                            if ($enrolledCourseIds->isNotEmpty()) {
                                $q->orWhere('major_id', $user->major_id);
                            } else {
                                $q->where('major_id', $user->major_id);
                            }
                        }
                    });

                if ($this->hasColumnCached('teacher_schedules', 'type')) {
                    $schedQuery->whereIn('type', ['live_class', 'qa_session', 'office_hour', 'exam']);
                }
                if ($this->hasColumnCached('teacher_schedules', 'status')) {
                    $schedQuery->where(function ($q) {
                        $q->whereNull('status')
                          ->orWhereNotIn('status', ['cancelled', 'deleted']);
                    });
                }
                if ($this->hasColumnCached('teacher_schedules', 'start_at')) {
                    $schedQuery->orderBy('start_at');
                }

                $rawSchedules = $schedQuery->get();

                foreach ($rawSchedules as $sched) {
                    $startAt = $this->localDateTime($sched->start_at ?? null);
                    $endAt = $this->localDateTime($sched->end_at ?? null);
                    $courseTitle = $sched->course?->title ?? ($sched->major?->name ?? null);
                    $courseTitleKh = ($sched->course?->title_kh ?? null) ?: ($courseTitle ?? ($sched->major?->name_kh ?? null));

                    $locationType = $sched->location_type ?? 'online';
                    $locationLabel = in_array($locationType, ['campus', 'offline', 'room'], true)
                        ? (!empty($sched->room_number) ? 'Room ' . $sched->room_number : 'On Campus')
                        : 'Online Live Session';

                    $timeLabel = '—';
                    if ($startAt && $endAt) {
                        $timeLabel = $startAt->format('h:i A') . ' - ' . $endAt->format('h:i A');
                    } elseif ($startAt) {
                        $timeLabel = $startAt->format('h:i A');
                    }

                    $isOngoing = $startAt && $endAt && $now->between($startAt, $endAt);
                    $isUpcoming = $startAt ? ($startAt->isFuture() || $isOngoing) : false;

                    $liveSchedules[] = [
                        'id'              => (int) $sched->id,
                        'type'            => $sched->type ?: 'live_class',
                        'title'           => $sched->title ?? 'Live Session',
                        'description'     => $sched->description ?? null,
                        'course_id'       => $sched->course_id ?? null,
                        'course_title'    => $courseTitle,
                        'course_title_kh' => $courseTitleKh,
                        'module_title'    => $sched->module?->title,
                        'teacher_name'    => $sched->teacher?->name,
                        'teacher_name_kh' => ($sched->teacher?->name_kh ?? null) ?: $sched->teacher?->name,
                        'start_at'        => $startAt ? $startAt->toIso8601String() : null,
                        'end_at'          => $endAt ? $endAt->toIso8601String() : null,
                        'date_key'        => $startAt ? $startAt->format('Y-m-d') : null,
                        'date_label'      => $startAt ? $startAt->format('M j, Y') : '—',
                        'time_label'      => $timeLabel,
                        'location_type'   => $locationType ?: 'online',
                        'location_label'  => $locationLabel,
                        'room_number'     => $sched->room_number ?? null,
                        'meeting_link'    => $sched->meeting_link ?? null,
                        'capacity'        => $sched->capacity ?? null,
                        'status'          => ($sched->status ?? null) ?: ($isOngoing ? 'live' : ($isUpcoming ? 'upcoming' : 'completed')),
                        'is_ongoing'      => $isOngoing,
                        'is_upcoming'     => $isUpcoming,
                    ];

                    if ($startAt) {
                        $calendarEvents[] = [
                            'id'              => 'sched_' . $sched->id,
                            'date'            => $startAt->format('Y-m-d'),
                            'type'            => ($sched->type ?? '') === 'exam' ? 'academic' : 'live_class',
                            'title'           => $sched->title ?? 'Live Session',
                            'course_id'       => $sched->course_id ?? null,
                            'course_title'    => $courseTitle,
                            'course_title_kh' => $courseTitleKh,
                            'time'            => $startAt->format('h:i A'),
                            'status'          => $isUpcoming ? 'upcoming' : 'completed',
                            'href'            => '/student/calendar/live-class',
                            'meeting_link'    => $sched->meeting_link ?? null,
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Student Calendar teacher_schedules query failed', ['error' => $e->getMessage()]);
        }

        // 3. Deadlines in enrolled courses (status != 'closed')
        $deadlines = collect();
        $quizDeadlineMap = [];
        $assignmentDeadlineMap = [];
        try {
            if ($enrolledCourseIds->isNotEmpty() && $this->hasTableCached('deadlines')) {
                $dlQuery = Deadline::with(['course', 'teacher'])
                    ->whereIn('course_id', $enrolledCourseIds);

                if ($this->hasColumnCached('deadlines', 'status')) {
                    $dlQuery->where(function ($q) {
                        $q->whereNull('status')
                          ->orWhere('status', '!=', 'closed');
                    });
                }
                if ($this->hasColumnCached('deadlines', 'due_at')) {
                    $dlQuery->orderBy('due_at');
                }

                $deadlines = $dlQuery->get();

                foreach ($deadlines as $dl) {
                    if (($dl->linked_type ?? null) === 'quiz' && !empty($dl->linked_id)) {
                        $quizDeadlineMap[(int) $dl->linked_id] = $dl;
                    } elseif (($dl->linked_type ?? null) === 'assignment' && !empty($dl->linked_id)) {
                        $assignmentDeadlineMap[(int) $dl->linked_id] = $dl;
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Student Calendar deadlines query failed', ['error' => $e->getMessage()]);
        }

        // 4. Published Quizzes in enrolled courses + Student's QuizAttempts & AssignmentSubmissions
        $handledDeadlineIds = [];
        try {
            $publishedQuizzes = collect();
            if ($enrolledCourseIds->isNotEmpty() && $this->hasTableCached('quizzes')) {
                $quizWith = ['course'];
                if ($this->hasTableCached('modules')) {
                    $quizWith[] = 'module';
                }

                $quizQuery = Quiz::whereIn('course_id', $enrolledCourseIds)
                    ->with($quizWith);

                if ($this->hasColumnCached('quizzes', 'status')) {
                    $quizQuery->where('status', 'published');
                }
                if ($this->hasTableCached('questions')) {
                    $quizQuery->withCount('questions');
                }

                $publishedQuizzes = $quizQuery->latest()->get();
            }

            $attemptsByQuiz = collect();
            if ($this->hasTableCached('quiz_attempts')) {
                $attemptsByQuiz = QuizAttempt::where('user_id', $user->id)
                    ->get()
                    ->groupBy('quiz_id');
            }

            $submissionsByQuiz = collect();
            if ($this->hasColumnCached('assignment_submissions', 'quiz_id')) {
                $submissionsByQuiz = AssignmentSubmission::where('user_id', $user->id)
                    ->whereNotNull('quiz_id')
                    ->get()
                    ->keyBy('quiz_id');
            }

            foreach ($publishedQuizzes as $quiz) {
                $quizType = strtolower((string) ($quiz->type ?? 'practice'));

                if ($quizType === 'assignment') {
                    $linkedDl = $assignmentDeadlineMap[(int) $quiz->id] ?? $quizDeadlineMap[(int) $quiz->id] ?? null;
                    if ($linkedDl) {
                        $handledDeadlineIds[(int) $linkedDl->id] = true;
                    }

                    $dueAt = $this->localDateTime($linkedDl?->due_at);
                    $submission = $submissionsByQuiz->get($quiz->id);
                    $isSubmitted = $submission !== null;
                    $isOverdue = $dueAt ? ($dueAt->isPast() && !$isSubmitted) : false;

                    $assignmentsDue[] = [
                        'id'                 => 'quiz_assign_' . $quiz->id,
                        'quiz_id'            => (int) $quiz->id,
                        'course_id'          => (int) $quiz->course_id,
                        'course_title'       => $quiz->course?->title ?? 'Course',
                        'course_title_kh'    => ($quiz->course?->title_kh ?? null) ?: ($quiz->course?->title ?? 'វគ្គសិក្សា'),
                        'title'              => $quiz->title,
                        'due_at'             => $dueAt ? $dueAt->toIso8601String() : null,
                        'date_key'           => $dueAt ? $dueAt->format('Y-m-d') : null,
                        'due_label'          => $dueAt ? $this->formatDeadlineDiff($dueAt, $now) : null,
                        'due_date_formatted' => $dueAt ? $dueAt->format('M j, Y · h:i A') : null,
                        'is_overdue'         => $isOverdue,
                        'grace_days'         => $linkedDl?->grace_days,
                        'penalty_percent'    => $linkedDl?->penalty_percent,
                        'message_kh'         => $linkedDl?->message_kh,
                        'message_en'         => $linkedDl?->message_en,
                        'submission_status'  => $submission ? ($submission->status ?: 'submitted') : ($isOverdue ? 'overdue' : 'pending'),
                        'submitted_score'    => $submission && $submission->score !== null ? (float) $submission->score : null,
                        'action_href'        => '/student/assignments',
                    ];

                    if ($dueAt) {
                        $calendarEvents[] = [
                            'id'              => 'assign_q_' . $quiz->id,
                            'date'            => $dueAt->format('Y-m-d'),
                            'type'            => 'assignment',
                            'title'           => $quiz->title,
                            'course_id'       => $quiz->course_id,
                            'course_title'    => $quiz->course?->title,
                            'course_title_kh' => ($quiz->course?->title_kh ?? null) ?: $quiz->course?->title,
                            'time'            => $dueAt->format('h:i A'),
                            'status'          => $isSubmitted ? 'completed' : 'upcoming',
                            'href'            => '/student/assignments',
                        ];
                    }

                    continue;
                }

                // Standard Quiz (pre_test, practice, post_test, coding, etc.)
                $linkedDl = $quizDeadlineMap[(int) $quiz->id] ?? null;
                if ($linkedDl) {
                    $handledDeadlineIds[(int) $linkedDl->id] = true;
                }

                $dueAt = $this->localDateTime($linkedDl?->due_at);
                $quizAttempts = $attemptsByQuiz->get($quiz->id, collect());
                $attemptsCount = $quizAttempts->count();
                $bestScore = $quizAttempts->whereNotNull('score')->isNotEmpty() ? (float) $quizAttempts->max('score') : null;
                $hasPassed = $quizAttempts->contains(fn ($a) => (bool) ($a->passed ?? false));

                $attemptStatus = $hasPassed
                    ? 'passed'
                    : ($attemptsCount > 0 ? 'attempted' : 'not_started');

                $isPostTest = in_array($quizType, ['post_test', 'post-test', 'final'], true);

                $upcomingQuizzes[] = [
                    'id'                 => (int) $quiz->id,
                    'title'              => $quiz->title,
                    'type'               => $quiz->type ?: 'practice',
                    'is_post_test'       => $isPostTest,
                    'course_id'          => (int) $quiz->course_id,
                    'course_title'       => $quiz->course?->title ?? 'Course',
                    'course_title_kh'    => ($quiz->course?->title_kh ?? null) ?: ($quiz->course?->title ?? 'វគ្គសិក្សា'),
                    'module_title'       => $quiz->module?->title,
                    'questions_count'    => (int) ($quiz->questions_count ?? 0),
                    'time_limit_minutes' => $quiz->time_limit_minutes,
                    'passing_score'      => $quiz->passing_score !== null ? (float) $quiz->passing_score : null,
                    'max_attempts'       => $quiz->max_attempts,
                    'attempts_count'     => $attemptsCount,
                    'best_score'         => $bestScore,
                    'passed'             => $hasPassed,
                    'attempt_status'     => $attemptStatus,
                    'due_at'             => $dueAt ? $dueAt->toIso8601String() : null,
                    'date_key'           => $dueAt ? $dueAt->format('Y-m-d') : null,
                    'due_label'          => $dueAt ? $this->formatDeadlineDiff($dueAt, $now) : null,
                    'due_date_formatted' => $dueAt ? $dueAt->format('M j, Y · h:i A') : null,
                    'start_href'         => "/student/quiz/{$quiz->id}",
                ];

                $opensAt = $this->localDateTime($quiz->opens_at);
                if ($opensAt && $opensAt->isFuture()) {
                    $calendarEvents[] = [
                        'id'              => 'quiz_opens_' . $quiz->id,
                        'date'            => $opensAt->format('Y-m-d'),
                        'type'            => 'quiz',
                        'title'           => $quiz->title,
                        'course_id'       => $quiz->course_id,
                        'course_title'    => $quiz->course?->title,
                        'course_title_kh' => ($quiz->course?->title_kh ?? null) ?: $quiz->course?->title,
                        'time'            => $opensAt->format('h:i A'),
                        'status'          => 'upcoming',
                        'href'            => "/student/quiz/{$quiz->id}",
                    ];
                }

                if ($dueAt) {
                    $calendarEvents[] = [
                        'id'              => 'quiz_' . $quiz->id,
                        'date'            => $dueAt->format('Y-m-d'),
                        'type'            => 'quiz',
                        'title'           => $quiz->title,
                        'course_id'       => $quiz->course_id,
                        'course_title'    => $quiz->course?->title,
                        'course_title_kh' => ($quiz->course?->title_kh ?? null) ?: $quiz->course?->title,
                        'time'            => $dueAt->format('h:i A'),
                        'status'          => $hasPassed ? 'completed' : 'upcoming',
                        'href'            => "/student/quiz/{$quiz->id}",
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Student Calendar quizzes query failed', ['error' => $e->getMessage()]);
        }

        // Remaining Deadlines not already attached to a published quiz above
        try {
            foreach ($deadlines as $dl) {
                if (isset($handledDeadlineIds[(int) $dl->id])) {
                    continue;
                }

                $dueAt = $this->localDateTime($dl->due_at ?? null);
                $dlType = strtolower((string) (($dl->linked_type ?? null) ?: ($dl->deadline_type ?? null) ?: 'assignment'));

                if ($dlType === 'quiz') {
                    $upcomingQuizzes[] = [
                        'id'                 => 'dl_' . $dl->id,
                        'title'              => $dl->title,
                        'type'               => 'quiz_deadline',
                        'is_post_test'       => false,
                        'course_id'          => (int) $dl->course_id,
                        'course_title'       => $dl->course?->title ?? 'Course',
                        'course_title_kh'    => ($dl->course?->title_kh ?? null) ?: ($dl->course?->title ?? 'វគ្គសិក្សា'),
                        'module_title'       => null,
                        'questions_count'    => 0,
                        'time_limit_minutes' => null,
                        'passing_score'      => null,
                        'max_attempts'       => null,
                        'attempts_count'     => 0,
                        'best_score'         => null,
                        'passed'             => false,
                        'attempt_status'     => 'not_started',
                        'due_at'             => $dueAt ? $dueAt->toIso8601String() : null,
                        'date_key'           => $dueAt ? $dueAt->format('Y-m-d') : null,
                        'due_label'          => $dueAt ? $this->formatDeadlineDiff($dueAt, $now) : null,
                        'due_date_formatted' => $dueAt ? $dueAt->format('M j, Y · h:i A') : null,
                        'start_href'         => '/student/quizzes/practice',
                    ];

                    if ($dueAt) {
                        $calendarEvents[] = [
                            'id'              => 'dl_quiz_' . $dl->id,
                            'date'            => $dueAt->format('Y-m-d'),
                            'type'            => 'quiz',
                            'title'           => $dl->title,
                            'course_id'       => $dl->course_id,
                            'course_title'    => $dl->course?->title,
                            'course_title_kh' => ($dl->course?->title_kh ?? null) ?: $dl->course?->title,
                            'time'            => $dueAt->format('h:i A'),
                            'status'          => $dueAt->isPast() ? 'completed' : 'upcoming',
                            'href'            => '/student/quizzes/practice',
                        ];
                    }
                } else {
                    $isOverdue = $dueAt ? $dueAt->isPast() : false;

                    $assignmentsDue[] = [
                        'id'                 => 'dl_' . $dl->id,
                        'quiz_id'            => !empty($dl->linked_id) ? (int) $dl->linked_id : null,
                        'course_id'          => (int) $dl->course_id,
                        'course_title'       => $dl->course?->title ?? 'Course',
                        'course_title_kh'    => ($dl->course?->title_kh ?? null) ?: ($dl->course?->title ?? 'វគ្គសិក្សា'),
                        'title'              => $dl->title,
                        'due_at'             => $dueAt ? $dueAt->toIso8601String() : null,
                        'date_key'           => $dueAt ? $dueAt->format('Y-m-d') : null,
                        'due_label'          => $dueAt ? $this->formatDeadlineDiff($dueAt, $now) : null,
                        'due_date_formatted' => $dueAt ? $dueAt->format('M j, Y · h:i A') : null,
                        'is_overdue'         => $isOverdue,
                        'grace_days'         => $dl->grace_days ?? null,
                        'penalty_percent'    => $dl->penalty_percent ?? null,
                        'message_kh'         => $dl->message_kh ?? null,
                        'message_en'         => $dl->message_en ?? null,
                        'submission_status'  => $isOverdue ? 'overdue' : 'pending',
                        'submitted_score'    => null,
                        'action_href'        => $dlType === 'payment' ? '/student/payments' : '/student/assignments',
                    ];

                    if ($dueAt) {
                        $calendarEvents[] = [
                            'id'              => 'dl_assign_' . $dl->id,
                            'date'            => $dueAt->format('Y-m-d'),
                            'type'            => 'assignment',
                            'title'           => $dl->title,
                            'course_id'       => $dl->course_id,
                            'course_title'    => $dl->course?->title,
                            'course_title_kh' => ($dl->course?->title_kh ?? null) ?: $dl->course?->title,
                            'time'            => $dueAt->format('h:i A'),
                            'status'          => $isOverdue ? 'overdue' : 'upcoming',
                            'href'            => $dlType === 'payment' ? '/student/payments' : '/student/assignments',
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Student Calendar remaining deadlines processing failed', ['error' => $e->getMessage()]);
        }

        // 5. Academic Events from real `academic_years` and `semesters` tables
        $academicEvents = $this->buildAcademicEvents($calendarEvents, $now);

        return [
            'enrolledCourses' => $enrolledCourses,
            'liveSchedules'   => $liveSchedules,
            'upcomingQuizzes' => $upcomingQuizzes,
            'assignmentsDue'  => $assignmentsDue,
            'academicEvents'  => $academicEvents,
            'calendarEvents'  => $calendarEvents,
        ];
    }

    /**
     * Build real academic milestone events from `AcademicYear` and `Semester` records.
     *
     * @param array<int, array<string, mixed>> &$calendarEvents
     * @param Carbon $now
     * @return array<int, array<string, mixed>>
     */
    protected function buildAcademicEvents(array &$calendarEvents, Carbon $now): array
    {
        $events = [];

        try {
            if ($this->hasTableCached('academic_years')) {
                $ayQuery = AcademicYear::query();
                if ($this->hasColumnCached('academic_years', 'is_active')) {
                    $ayQuery->orderByDesc('is_active');
                }
                if ($this->hasColumnCached('academic_years', 'start_date')) {
                    $ayQuery->orderByDesc('start_date');
                }
                $academicYears = $ayQuery->get();

                foreach ($academicYears as $ay) {
                    if (empty($ay->start_date) && empty($ay->end_date)) {
                        continue;
                    }
                    $start = $this->safeParseDate($ay->start_date ?? null);
                    $end = $this->safeParseDate($ay->end_date ?? null);
                    $dateRange = $start && $end
                        ? $start->format('M j, Y') . ' – ' . $end->format('M j, Y')
                        : ($start ? $start->format('M j, Y') : ($end ? $end->format('M j, Y') : trim((string) ($ay->start_date ?: $ay->end_date ?: '—'))));

                    $events[] = [
                        'id'             => 'ay_' . $ay->id,
                        'title'          => 'Academic Year ' . $ay->name,
                        'title_kh'       => 'ឆ្នាំសិក្សា ' . $ay->name,
                        'type'           => 'Academic Year',
                        'type_kh'        => 'ឆ្នាំសិក្សា',
                        'category'       => 'term',
                        'date'           => $dateRange,
                        'date_key'       => $start ? $start->format('Y-m-d') : ($end ? $end->format('Y-m-d') : null),
                        'location'       => 'Saint Paul Institute',
                        'location_kh'    => 'វិទ្យាស្ថាន សន្តប៉ូល',
                        'status'         => !empty($ay->is_active) ? 'Active' : (($ay->status ?? null) ?: 'Scheduled'),
                        'description'    => 'Official academic year calendar period (' . (($ay->code ?? null) ?: $ay->name) . ').',
                        'description_kh' => 'កាលបរិច្ឆេទឆ្នាំសិក្សាផ្លូវការ (' . (($ay->code ?? null) ?: $ay->name) . ')។',
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Student Calendar academic_years query failed', ['error' => $e->getMessage()]);
        }

        try {
            if ($this->hasTableCached('semesters')) {
                $semQuery = Semester::query();
                if ($this->hasTableCached('academic_years')) {
                    $semQuery->with('academicYear');
                }
                if ($this->hasColumnCached('semesters', 'is_active')) {
                    $semQuery->orderByDesc('is_active');
                }
                if ($this->hasColumnCached('semesters', 'start_date')) {
                    $semQuery->orderBy('start_date');
                }
                $semesters = $semQuery->get();

                foreach ($semesters as $sem) {
                    $yearLabel = $sem->academicYear?->name ?: ($sem->parent_year ?: '');
                    $semTitle = trim(($sem->name ?? 'Semester') . ($yearLabel ? " ({$yearLabel})" : ''));

                    if (!empty($sem->start_date) || !empty($sem->end_date)) {
                        $sDate = $this->safeParseDate($sem->start_date ?? null);
                        $eDate = $this->safeParseDate($sem->end_date ?? null);
                        $range = $sDate && $eDate
                            ? $sDate->format('M j, Y') . ' – ' . $eDate->format('M j, Y')
                            : ($sDate ? $sDate->format('M j, Y') : ($eDate ? $eDate->format('M j, Y') : trim((string) ($sem->start_date ?: $sem->end_date ?: '—'))));

                        $events[] = [
                            'id'             => 'sem_term_' . $sem->id,
                            'title'          => $semTitle . ' — Term Period',
                            'title_kh'       => $semTitle . ' — រយៈពេលឆមាសសិក្សា',
                            'type'           => 'Semester',
                            'type_kh'        => 'ឆមាសសិក្សា',
                            'category'       => 'term',
                            'date'           => $range,
                            'date_key'       => $sDate ? $sDate->format('Y-m-d') : null,
                            'location'       => 'All Faculties',
                            'location_kh'    => 'គ្រប់មហាវិទ្យាល័យ',
                            'status'         => !empty($sem->is_active) ? 'Active' : (($sem->status ?? null) ?: 'Scheduled'),
                            'description'    => 'Official semester instruction window for ' . $semTitle . '.',
                            'description_kh' => 'រយៈពេលសិក្សាផ្លូវការសម្រាប់ ' . $semTitle . '។',
                        ];

                        if ($sDate) {
                            $calendarEvents[] = [
                                'id'           => 'acad_sem_' . $sem->id,
                                'date'         => $sDate->format('Y-m-d'),
                                'type'         => 'academic',
                                'title'        => $semTitle . ' Starts',
                                'course_id'    => null,
                                'course_title' => $semTitle,
                                'time'         => 'All Day',
                                'status'       => $sDate->isPast() ? 'completed' : 'upcoming',
                                'href'         => '/student/calendar/academic-events',
                            ];
                        }
                    }

                    if (!empty($sem->enrollment_open) || !empty($sem->enrollment_close)) {
                        $openDate = $this->safeParseDate($sem->enrollment_open ?? null);
                        $closeDate = $this->safeParseDate($sem->enrollment_close ?? null);
                        $range = $openDate && $closeDate
                            ? $openDate->format('M j, Y') . ' – ' . $closeDate->format('M j, Y')
                            : ($openDate ? 'Opens ' . $openDate->format('M j, Y') : ($closeDate ? 'Closes ' . $closeDate->format('M j, Y') : trim((string) ($sem->enrollment_open ?: $sem->enrollment_close ?: '—'))));

                        $events[] = [
                            'id'             => 'sem_enroll_' . $sem->id,
                            'title'          => $semTitle . ' — Course Enrollment Window',
                            'title_kh'       => $semTitle . ' — រយៈពេលចុះឈ្មោះចូលរៀន',
                            'type'           => 'Enrollment',
                            'type_kh'        => 'ការចុះឈ្មោះ',
                            'category'       => 'enrollment',
                            'date'           => $range,
                            'date_key'       => ($closeDate ?? $openDate)?->format('Y-m-d'),
                            'location'       => 'Online Portal',
                            'location_kh'    => 'ប្រព័ន្ធអនឡាញ E-LMS',
                            'status'         => ($closeDate && $closeDate->isPast()) ? 'Closed' : 'Open',
                            'description'    => 'Course registration and enrollment period for ' . $semTitle . '.',
                            'description_kh' => 'កាលបរិច្ឆេទចុះឈ្មោះជ្រើសរើសមុខវិជ្ជាសម្រាប់ ' . $semTitle . '។',
                        ];

                        if ($closeDate) {
                            $calendarEvents[] = [
                                'id'           => 'acad_enroll_' . $sem->id,
                                'date'         => $closeDate->format('Y-m-d'),
                                'type'         => 'academic',
                                'title'        => 'Enrollment Closes (' . $sem->name . ')',
                                'course_id'    => null,
                                'course_title' => $semTitle,
                                'time'         => 'All Day',
                                'status'       => $closeDate->isPast() ? 'completed' : 'upcoming',
                                'href'         => '/student/calendar/academic-events',
                            ];
                        }
                    }

                    // midterm_exam & final_exam are VARCHAR string columns — may contain free text or date ranges
                    if (!empty($sem->midterm_exam)) {
                        $midRaw = trim((string) $sem->midterm_exam);
                        $midDate = $this->safeParseDate($midRaw);
                        $events[] = [
                            'id'             => 'sem_mid_' . $sem->id,
                            'title'          => $semTitle . ' — Midterm Examination',
                            'title_kh'       => $semTitle . ' — ការប្រឡងពាក់កណ្តាលឆមាស (Midterm)',
                            'type'           => 'Exam',
                            'type_kh'        => 'ការប្រឡង',
                            'category'       => 'exam',
                            'date'           => $midDate ? $midDate->format('M j, Y') : $midRaw,
                            'date_key'       => $midDate ? $midDate->format('Y-m-d') : null,
                            'location'       => 'Faculty Departments',
                            'location_kh'    => 'តាមដេប៉ាតឺម៉ង់ជំនាញ',
                            'status'         => $midDate ? ($midDate->isPast() ? 'Completed' : 'Upcoming') : 'Scheduled',
                            'description'    => 'Official midterm assessment date for ' . $semTitle . '.',
                            'description_kh' => 'កាលបរិច្ឆេទប្រឡងពាក់កណ្តាលឆមាសសម្រាប់ ' . $semTitle . '។',
                        ];

                        if ($midDate) {
                            $calendarEvents[] = [
                                'id'           => 'acad_mid_' . $sem->id,
                                'date'         => $midDate->format('Y-m-d'),
                                'type'         => 'academic',
                                'title'        => 'Midterm Exam (' . $sem->name . ')',
                                'course_id'    => null,
                                'course_title' => $semTitle,
                                'time'         => 'Exam Day',
                                'status'       => $midDate->isPast() ? 'completed' : 'upcoming',
                                'href'         => '/student/calendar/academic-events',
                            ];
                        }
                    }

                    if (!empty($sem->final_exam)) {
                        $finalRaw = trim((string) $sem->final_exam);
                        $finalDate = $this->safeParseDate($finalRaw);
                        $events[] = [
                            'id'             => 'sem_final_' . $sem->id,
                            'title'          => $semTitle . ' — Final Examination',
                            'title_kh'       => $semTitle . ' — ការប្រឡងបញ្ចប់ឆមាស (Final)',
                            'type'           => 'Exam',
                            'type_kh'        => 'ការប្រឡងផ្តាច់ព្រ័ត្រ',
                            'category'       => 'exam',
                            'date'           => $finalDate ? $finalDate->format('M j, Y') : $finalRaw,
                            'date_key'       => $finalDate ? $finalDate->format('Y-m-d') : null,
                            'location'       => 'Examination Halls',
                            'location_kh'    => 'មណ្ឌលប្រឡងវិទ្យាស្ថាន',
                            'status'         => $finalDate ? ($finalDate->isPast() ? 'Completed' : 'Upcoming') : 'Scheduled',
                            'description'    => 'Official end-of-semester final examination date for ' . $semTitle . '.',
                            'description_kh' => 'កាលបរិច្ឆេទប្រឡងបញ្ចប់ឆមាសសម្រាប់ ' . $semTitle . '។',
                        ];

                        if ($finalDate) {
                            $calendarEvents[] = [
                                'id'           => 'acad_final_' . $sem->id,
                                'date'         => $finalDate->format('Y-m-d'),
                                'type'         => 'academic',
                                'title'        => 'Final Exam (' . $sem->name . ')',
                                'course_id'    => null,
                                'course_title' => $semTitle,
                                'time'         => 'Exam Day',
                                'status'       => $finalDate->isPast() ? 'completed' : 'upcoming',
                                'href'         => '/student/calendar/academic-events',
                            ];
                        }
                    }

                    if (!empty($sem->payment_due)) {
                        $payRaw = trim((string) $sem->payment_due);
                        $payDate = $this->safeParseDate($payRaw);
                        $lateFeeText = '';
                        if (!empty($sem->late_fee)) {
                            if (is_numeric($sem->late_fee) && (float) $sem->late_fee > 0) {
                                $lateFeeText = ' (Late fee: $' . number_format((float) $sem->late_fee, 2) . ')';
                            } elseif (is_string($sem->late_fee) && trim($sem->late_fee) !== '') {
                                $lateFeeText = ' (Late fee: ' . trim($sem->late_fee) . ')';
                            }
                        }

                        $events[] = [
                            'id'             => 'sem_pay_' . $sem->id,
                            'title'          => $semTitle . ' — Tuition Payment Deadline',
                            'title_kh'       => $semTitle . ' — ថ្ងៃផុតកំណត់បង់ថ្លៃសិក្សា',
                            'type'           => 'Payment Due',
                            'type_kh'        => 'កាលកំណត់បង់ប្រាក់',
                            'category'       => 'payment',
                            'date'           => $payDate ? $payDate->format('M j, Y') : $payRaw,
                            'date_key'       => $payDate ? $payDate->format('Y-m-d') : null,
                            'location'       => 'Finance / ABA KHQR',
                            'location_kh'    => 'ការិយាល័យហិរញ្ញវត្ថុ / ABA KHQR',
                            'status'         => $payDate ? ($payDate->isPast() ? 'Past Due' : 'Upcoming') : 'Scheduled',
                            'description'    => 'Semester tuition fee payment due date for ' . $semTitle . $lateFeeText . '.',
                            'description_kh' => 'ថ្ងៃផុតកំណត់បង់ថ្លៃសិក្សាសម្រាប់ ' . $semTitle . $lateFeeText . '។',
                        ];

                        if ($payDate) {
                            $calendarEvents[] = [
                                'id'           => 'acad_pay_' . $sem->id,
                                'date'         => $payDate->format('Y-m-d'),
                                'type'         => 'academic',
                                'title'        => 'Payment Due (' . $sem->name . ')',
                                'course_id'    => null,
                                'course_title' => $semTitle,
                                'time'         => 'Due Date',
                                'status'       => $payDate->isPast() ? 'completed' : 'upcoming',
                                'href'         => '/student/payments',
                            ];
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Student Calendar semesters query failed', ['error' => $e->getMessage()]);
        }

        return $events;
    }

    /**
     * Safely parse a date/datetime value into Carbon, returning null on invalid or free-text values.
     */
    protected function safeParseDate(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof Carbon) {
            return $value->copy();
        }
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value);
        }

        $str = trim((string) $value);
        if ($str === '' || $str === '-' || $str === '—') {
            return null;
        }

        try {
            return Carbon::parse($str);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * A stored UTC deadline or class time, in Cambodia time. Date-only academic values use safeParseDate().
     */
    protected function localDateTime(mixed $value): ?Carbon
    {
        return LocalTime::fromUtc($this->safeParseDate($value));
    }

    /**
     * Human-friendly countdown / overdue text from a Carbon due date.
     */
    protected function formatDeadlineDiff(Carbon $dueAt, Carbon $now): string
    {
        if ($dueAt->greaterThanOrEqualTo($now)) {
            $days = (int) $now->diffInDays($dueAt);
            if ($days >= 1) {
                return 'Due in ' . $days . ($days === 1 ? ' day' : ' days');
            }
            $hours = (int) $now->diffInHours($dueAt);
            if ($hours >= 1) {
                return $hours . 'h left';
            }
            $mins = max(1, (int) $now->diffInMinutes($dueAt));
            return $mins . 'm left';
        }

        $lateDays = (int) $dueAt->diffInDays($now);
        if ($lateDays >= 1) {
            return $lateDays . ($lateDays === 1 ? ' day overdue' : ' days overdue');
        }
        $lateHours = max(1, (int) $dueAt->diffInHours($now));
        return $lateHours . 'h overdue';
    }
}
