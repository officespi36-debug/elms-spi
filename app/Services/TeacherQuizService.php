<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Deadline;
use App\Models\Enrollment;
use App\Models\Question;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use App\Models\QuizSitting;
use App\Support\LocalTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** The quizzes and tests of a teacher's own courses, and what students answered. */
class TeacherQuizService
{
    /** @return list<array<string, mixed>> Answers waiting to be marked first, then the newest. */
    public static function for(int $teacherId): array
    {
        $quizzes = QuizSittingService::quizzes()->whereIn('course_id', Course::where('teacher_id', $teacherId)->pluck('id'))
            ->with(['course:id,title', 'module:id,title'])->withCount('questions')->withSum('questions', 'points')->latest('id')->get();
        if ($quizzes->isEmpty()) {
            return [];
        }
        QuizSittingService::ready();
        $ids = $quizzes->pluck('id');
        app(QuizSittingService::class)->closeExpired(QuizSitting::whereIn('quiz_id', $ids));

        $attempts = QuizAttempt::whereIn('quiz_id', $ids)->whereNotNull('submitted_at')->get(['id', 'quiz_id', 'user_id', 'score', 'passed'])->groupBy('quiz_id');
        $working = QuizSitting::whereIn('quiz_id', $ids)->whereNotNull('started_at')->selectRaw('quiz_id, count(*) as total')->groupBy('quiz_id')->pluck('total', 'quiz_id');
        $students = Enrollment::whereIn('course_id', $quizzes->pluck('course_id')->unique())->whereIn('status', ['active', 'completed'])
            ->selectRaw('course_id, count(distinct student_id) as total')->groupBy('course_id')->pluck('total', 'course_id');
        $deadlines = Deadline::where('linked_type', 'quiz')->whereIn('linked_id', $ids)->oldest('id')->get()->keyBy('linked_id');

        return $quizzes->map(function ($quiz) use ($attempts, $working, $students, $deadlines) {
            $mine = $attempts->get($quiz->id, collect());
            $best = $mine->whereNotNull('score')->groupBy('user_id')->map(fn (Collection $rows) => (float) $rows->max('score'));

            return [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'type' => $quiz->type,
                'status' => $quiz->status,
                'course_id' => $quiz->course_id,
                'course' => $quiz->course?->title,
                'module_id' => $quiz->module_id,
                'module' => $quiz->module?->title,
                'minutes' => $quiz->time_limit_minutes,
                'passing_score' => (int) $quiz->passing_score,
                'max_attempts' => (int) $quiz->max_attempts,
                'due_at' => LocalTime::fromUtc($deadlines->get($quiz->id)?->due_at)?->toIso8601String(),
                'questions' => (int) $quiz->questions_count,
                'points' => (int) $quiz->questions_sum_points,
                'students' => (int) ($students[$quiz->course_id] ?? 0),
                'took' => $mine->unique('user_id')->count(),
                'passed' => $mine->where('passed', true)->unique('user_id')->count(),
                'average' => $best->isEmpty() ? null : (int) round($best->avg()),
                'waiting' => $mine->whereNull('score')->count(),
                'working' => (int) ($working[$quiz->id] ?? 0),
            ];
        })->sortByDesc(fn ($row) => $row['waiting'] > 0)->values()->all();
    }

    /** @return list<array<string, mixed>> */
    public static function questions(int $quizId): array
    {
        return Question::where('quiz_id', $quizId)->orderBy('id')->get()->map(fn ($q) => self::question($q))->all();
    }

    /** @return array<string, mixed> */
    public static function question(Question $question): array
    {
        return [
            'id' => $question->id,
            'type' => $question->type,
            'question' => $question->question,
            'options' => array_values(array_filter($question->options ?? [], 'is_scalar')),
            'answers' => array_values(array_map('strval', array_filter((array) $question->correct_answer, 'is_scalar'))),
            'points' => (int) $question->points,
        ];
    }

    /** Handed-in tries of the teacher's own quizzes. */
    public static function attempts(int $teacherId, ?int $quizId = null, ?int $courseId = null): Builder
    {
        QuizSittingService::ready();
        $quizzes = QuizSittingService::quizzes()->whereIn('course_id', Course::where('teacher_id', $teacherId)->when($courseId, fn ($q) => $q->whereKey($courseId))->pluck('id'))
            ->when($quizId, fn ($q) => $q->whereKey($quizId))->pluck('id');
        app(QuizSittingService::class)->closeExpired(QuizSitting::whereIn('quiz_id', $quizzes));

        return QuizAttempt::whereIn('quiz_id', $quizzes)->whereNotNull('submitted_at')
            ->with(['user:id,name,student_code', 'quiz:id,title,type,course_id,passing_score,max_attempts', 'quiz.course:id,title']);
    }

    /** @return array<string, mixed> */
    public static function attempt(QuizAttempt $attempt): array
    {
        return [
            'id' => $attempt->id,
            'quiz_id' => $attempt->quiz_id,
            'quiz' => $attempt->quiz?->title,
            'type' => $attempt->quiz?->type,
            'course' => $attempt->quiz?->course?->title,
            'student_id' => $attempt->user_id,
            'student' => $attempt->user?->name,
            'student_code' => $attempt->user?->student_code,
            'number' => (int) $attempt->attempt_number,
            'score' => $attempt->score === null ? null : (float) $attempt->score,
            'passed' => $attempt->passed,
            'seconds' => $attempt->started_at ? (int) abs($attempt->started_at->diffInSeconds($attempt->submitted_at)) : null,
            'submitted_at' => $attempt->submitted_at?->toIso8601String(),
        ];
    }

    /** One try with every answer. @return array<string, mixed> */
    public static function review(QuizAttempt $attempt): array
    {
        $attempt->loadMissing(['user:id,name,student_code', 'quiz.course:id,title', 'quiz.questions']);
        $rows = QuizAttemptAnswer::where('attempt_id', $attempt->id)->get()->keyBy('question_id');
        [, , $marks] = app(GradingService::class)->grade($attempt->quiz, $attempt->answers ?? []);

        return self::attempt($attempt) + [
            'feedback' => $attempt->feedback,
            'answers' => $attempt->quiz->questions->map(function (Question $question) use ($attempt, $rows, $marks) {
                $row = $rows->get($question->id);
                $given = ($attempt->answers ?? [])[$question->id] ?? null;
                $right = $marks[$question->id]['correct'] ?? null;

                return self::question($question) + [
                    'given' => is_array($given) ? implode(', ', array_filter($given, 'is_scalar')) : $given,
                    'right' => $right,
                    'earned' => $row ? (float) $row->points_earned : ($right ? (float) $question->points : 0.0),
                    // Tries from before answers were kept one by one cannot be marked.
                    'to_mark' => $question->type === 'essay' && $row !== null && $given !== null,
                    'marked' => $row?->answered_at !== null,
                ];
            })->values()->all(),
        ];
    }
}
