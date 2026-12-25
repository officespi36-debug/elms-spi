<?php

namespace App\Services;

use App\Models\Deadline;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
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

        $quizzes = Quiz::whereIn('course_id', $courseIds)
            ->where('title', '!=', 'General Question Bank Vault')
            ->where(fn ($q) => $q->where('status', 'published')->orWhereNull('status'))
            ->where(fn ($q) => $q->where('type', '!=', 'assignment')->orWhereNull('type'))
            ->with(['course:id,title,title_kh,level', 'module:id,title'])
            ->withCount('questions')->withSum('questions', 'points')
            ->latest()->get();

        $attempts = QuizAttempt::where('user_id', $user->id)->whereIn('quiz_id', $quizzes->pluck('id'))
            ->get(['id', 'quiz_id', 'score', 'passed', 'submitted_at'])->groupBy('quiz_id');

        $upcoming = Deadline::whereIn('course_id', $courseIds)->where('due_at', '>', now())
            ->where(fn ($q) => $q->where(fn ($l) => $l->where('linked_type', 'quiz')->whereIn('linked_id', $quizzes->pluck('id')))
                ->orWhereIn('deadline_type', ['quiz', 'exam', 'pre_test', 'post_test']))
            ->with('course:id,title,title_kh')->orderBy('due_at')->take(5)->get();

        return [
            'quizzes' => $quizzes->map(function (Quiz $q) use ($attempts) {
                $mine = $attempts->get($q->id, collect());
                $limit = (int) ($q->max_attempts ?? 0);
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
                    'max_attempts'  => $limit ?: null,
                    'best_score'    => $best === null ? null : (int) round((float) $best),
                    'passed'        => $mine->contains('passed', true),
                    'href'          => "/student/quiz/{$q->id}",
                    // A quiz opens only once its teacher has added questions.
                    'state'         => !$q->questions_count ? 'empty' : ($limit && $mine->count() >= $limit ? 'used_up' : 'open'),
                ];
            })->sortBy(fn ($q) => [$q['state'] !== 'open', $q['passed']])->values()->all(),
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
