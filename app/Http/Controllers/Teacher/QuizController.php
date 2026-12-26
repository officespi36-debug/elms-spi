<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Deadline;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizSitting;
use App\Services\QuizSittingService;
use App\Services\TeacherAssignmentService;
use App\Services\TeacherQuizService;
use App\Support\LocalTime;
use App\Support\StaffArea;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Quizzes, tests and their results, for a teacher and for an administrator (see StaffArea). The own.course
 * and admin.guard middleware have checked that the records are theirs.
 */
class QuizController extends Controller
{
    private const PER_PAGE = 30;

    /** Assignments, quizzes and results share this address; ?tab= names the page. */
    public function index(Request $request)
    {
        $admin = StaffArea::isAdmin($request);
        $ids = StaffArea::courses($request)->pluck('id');

        return Inertia::render($admin ? 'Admin/Quizzes/Index' : 'Teacher/Quizzes/Index', [
            'courses' => fn () => StaffArea::courses($request)->with('modules:id,course_id,title')->orderBy('title')->get(['id', 'title', 'title_kh'])
                ->map(fn ($c) => ['id' => $c->id, 'title' => $c->title, 'modules' => $c->modules->map->only(['id', 'title'])->values()]),
            'currentTab' => $request->query('tab', 'quizzes'),
            'quizzes' => fn () => TeacherQuizService::for($ids, $admin),
            'assignments' => fn () => TeacherAssignmentService::for($ids, $admin),
        ]);
    }

    /** Older addresses, one for each kind of quiz. */
    public function tab(Request $request, Course $course)
    {
        $page = basename($request->path());
        $type = ['pretest' => 'pre_test', 'posttest' => 'post_test', 'practice-quiz' => 'practice'][$page] ?? null;

        return redirect('/teacher/assessment?'.http_build_query(array_filter([
            'tab' => ['assignments' => 'assignments', 'quiz-results' => 'results'][$page] ?? 'quizzes',
            'type' => $type,
            'course' => $course->id,
        ])));
    }

    public function show(Request $request, Quiz $quiz)
    {
        return redirect(StaffArea::page($request, "tab=quizzes&quiz={$quiz->id}"));
    }

    public function store(Request $request, Course $course)
    {
        $data = $this->validated($request, $course->id);
        QuizSittingService::ready();
        $quiz = DB::transaction(function () use ($request, $course, $data) {
            $quiz = $course->quizzes()->create($this->fields($data) + ['status' => 'draft']); // no questions yet
            $this->saveDue($request, $quiz, $data);

            return $quiz;
        });

        return redirect(StaffArea::page($request, "tab=quizzes&quiz={$quiz->id}"))->with('success', 'បានបង្កើត។ សូមបន្ថែមសំណួរ (Created. Now add the questions)');
    }

    public function update(Request $request, Quiz $quiz, QuizSittingService $sittings)
    {
        $this->mustBeQuiz($quiz);
        $data = $this->validated($request, $quiz->course_id);
        QuizSittingService::ready();
        $kept = $quiz->refresh()->keepsResults();
        DB::transaction(function () use ($request, $quiz, $data) {
            $fields = $this->fields($data);
            // Switched on again: the next tries wait for a new decision.
            $quiz->update($fields + ($fields['hold_results'] && ! $quiz->hold_results ? ['results_at' => null] : []));
            $this->saveDue($request, $quiz, $data);
        });
        if ($kept && ! $quiz->hold_results) {
            $sittings->publishResults($quiz);
        }
        QuizSittingService::forgetCourse($quiz->course_id);

        return back()->with('success', 'បានរក្សាទុកការកែប្រែ (Changes saved)');
    }

    /** Opens the quiz to students, or hides it again. */
    public function status(Request $request, Quiz $quiz)
    {
        $this->mustBeQuiz($quiz);
        $status = $request->validate(['status' => 'required|in:draft,published,closed'])['status'];
        if ($status === 'published' && $quiz->questions()->doesntExist()) {
            return back()->with('error', 'សូមបន្ថែមសំណួរយ៉ាងតិចមួយ មុនពេលផ្សាយ (Add at least one question first)');
        }
        $quiz->update(['status' => $status]);
        QuizSittingService::forgetCourse($quiz->course_id);

        return back()->with('success', $status === 'published' ? 'បានផ្សាយ។ សិស្សធ្វើបានហើយ (Published. Students can take it now)' : 'បានលាក់ពីសិស្ស (Hidden from students)');
    }

    /** Gives students the scores that were kept back. */
    public function publishResults(Quiz $quiz, QuizSittingService $sittings)
    {
        $this->mustBeQuiz($quiz);
        QuizSittingService::ready();
        $count = $sittings->publishResults($quiz->refresh());

        return back()->with('success', "បានផ្សាយលទ្ធផល {$count} ជូនសិស្ស ({$count} results published to students)");
    }

    /** A draft with the same questions, for another course or to change a quiz students have already taken. */
    public function copy(Request $request, Quiz $quiz)
    {
        $this->mustBeQuiz($quiz);
        $courseId = (int) ($request->validate(['course_id' => 'nullable|integer|exists:courses,id'])['course_id'] ?? $quiz->course_id);
        QuizSittingService::ready();
        $copy = DB::transaction(function () use ($quiz, $courseId) {
            $copy = $quiz->replicate(['questions_count'])->fill(['title' => mb_substr($quiz->title, 0, 240).' (2)', 'status' => 'draft', 'course_id' => $courseId, 'lesson_id' => null, 'opens_at' => null, 'results_at' => null]);
            if ($courseId !== (int) $quiz->course_id) {
                $copy->module_id = null;
            }
            $copy->save();
            foreach ($quiz->questions as $question) {
                $copy->questions()->save($question->replicate());
            }

            return $copy;
        });

        return redirect(StaffArea::page($request, "tab=quizzes&quiz={$copy->id}"))->with('success', 'បានចម្លងជាសេចក្ដីព្រាង (Copied as a draft)');
    }

    /** Students' results are never deleted along with a quiz. */
    public function destroy(Request $request, Quiz $quiz)
    {
        $this->mustBeQuiz($quiz);
        if (self::isTaken($quiz)) {
            return back()->with('error', 'លុបមិនបានទេ ព្រោះមានសិស្សធ្វើហើយ។ អ្នកអាចលាក់វាវិញ (Students have already taken it. You can hide it instead)');
        }
        DB::transaction(function () use ($quiz) {
            Deadline::where('linked_type', 'quiz')->where('linked_id', $quiz->id)->delete();
            $quiz->delete();
        });
        QuizSittingService::forgetCourse($quiz->course_id);

        return redirect(StaffArea::page($request, 'tab=quizzes'))->with('success', 'បានលុប (Deleted)');
    }

    public function results(Request $request)
    {
        $data = $request->validate(['quiz' => 'nullable|integer', 'course' => 'nullable|integer', 'waiting' => 'nullable|boolean', 'page' => 'nullable|integer|min:1']);
        $attempts = TeacherQuizService::attempts(self::courseIds($request, $data['course'] ?? null), $data['quiz'] ?? null);
        $waiting = QuizSittingService::waiting(clone $attempts)->count();
        if ($data['waiting'] ?? false) {
            QuizSittingService::waiting($attempts);
        }
        $page = $attempts->orderByRaw('case when score is null then 0 else 1 end')->latest('submitted_at')->latest('id')->paginate(self::PER_PAGE);

        return response()->json([
            'rows' => TeacherQuizService::withHeld(collect($page->items()))->map(fn ($row) => TeacherQuizService::attempt($row)),
            'total' => $page->total(),
            'waiting' => $waiting,
            'more' => $page->hasMorePages(),
        ]);
    }

    public function review(QuizAttempt $attempt)
    {
        return response()->json(['attempt' => TeacherQuizService::review($attempt)]);
    }

    /** Points for the written answers; the score then goes to the student. */
    public function mark(Request $request, QuizAttempt $attempt, QuizSittingService $sittings)
    {
        $data = $request->validate(['points' => 'required|array', 'points.*' => 'required|numeric|min:0', 'feedback' => 'nullable|string|max:5000']);
        $review = TeacherQuizService::review($attempt);
        foreach ($review['answers'] as $answer) {
            if ($answer['to_mark'] && (! isset($data['points'][$answer['id']]) || $data['points'][$answer['id']] > $answer['points'])) {
                return response()->json(['message' => 'points', 'question' => $answer['id']], 422);
            }
        }

        return response()->json(['attempt' => TeacherQuizService::review($sittings->mark($attempt, $data['points'], $data['feedback'] ?? null))]);
    }

    /** One more try for one student. */
    public function allowRetake(Request $request, Quiz $quiz)
    {
        $this->mustBeQuiz($quiz);
        $student = (int) $request->validate(['student_id' => 'required|integer'])['student_id'];
        abort_unless(Enrollment::where('course_id', $quiz->course_id)->where('student_id', $student)->whereIn('status', ['active', 'completed'])->exists(), 404);
        QuizSittingService::ready();
        $sitting = QuizSitting::firstOrCreate(['quiz_id' => $quiz->id, 'user_id' => $student]);
        // Counted from the tries already used, so that one press always gives exactly one more.
        $used = QuizAttempt::where('quiz_id', $quiz->id)->where('user_id', $student)->count();
        $sitting->update(['extra_tries' => min(255, max((int) $sitting->extra_tries, $used + 1 - (int) $quiz->max_attempts))]);
        QuizSittingService::forget($student, $quiz);

        return response()->json(['left' => $quiz->max_attempts ? $quiz->max_attempts + $sitting->extra_tries - $used : null]);
    }

    public function export(Request $request, ?Course $course = null)
    {
        $data = $request->validate(['quiz' => 'nullable|integer', 'course' => 'nullable|integer']);
        $rows = TeacherQuizService::attempts(self::courseIds($request, $course?->id ?? $data['course'] ?? null), $data['quiz'] ?? null)->latest('submitted_at')->get();
        TeacherQuizService::withHeld($rows);
        // A cell that starts like a formula would run in Excel.
        $safe = fn ($value) => is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;

        return response()->streamDownload(function () use ($rows, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel needs it to read Khmer
            fputcsv($out, ['Student ID', 'Student', 'Course', 'Quiz', 'Type', 'Try', 'Score (%)', 'Result', 'Minutes', 'Handed in (Cambodia time)'], escape: '');
            foreach ($rows as $row) {
                $a = TeacherQuizService::attempt($row);
                fputcsv($out, array_map($safe, [
                    $a['student_code'], $a['student'], $a['course'], $a['quiz'], ['pre_test' => 'Pre-test', 'post_test' => 'Post-test'][$a['type']] ?? 'Practice', $a['number'],
                    $a['score'], $a['score'] === null ? 'To mark' : ($a['passed'] ? 'Passed' : 'Not passed').($a['held'] ? ' (not published)' : ''),
                    $a['seconds'] === null ? null : round($a['seconds'] / 60, 1), LocalTime::fromUtc($row->submitted_at)->format('Y-m-d H:i'),
                ]), escape: '');
            }
            fclose($out);
        }, 'quiz-results-'.now(LocalTime::TIMEZONE)->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Somebody has started or finished it. */
    public static function isTaken(Quiz $quiz): bool
    {
        QuizSittingService::ready();

        return QuizAttempt::where('quiz_id', $quiz->id)->exists() || QuizSitting::where('quiz_id', $quiz->id)->whereNotNull('started_at')->exists();
    }

    private static function courseIds(Request $request, ?int $course): Collection
    {
        return StaffArea::courses($request)->when($course, fn ($q) => $q->whereKey($course))->pluck('id');
    }

    private function mustBeQuiz(Quiz $quiz): void
    {
        abort_if($quiz->type === 'assignment', 404);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, int $courseId): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:pre_test,practice,post_test'],
            'module_id' => ['nullable', Rule::exists('modules', 'id')->where('course_id', $courseId)],
            'time_limit_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'passing_score' => ['required', 'integer', 'min:0', 'max:100'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:100'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'due_time' => ['nullable', 'required_with:due_date', 'date_format:H:i'],
            'open_date' => ['nullable', 'date_format:Y-m-d'],
            'open_time' => ['nullable', 'required_with:open_date', 'date_format:H:i'],
            'hold_results' => ['boolean'],
        ]);
        if (! empty($data['open_date']) && ! empty($data['due_date']) && LocalTime::toUtc($data['open_date'], $data['open_time'])->gte(LocalTime::toUtc($data['due_date'], $data['due_time']))) {
            throw ValidationException::withMessages(['open_date' => 'ម៉ោងបើកត្រូវមុនម៉ោងបិទ (It must open before it closes)']);
        }

        return $data;
    }

    private function fields(array $data): array
    {
        return [
            'title' => $data['title'],
            'type' => $data['type'],
            'module_id' => $data['module_id'] ?? null,
            'time_limit_minutes' => $data['time_limit_minutes'] ?? null,
            'passing_score' => $data['passing_score'],
            'max_attempts' => $data['max_attempts'] ?? 0, // any number
            'opens_at' => empty($data['open_date']) ? null : LocalTime::toUtc($data['open_date'], $data['open_time']),
            'hold_results' => (bool) ($data['hold_results'] ?? false),
        ];
    }

    /** The day a quiz closes; without one it stays open. */
    private function saveDue(Request $request, Quiz $quiz, array $data): void
    {
        $deadlines = Deadline::where('linked_type', 'quiz')->where('linked_id', $quiz->id);
        if (empty($data['due_date'])) {
            $deadlines->delete();

            return;
        }
        $deadline = $deadlines->latest('id')->first() ?? new Deadline(['teacher_id' => $quiz->course?->teacher_id ?? $request->user()->id, 'linked_type' => 'quiz', 'linked_id' => $quiz->id, 'status' => 'active']);
        $deadline->fill([
            'course_id' => $quiz->course_id,
            'title' => $quiz->title,
            'deadline_type' => 'hard',
            'auto_lock' => true,
            'due_at' => LocalTime::toUtc($data['due_date'], $data['due_time']),
        ])->save();
    }
}
