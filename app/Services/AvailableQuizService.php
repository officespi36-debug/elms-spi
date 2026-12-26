<?php

namespace App\Services;

use App\Models\Deadline;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizSitting;
use App\Models\User;

/** The quizzes and tests a student can take now, from the courses the student is enrolled in. */
class AvailableQuizService
{
    public function getAvailableQuizzesData(User $user): array
    {
        $courseIds = Enrollment::where('student_id', $user->id)->whereIn('status', ['active', 'completed'])
            ->pluck('course_id')->filter()->unique()->values();
        if ($courseIds->isEmpty()) {
            return ['quizzes' => [], 'upcoming' => []];
        }

        QuizSittingService::ready();
        $quizzes = Quiz::whereIn('course_id', $courseIds)
            ->where('title', '!=', 'General Question Bank Vault')
            ->where(fn ($q) => $q->where('status', 'published')->orWhereNull('status'))
            ->where(fn ($q) => $q->where('type', '!=', 'assignment')->orWhereNull('type'))
            ->has('questions') // an empty one cannot be taken
            ->with(['course:id,title,title_kh,level', 'module:id,title'])
            ->withCount('questions')->withSum('questions', 'points')
            ->latest()->get();

        app(QuizSittingService::class)->closeExpired(QuizSitting::where('user_id', $user->id));
        $sittings = QuizSitting::where('user_id', $user->id)->get()->keyBy('quiz_id');
        $deadlines = Deadline::where('linked_type', 'quiz')->whereIn('linked_id', $quizzes->pluck('id'))->oldest('id')->get()->keyBy('linked_id');

        $attempts = QuizAttempt::where('user_id', $user->id)->whereIn('quiz_id', $quizzes->pluck('id'))
            ->get(['id', 'quiz_id', 'score', 'passed', 'submitted_at'])->groupBy('quiz_id');

        // Exam dates the school has set without a quiz on this site; a quiz shows its own dates.
        $upcoming = Deadline::whereIn('course_id', $courseIds)->where('due_at', '>', now())->whereNull('linked_id')
            ->whereIn('deadline_type', ['quiz', 'exam', 'pre_test', 'post_test'])
            ->with('course:id,title,title_kh')->orderBy('due_at')->take(5)->get();

        return [
            'quizzes' => $quizzes->map(function (Quiz $q) use ($attempts, $sittings, $deadlines) {
                $mine = $attempts->get($q->id, collect());
                $status = QuizSittingService::describe($q, $sittings->get($q->id), $mine->count(), $deadlines->get($q->id), (int) $q->questions_count);
                $best = $mine->whereNotNull('score')->max('score');
                $isTest = in_array($q->type, ['pre_test', 'post_test'], true);

                return [
                    'id'            => $q->id,
                    'title'         => $q->title,
                    'type'          => $isTest ? $q->type : 'practice',
                    'course'        => $q->course?->title,
                    'course_km'     => $q->course?->title_kh,
                    'level'         => $q->course?->level,
                    'module'        => $q->module?->title,
                    'questions'     => (int) $q->questions_count,
                    'points'        => (int) $q->questions_sum_points,
                    'minutes'       => (int) ($q->time_limit_minutes ?? 0),
                    'passing_score' => (int) round((float) ($q->passing_score ?? 50)),
                    'attempts_used' => $mine->count(),
                    'max_attempts'  => $status['limit'],
                    'waiting'       => $mine->contains(fn ($a) => $a->submitted_at && $a->score === null),
                    'due_at'        => $status['due']?->toIso8601String(),
                    'opens_at'      => $status['opens']?->toIso8601String(),
                    'opens_in'      => $status['state'] === 'soon' ? max(0, (int) ceil(now()->diffInSeconds($status['opens'], false))) : null,
                    'seconds_left'  => $status['open'] && $status['sitting']->ends_at ? max(0, (int) round(now()->diffInSeconds($status['sitting']->ends_at, false))) : null,
                    'last_at'       => $mine->max('submitted_at')?->toIso8601String(),
                    'best_score'    => $best === null ? null : (int) round((float) $best),
                    'passed'        => $mine->contains('passed', true),
                    'href'          => "/student/quiz/{$q->id}",
                    'state'         => $status['state'],
                ];
            })->sortBy(fn ($q) => [array_search($q['state'], ['resume', 'open', 'used_up', 'closed', 'empty'], true) > 1, $q['state'] !== 'resume', $q['passed']])->values()->all(),
            'upcoming' => $upcoming->map(fn (Deadline $d) => [
                'id'        => $d->id,
                'title'     => $d->title,
                'course'    => $d->course?->title,
                'course_km' => $d->course?->title_kh,
                'due_at'    => $d->due_at->toIso8601String(),
            ])->all(),
        ];
    }
}
