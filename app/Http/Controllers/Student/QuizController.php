<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizSitting;
use App\Services\AvailableQuizService;
use App\Services\CourseResultService;
use App\Services\QuizResultService;
use App\Services\QuizSittingService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class QuizController extends Controller
{
    public function __construct(private QuizSittingService $sittings) {}

    public function practice(Request $request)
    {
        return Inertia::render('Student/Quizzes/Practice', app(AvailableQuizService::class)->getAvailableQuizzesData($request->user()));
    }

    public function scores(Request $request)
    {
        $filters = [
            'status' => $request->string('status', 'all')->toString(),
            'course' => $request->string('course', 'all')->toString(),
            'search' => $request->string('search')->toString(),
        ];

        return Inertia::render('Student/Quizzes/Scores', [
            'analytics' => app(QuizResultService::class)->getQuizResultsData(
                $request->user(), $filters['status'], $filters['course'], $filters['search'], $request->integer('page', 1)
            ),
            'filters' => $filters,
            'courses' => fn () => app(CourseResultService::class)->forStudent($request->user()),
            'official' => fn () => CourseResultService::official($request->user()),
        ]);
    }

    /** Every result on one sheet, to print or save as a PDF. */
    public function report(Request $request)
    {
        $results = app(CourseResultService::class);

        return Inertia::render('Reports/ResultSheet', [
            'student' => $results->person($request->user()),
            'courses' => $results->forStudent($request->user(), items: true),
            'printedAt' => now()->toIso8601String(),
            'back' => '/student/quizzes/scores',
        ]);
    }

    /** The rules of the quiz first; the questions only once the student has started. */
    public function show(Request $request, Quiz $quiz)
    {
        if ($away = $this->turnedAway($request, $quiz)) {
            return $away;
        }
        $status = $this->sittings->status($request->user(), $quiz);
        $quiz->load(['course:id,title,title_kh', 'module:id,title,kh_title']);
        $questions = $quiz->questions()->get(['id', 'type', 'points']);

        return Inertia::render('Student/Quizzes/Show', [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'type' => $quiz->type,
                'course_id' => $quiz->course_id,
                'course' => $quiz->course?->title,
                'course_km' => $quiz->course?->title_kh,
                'module' => $quiz->module?->title,
                'module_km' => $quiz->module?->kh_title,
                'lesson_id' => $quiz->lesson_id,
                'minutes' => (int) $quiz->time_limit_minutes,
                'passing_score' => (int) round((float) ($quiz->passing_score ?? 50)),
                'questions' => $questions->count(),
                'points' => (int) $questions->sum('points'),
                'written' => $questions->where('type', 'essay')->count(),
                'state' => $status['state'],
                'used' => $status['used'],
                'limit' => $status['limit'],
                'due_at' => $status['due']?->toIso8601String(),
                'opens_at' => $status['opens']?->toIso8601String(),
                'opens_in' => $status['state'] === 'soon' ? max(0, (int) ceil(now()->diffInSeconds($status['opens'], false))) : null,
                'results_later' => $quiz->keepsResults(),
                'closes' => (bool) \App\Services\StudentAssignmentService::deadline($quiz)?->auto_lock,
            ],
            'attempts' => QuizAttempt::where('user_id', $request->user()->id)->where('quiz_id', $quiz->id)->latest('id')->take(10)->get()
                ->map(fn ($a) => [
                    'id' => $a->id,
                    'number' => (int) $a->attempt_number,
                    'score' => $a->score === null ? null : (int) round((float) $a->score),
                    'passed' => $a->passed,
                    'at' => $a->submitted_at?->toIso8601String(),
                ])->all(),
            'sitting' => $status['open'] ? $this->paper($status['sitting']) : null,
        ]);
    }

    public function start(Request $request, Quiz $quiz)
    {
        if ($away = $this->turnedAway($request, $quiz)) {
            return $away;
        }
        $sitting = $this->sittings->start($request->user(), $quiz);

        return $sitting
            ? response()->json(['sitting' => $this->paper($sitting)])
            : response()->json(['message' => 'not open', 'state' => $this->sittings->status($request->user(), $quiz)['state']], 409);
    }

    /** Keeps the answers while the student works. */
    public function keep(Request $request, Quiz $quiz)
    {
        abort_unless(QuizSittingService::isEnrolled($request->user(), $quiz), 403);
        $data = $request->validate(['sitting' => 'required|string', 'answers' => 'present|array']);

        return $this->sittings->keep($request->user(), $quiz, $data['sitting'], $data['answers'])
            ? response()->json(['saved' => true])
            : response()->json(['message' => 'over'], 409);
    }

    public function submit(Request $request, Quiz $quiz)
    {
        abort_unless(QuizSittingService::isEnrolled($request->user(), $quiz), 403);
        $data = $request->validate(['sitting' => 'required|string', 'answers' => 'present|array']);
        $attempt = $this->sittings->handIn($request->user(), $quiz, $data['sitting'], $data['answers']);
        abort_unless($attempt, 409, 'This try is not open.');

        $rows = $attempt->answersDetails()->get();

        return response()->json([
            'attempt_id' => $attempt->id,
            'waiting' => $attempt->score === null,
            'to_mark' => $rows->contains(fn ($row) => $row->answered_at === null),
            'score' => $attempt->score === null ? null : (float) $attempt->score,
            'passed' => $attempt->passed,
            // Nothing about the result before it is published.
            'right' => $attempt->score === null ? null : $rows->where('is_correct', true)->count(),
            'questions' => $rows->count(),
            'can_retry' => $this->sittings->status($request->user(), $quiz)['state'] === 'open',
            'certificate_issued' => $attempt->passed && Certificate::where('student_id', $request->user()->id)->where('course_id', $quiz->course_id)
                ->where('created_at', '>=', $attempt->created_at)->exists(),
        ]);
    }

    /** The address names a deleted quiz. */
    public static function missing(Request $request)
    {
        abort_if($request->expectsJson() && ! $request->header('X-Inertia'), 404);

        return redirect('/student/quizzes/practice?notice=no-quiz');
    }

    /** Null when the student may open it; otherwise the page to go to, with the reason. */
    private function turnedAway(Request $request, Quiz $quiz)
    {
        if ($quiz->type === 'assignment') {
            return redirect("/student/assignments/{$quiz->id}");
        }
        if ($quiz->status !== 'published') {
            return self::missing($request);
        }
        if (QuizSittingService::isEnrolled($request->user(), $quiz)) {
            return null;
        }
        abort_if($request->expectsJson() && ! $request->header('X-Inertia'), 403);

        return redirect('/student/quizzes/practice?notice=quiz-enrol');
    }

    /** @return array<string, mixed> */
    private function paper(QuizSitting $sitting): array
    {
        return [
            'id' => $sitting->client_uuid,
            'questions' => QuizSittingService::paper($sitting),
            'answers' => (object) ($sitting->answers ?? []),
            // Seconds, not a clock time, so a wrong clock on the student's device changes nothing.
            'seconds' => $sitting->ends_at ? (int) round($sitting->started_at->diffInSeconds($sitting->ends_at)) : null,
            'seconds_left' => $sitting->ends_at ? max(0, (int) round(now()->diffInSeconds($sitting->ends_at, false))) : null,
        ];
    }
}
