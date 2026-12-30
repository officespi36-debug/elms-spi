<?php

namespace App\Services;

use App\Models\AcademicRecord;
use App\Models\AssignmentSubmission;
use App\Models\AttendanceRecord;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseGradeRule;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use App\Models\QuizSitting;
use App\Models\User;
use App\Support\TeacherNames;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * How students stand in their courses: lessons, quizzes, assignments, attendance and certificate.
 *
 * The student's results page, the teacher's report and the printed sheet all read it, so they agree.
 * The average counts each quiz once with its best score and each graded assignment once. Work that is
 * not done or not marked yet counts nowhere. A course with a grade rule uses the teacher's weights instead.
 */
class CourseResultService
{
    /** Without activity for this long, or with an average below the pass mark, a student may need help. */
    public const QUIET_DAYS = 14;

    public const LOW_AVERAGE = 50;

    public function __construct(private CourseProgressService $progress, private StudyTermService $terms) {}

    /**
     * The courses of one student; with $only, no others than these.
     *
     * @param  list<int>|null  $only
     * @return list<array<string, mixed>>
     */
    public function forStudent(User $student, ?int $teacherId = null, ?int $courseId = null, bool $items = false, ?array $only = null): array
    {
        $courses = Course::whereIn('id', StudentRecords::enrollments($student)->pluck('course_id')->unique()->sort()->values())
            ->when($teacherId, fn ($q) => $q->where('teacher_id', $teacherId))->when($courseId, fn ($q) => $q->whereKey($courseId))
            ->pluck('id')->when($only !== null, fn ($ids) => $ids->intersect($only)->values());

        return $this->rows($courses, $student, $items)->sortBy('course')->values()->all();
    }

    /** The students of one course. @return list<array<string, mixed>> */
    public function forCourse(Course $course): array
    {
        return $this->rows(collect([$course->id]))->sortBy('student')->values()->all();
    }

    /** The students of several courses, each with their work. @param Collection<int, int> $courseIds @return list<array<string, mixed>> */
    public function forCourses(Collection $courseIds): array
    {
        return $this->rows($courseIds, null, true)->sortBy('student')->values()->all();
    }

    /** @param Collection<int, int> $courseIds */
    private function rows(Collection $courseIds, ?User $student = null, bool $items = false): Collection
    {
        $enrollments = ($student
            ? StudentRecords::enrollments($student)->whereIn('course_id', $courseIds)->each->setRelation('student', $student)
            : Enrollment::whereIn('course_id', $courseIds)->whereIn('status', ['active', 'completed'])
                ->with('student:id,name,name_kh,student_code,major_id')->oldest('id')->get())
            ->filter(fn ($e) => $e->student !== null)->unique(fn ($e) => "{$e->course_id}:{$e->student_id}");
        if ($enrollments->isEmpty()) {
            return collect();
        }
        $students = $enrollments->pluck('student_id')->unique()->values();
        $courses = Course::whereIn('id', $courseIds)->with(['modules.lessons', 'lessons'])->get()->keyBy('id');
        TeacherNames::on($courses);
        $lessons = $courses->map(fn ($course) => $this->progress->lessonsForCourse($course)->pluck('id'));

        $progress = LessonProgress::whereIn('user_id', $students)->whereIn('lesson_id', $lessons->flatten()->unique())
            ->get(['user_id', 'lesson_id', 'completed_at', 'updated_at'])->groupBy('user_id');

        QuizSittingService::ready();
        CourseGradeRule::ready();
        $rules = CourseGradeRule::whereIn('course_id', $courseIds)->get()->keyBy('course_id');
        $work = Quiz::whereIn('course_id', $courseIds)->where('title', '!=', 'General Question Bank Vault')->orderBy('id')
            ->withExists('questions')->get(['id', 'course_id', 'title', 'type', 'status', 'passing_score'])->keyBy('id');
        $quizIds = $work->where('type', '!=', 'assignment')->keys();
        $assignmentIds = $work->where('type', 'assignment')->keys();
        if ($student) {
            app(QuizSittingService::class)->ofStudent($student);
            $attempts = StudentRecords::attempts($student)->whereIn('quiz_id', $quizIds)->groupBy('user_id');
            $submissions = StudentRecords::submissions($student)->whereIn('quiz_id', $assignmentIds)->groupBy('user_id');
        } else {
            app(QuizSittingService::class)->closeExpired(QuizSitting::whereIn('quiz_id', $work->keys())->whereIn('user_id', $students));
            $attempts = QuizAttempt::whereIn('user_id', $students)->whereIn('quiz_id', $quizIds)
                ->whereNotNull('submitted_at')->get(['id', 'user_id', 'quiz_id', 'score', 'passed', 'feedback', 'submitted_at'])->groupBy('user_id');
            $submissions = AssignmentSubmission::whereIn('user_id', $students)->whereIn('quiz_id', $assignmentIds)
                ->get(['id', 'user_id', 'quiz_id', 'score', 'status', 'feedback', 'submitted_at', 'graded_at', 'updated_at'])->groupBy('user_id');
        }

        $attendance = AttendanceRecord::whereIn('student_id', $students)
            ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.session_id')
            ->whereIn('attendance_sessions.course_id', $courseIds)
            ->selectRaw('attendance_sessions.course_id, attendance_records.student_id, attendance_records.status, count(*) as total')
            ->groupBy('attendance_sessions.course_id', 'attendance_records.student_id', 'attendance_records.status')->get()
            ->groupBy(fn ($r) => "{$r->course_id}:{$r->student_id}");
        $certificates = Certificate::where('status', 'valid')->whereIn('course_id', $courseIds)->whereIn('student_id', $students)
            ->latest('id')->get(['student_id', 'course_id', 'certificate_number', 'verification_code'])->keyBy(fn ($c) => "{$c->course_id}:{$c->student_id}");

        return $enrollments->map(function (Enrollment $enrollment) use ($courses, $lessons, $progress, $work, $attempts, $submissions, $attendance, $certificates, $rules, $items) {
            $key = "{$enrollment->course_id}:{$enrollment->student_id}";
            $course = $courses[$enrollment->course_id];
            $seen = $progress->get($enrollment->student_id, collect())->whereIn('lesson_id', $lessons[$course->id]);
            $total = $lessons[$course->id]->count();
            $done = $seen->whereNotNull('completed_at')->count();
            $finished = $total > 0 && $done >= $total;

            $tries = $attempts->get($enrollment->student_id, collect())->groupBy('quiz_id');
            $sent = $submissions->get($enrollment->student_id, collect())->keyBy('quiz_id');
            // Not asked of anyone: a quiz without questions. Not asked of this student: assignments of another major.
            $asked = fn (Quiz $quiz) => $quiz->type === 'assignment'
                ? ! $enrollment->student->major_id || (int) $enrollment->student->major_id === (int) $course->major_id
                : (bool) $quiz->questions_exists;
            $list = $work->where('course_id', $course->id)->map(fn (Quiz $quiz) => $this->item($quiz, $tries->get($quiz->id), $sent->get($quiz->id), $asked($quiz)))
                // Work that cannot be opened stays only when the student has already done it.
                ->filter(fn ($row) => $row['open'] || $row['state'] !== 'todo')->values();
            $scored = $list->whereNotNull('score');
            $quizzes = $list->where('kind', '!=', 'assignment');
            $assignments = $list->where('kind', 'assignment');
            $latest = collect([$seen->max('updated_at'), $list->max('at')])->filter()->map(fn ($at) => Carbon::parse($at))->max();
            $certificate = $certificates->get($key);
            $counts = $attendance->get($key, collect())->pluck('total', 'status');
            $came = AttendanceRecord::summary($counts);
            $kinds = ['quizzes' => $quizzes->where('kind', '!=', 'post_test'), 'exams' => $quizzes->where('kind', 'post_test'), 'assignments' => $assignments];
            $result = $rules->get($course->id)?->result(
                array_map(fn ($rows) => $this->average($rows->whereNotNull('score')), $kinds) + ['attendance' => $came['rate']],
                array_map(fn ($rows) => $rows->whereNull('score')->count(), $kinds),
            );
            $average = $result ? $result['average'] : $this->average($scored);

            return [
                'course_id' => $course->id,
                'course' => $course->title,
                'course_km' => $course->title_kh,
                'code' => $course->code,
                'term' => $this->terms->of($enrollment, $course),
                'teacher' => $course->teacher?->name,
                'teacher_km' => $course->teacher?->name_kh,
                'student_id' => $enrollment->student_id,
                'student' => $enrollment->student->name,
                'student_km' => $enrollment->student->name_kh,
                'student_code' => $enrollment->student->student_code,
                'finished' => $finished,
                'lessons' => ['done' => $done, 'total' => $total, 'percent' => $finished ? 100 : ($total ? min(99, (int) round($done / $total * 100)) : 0)],
                'quizzes' => ['done' => $quizzes->where('state', '!=', 'todo')->count(), 'total' => $quizzes->count(), 'average' => $this->average($quizzes->whereNotNull('score'))],
                'assignments' => ['done' => $assignments->whereNotIn('state', ['todo', 'returned'])->count(), 'total' => $assignments->count(), 'average' => $this->average($assignments->whereNotNull('score'))],
                'waiting' => $list->where('state', 'waiting')->count(),
                'average' => $average,
                'result' => $result,
                'attendance' => $came,
                'certificate' => $certificate ? ['number' => $certificate->certificate_number, 'code' => $certificate->verification_code] : null,
                'last_active' => $latest?->toIso8601String(),
                'needs_help' => ! $finished && (($average !== null && $average < ($result['pass_mark'] ?? self::LOW_AVERAGE))
                    || ($latest ?? $enrollment->created_at)?->lt(now()->subDays(self::QUIET_DAYS)) === true),
            ] + ($items ? ['items' => $list->map(fn ($row) => array_diff_key($row, ['open' => 1]))->all()] : []);
        })->values();
    }

    private function item(Quiz $quiz, ?Collection $tries, ?AssignmentSubmission $sent, bool $asked = true): array
    {
        $row = ['id' => $quiz->id, 'title' => $quiz->title, 'kind' => $quiz->type, 'pass' => (int) round((float) ($quiz->passing_score ?? 50)), 'open' => $asked && ($quiz->status === null || $quiz->status === 'published')];
        if ($quiz->type === 'assignment') {
            // Work sent back for correction has no mark, whatever it had before.
            $score = $sent?->score === null || in_array($sent->status, ['draft', 'returned'], true) ? null : (float) $sent->score;

            return $row + [
                'score' => $score,
                'state' => match (true) {
                    $score !== null => 'scored',
                    ! $sent || $sent->status === 'draft' => 'todo',
                    $sent->status === 'returned' => 'returned',
                    default => 'waiting',
                },
                'at' => ($sent?->graded_at ?? $sent?->submitted_at)?->toIso8601String(),
                'feedback' => $score === null ? null : $sent->feedback,
            ];
        }
        $best = $tries?->whereNotNull('score')->sortByDesc(fn ($a) => (float) $a->score)->first();

        return $row + [
            'score' => $best ? (float) $best->score : null,
            'state' => $best ? 'scored' : ($tries ? 'waiting' : 'todo'),
            'at' => ($best ?? $tries?->last())?->submitted_at?->toIso8601String(),
            'feedback' => $best?->feedback,
        ];
    }

    /** The published work of a course as a newcomer finds it. @return Collection<int, array<string, mixed>> */
    public function openWork(Course $course): Collection
    {
        return Quiz::where('course_id', $course->id)->where('title', '!=', 'General Question Bank Vault')->orderBy('id')
            ->get(['id', 'course_id', 'title', 'type', 'status', 'passing_score'])
            ->map(fn (Quiz $quiz) => $this->item($quiz, null, null))->where('open', true)->values();
    }

    private function average(Collection $scored): ?int
    {
        return $scored->isEmpty() ? null : (int) round((float) $scored->avg('score'));
    }

    /** How many students finished each module. @return list<array{id: int, title: string, lessons: int, finished: int}> */
    public function modules(Course $course): array
    {
        $course->loadMissing('modules.lessons:id,module_id');
        $students = Enrollment::where('course_id', $course->id)->whereIn('status', ['active', 'completed'])->pluck('student_id')->unique();
        $done = LessonProgress::whereIn('user_id', $students)->whereNotNull('completed_at')
            ->whereIn('lesson_id', $course->modules->flatMap->lessons->pluck('id'))->get(['user_id', 'lesson_id'])->groupBy('user_id');

        return $course->modules->sortBy('order')->map(function ($module) use ($done) {
            $lessons = $module->lessons->pluck('id');

            return [
                'id' => $module->id,
                'title' => $module->title,
                'title_km' => $module->kh_title,
                'lessons' => $lessons->count(),
                'finished' => $lessons->isEmpty() ? 0 : $done->filter(fn ($rows) => $rows->whereIn('lesson_id', $lessons)->unique('lesson_id')->count() === $lessons->count())->count(),
            ];
        })->values()->all();
    }

    /** The questions students get wrong most often. @return list<array<string, mixed>> */
    public function hardQuestions(Course $course): array
    {
        QuizSittingService::ready();
        $questions = Question::whereIn('quiz_id', QuizSittingService::quizzes()->where('course_id', $course->id)->select('id'))
            ->where('type', '!=', 'essay')->with('quiz:id,title')->get(['id', 'quiz_id', 'question'])->keyBy('id');

        return QuizAttemptAnswer::whereIn('question_id', $questions->keys())
            ->selectRaw('question_id, count(*) as answered, sum(case when is_correct then 1 else 0 end) as correct')->groupBy('question_id')->get()
            ->filter(fn ($row) => (int) $row->correct < (int) $row->answered)
            ->sortBy(fn ($row) => [(int) $row->correct / (int) $row->answered, -(int) $row->answered])->take(5)
            ->map(fn ($row) => [
                'id' => $row->question_id,
                'quiz_id' => $questions[$row->question_id]->quiz_id,
                'quiz' => $questions[$row->question_id]->quiz?->title,
                'question' => $questions[$row->question_id]->question,
                'answered' => (int) $row->answered,
                'wrong' => (int) $row->answered - (int) $row->correct,
            ])->values()->all();
    }

    /** What the printed sheet says about the student. The GPA is the school's own; it is never worked out here. */
    public function person(User $student): array
    {
        $student->loadMissing('major:id,name,name_kh');

        return ['id' => $student->id, 'name' => $student->name, 'name_km' => $student->name_kh, 'code' => $student->student_code,
            'major' => $student->major?->name, 'major_km' => $student->major?->name_kh, 'official' => self::official($student)];
    }

    /** @return array{gpa: string, credits: int|null}|null */
    public static function official(User $student): ?array
    {
        $record = AcademicRecord::where('user_id', $student->id)->first(['gpa', 'total_credits']);

        return $record?->gpa === null ? null : ['gpa' => (string) $record->gpa, 'credits' => $record->total_credits];
    }
}
