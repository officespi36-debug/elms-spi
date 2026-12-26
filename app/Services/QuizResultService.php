<?php

namespace App\Services;

use App\Models\AssignmentSubmission;
use App\Models\Deadline;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use App\Models\QuizSitting;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * "My Results": every submitted quiz attempt and graded assignment of one student.
 * The average follows the dashboard: each quiz counts once with its best score, each graded assignment once.
 */
class QuizResultService
{
    public function getQuizResultsData(User $user, string $status = 'all', string $course = 'all', string $search = '', int $page = 1, int $perPage = 8): array
    {
        QuizSittingService::ready();
        app(QuizSittingService::class)->closeExpired(QuizSitting::where('user_id', $user->id));
        $sittings = QuizSitting::where('user_id', $user->id)->get()->keyBy('quiz_id');
        $all = QuizAttempt::where('user_id', $user->id)
            ->whereNotNull('submitted_at')
            ->with('quiz.course:id,title,title_kh')
            ->get()
            ->filter(fn (QuizAttempt $a) => $a->quiz !== null);
        // Written answers the teacher has not marked: no score yet, so they count nowhere.
        [$unmarked, $attempts] = $all->partition(fn (QuizAttempt $a) => $a->score === null);
        $assignments = $this->gradedAssignments($user);
        $used = $all->countBy('quiz_id');
        $closed = Deadline::where('linked_type', 'quiz')->whereIn('linked_id', $used->keys())->oldest('id')->get()->keyBy('linked_id')
            ->filter(fn ($d) => StudentAssignmentService::closed($d));

        $rows = $attempts->map(function (QuizAttempt $a) use ($used, $sittings, $closed) {
            $limit = QuizSittingService::limit($a->quiz, $sittings->get($a->quiz_id));

            return [
                'key'           => "quiz-{$a->id}",
                'kind'          => 'quiz',
                'quiz_id'       => $a->quiz_id,
                'title'         => $a->quiz->title,
                'course'        => $a->quiz->course?->title,
                'course_km'     => $a->quiz->course?->title_kh,
                'score'         => (int) round((float) $a->score),
                'passing_score' => (int) round((float) ($a->quiz->passing_score ?? 50)),
                'passed'        => (bool) $a->passed,
                'attempt'       => (int) $a->attempt_number,
                'max_attempts'  => $limit,
                'can_retry'     => $a->quiz->status === 'published' && ! $closed->has($a->quiz_id) && (! $limit || $used[$a->quiz_id] < $limit),
                'feedback'      => $a->feedback,
                'seconds'       => $a->started_at ? (int) abs($a->started_at->diffInSeconds($a->submitted_at)) : null,
                'at'            => $a->submitted_at->toIso8601String(),
                'href'          => "/student/quiz/{$a->quiz_id}",
                'attempt_model' => $a,
            ];
        })->concat($assignments->map(fn (AssignmentSubmission $s) => [
            'key'       => "assignment-{$s->id}",
            'kind'      => 'assignment',
            'quiz_id'   => $s->quiz_id,
            'title'     => $s->quiz->title,
            'course'    => $s->quiz->course?->title,
            'course_km' => $s->quiz->course?->title_kh,
            'score'     => (int) round((float) $s->score),
            'passed'    => null,
            'feedback'  => $s->feedback,
            'at'        => ($s->graded_at ?? $s->updated_at)?->toIso8601String(),
            'href'      => "/student/assignments/{$s->quiz_id}",
        ]))->sortByDesc('at')->values();

        // One entry per quiz (its best attempt) and per assignment.
        $counted = $rows->sortByDesc('score')->unique('quiz_id')->values();
        $quizRows = $rows->where('kind', 'quiz');

        $filtered = $rows
            ->when($status === 'passed', fn (Collection $r) => $r->whereStrict('passed', true))
            ->when($status === 'failed', fn (Collection $r) => $r->whereStrict('passed', false))
            ->when($status === 'assignment', fn (Collection $r) => $r->where('kind', 'assignment'))
            ->when($course !== 'all', fn (Collection $r) => $r->where('course', $course))
            ->when(trim($search) !== '', fn (Collection $r) => $r->filter(
                fn ($row) => mb_stripos($row['title'] . ' ' . $row['course'] . ' ' . $row['course_km'], trim($search)) !== false
            ))->values();
        $lastPage = max(1, (int) ceil($filtered->count() / $perPage));
        $page = min(max(1, $page), $lastPage);
        $shown = $filtered->forPage($page, $perPage)->values();
        (new EloquentCollection($shown->pluck('attempt_model')->filter()->pluck('quiz')->all()))->loadMissing('questions');

        return [
            'summary' => [
                'average'     => $counted->isEmpty() ? null : (int) round($this->rawAverage($attempts, $assignments)),
                'best'        => $counted->first() ? ['score' => $counted->first()['score'], 'title' => $counted->first()['title']] : null,
                'attempts'    => $quizRows->count(),
                'quizzes'     => $quizRows->unique('quiz_id')->count(),
                'passed'      => $quizRows->where('passed', true)->unique('quiz_id')->count(),
                'assignments' => $assignments->count(),
            ],
            'waiting'   => $unmarked->sortByDesc('submitted_at')->map(fn (QuizAttempt $a) => [
                'id'        => $a->id,
                'title'     => $a->quiz->title,
                'course'    => $a->quiz->course?->title,
                'course_km' => $a->quiz->course?->title_kh,
                'at'        => $a->submitted_at->toIso8601String(),
            ])->values()->all(),
            'trend'     => $rows->take(8)->reverse()->values()->map(fn ($r) => ['key' => $r['key'], 'title' => $r['title'], 'score' => $r['score'], 'at' => $r['at']])->all(),
            'by_course' => $counted->whereNotNull('course')->groupBy('course')->map(fn (Collection $g) => [
                'course'    => $g[0]['course'],
                'course_km' => $g[0]['course_km'],
                'score'     => (int) round($g->avg('score')),
                'count'     => $g->count(),
            ])->sortByDesc('score')->values()->all(),
            // Quizzes the student has never passed.
            'improve'   => $counted->where('kind', 'quiz')
                ->reject(fn ($r) => $quizRows->where('quiz_id', $r['quiz_id'])->contains('passed', true))
                ->sortBy('score')->take(4)
                ->map(fn ($r) => array_intersect_key($r, array_flip(['quiz_id', 'title', 'course', 'course_km', 'score', 'passing_score', 'can_retry', 'href'])))
                ->values()->all(),
            'results'   => $shown->map(function ($row) use ($quizRows) {
                $attempt = $row['attempt_model'] ?? null;
                unset($row['attempt_model']);
                if (!$attempt) {
                    return $row;
                }
                // The right answers stay hidden while the student can still try this quiz for a pass.
                $reveal = !$row['can_retry'] || $quizRows->where('quiz_id', $row['quiz_id'])->contains('passed', true);

                return $row + ['reveal' => $reveal, 'questions' => $this->review($attempt, $reveal)];
            })->all(),
            'courses'   => $rows->whereNotNull('course')->unique('course')->map(fn ($r) => ['title' => $r['course'], 'title_km' => $r['course_km']])->values()->all(),
            'total'     => $filtered->count(),
            'page'      => $page,
            'last_page' => $lastPage,
            'per_page'  => $perPage,
        ];
    }

    private function rawAverage(Collection $attempts, Collection $assignments): float
    {
        return (float) $attempts->groupBy('quiz_id')->map(fn (Collection $g) => (float) $g->max('score'))->values()
            ->concat($assignments->map(fn ($s) => (float) $s->score))->avg();
    }

    /** Graded work on the same assignments the dashboard counts: published, enrolled course, own major. */
    private function gradedAssignments(User $user): Collection
    {
        $courseIds = Enrollment::where('student_id', $user->id)->whereIn('status', ['active', 'completed'])
            ->whereHas('course', fn ($q) => $q->where('status', 'published')
                ->when($user->major_id, fn ($c) => $c->where('major_id', $user->major_id)))
            ->pluck('course_id');

        return AssignmentSubmission::where('user_id', $user->id)->whereNotNull('score')
            ->whereIn('quiz_id', Quiz::whereIn('course_id', $courseIds)->where('type', 'assignment')
                ->where(fn ($q) => $q->where('status', 'published')->orWhereNull('status'))->select('id'))
            ->with('quiz.course:id,title,title_kh')->get();
    }

    private function review(QuizAttempt $attempt, bool $reveal): array
    {
        $answers = is_array($attempt->answers) ? $attempt->answers : [];
        [, , $marks] = app(GradingService::class)->grade($attempt->quiz, $answers);
        $given = QuizAttemptAnswer::where('attempt_id', $attempt->id)->get()->keyBy('question_id');
        $text = fn ($value) => is_array($value) ? implode(', ', array_map(fn ($v) => is_scalar($v) ? (string) $v : '', $value)) : (string) $value;

        return $attempt->quiz->questions->map(fn ($q) => [
            'question' => $q->question,
            'type'     => $q->type,
            'answer'   => $text($answers[$q->id] ?? ''),
            'correct'  => $marks[$q->id]['correct'] ?? null,
            'earned'   => $q->type === 'essay' && $given->has($q->id) ? (float) $given[$q->id]->points_earned : null,
            'points'   => (int) $q->points,
            'right'    => $reveal && $q->type !== 'essay' ? $text($q->correct_answer) : null,
        ])->all();
    }
}
