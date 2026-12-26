<?php

namespace App\Services;

use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class LessonCompletionPolicyService
{
    public const WATCH_REQUIRED_PERCENT = 90;

    private ?bool $quizzesHaveLessonId = null;

    /**
     * Evaluate all server-side requirements for completing a lesson.
     */
    public function evaluate(User $user, Course $course, Lesson $lesson, array $context = []): array
    {
        $hasVideo = array_key_exists('has_video', $context)
            ? (bool) $context['has_video']
            : trim((string) ($context['video_url'] ?? $lesson->video_url ?? '')) !== '';

        $durationSeconds = max(0, (int) ($context['duration_seconds'] ?? $lesson->duration_seconds ?? 0));
        $watchedSeconds = max(0, (int) ($context['watched_seconds'] ?? 0));

        if (array_key_exists('watched_percent', $context)) {
            $watchedPercent = (int) $context['watched_percent'];
        } elseif (array_key_exists('percent', $context)) {
            $watchedPercent = (int) $context['percent'];
        } else {
            $watchedPercent = $durationSeconds > 0
                ? (int) round(($watchedSeconds / $durationSeconds) * 100)
                : 0;
        }

        $isCompleted = (bool) ($context['is_completed'] ?? false);
        $requiredSeconds = ($hasVideo && $durationSeconds > 0)
            ? (int) round($durationSeconds * (self::WATCH_REQUIRED_PERCENT / 100))
            : 0;

        // While the length of a video is unknown nothing counts as watched; the player reports it on first play.
        $watchSatisfied = !$hasVideo
            || $isCompleted
            || ($requiredSeconds > 0 && $watchedSeconds >= $requiredSeconds)
            || $watchedPercent >= self::WATCH_REQUIRED_PERCENT;

        $assessments = $this->linkedAssessments($user, $course, $lesson);
        $assessmentsSatisfied = !collect($assessments)->contains(fn ($a) => empty($a['satisfied']));

        $canComplete = $isCompleted || ($watchSatisfied && $assessmentsSatisfied);

        $reasonKey = null;
        $reason = null;
        if (!$canComplete) {
            if (!$assessmentsSatisfied) {
                $reasonKey = 'assessment';
            } elseif (!$watchSatisfied) {
                $reasonKey = 'watch';
            }

            $parts = [];
            if (!$assessmentsSatisfied) {
                $pendingTitles = collect($assessments)
                    ->where('satisfied', false)
                    ->pluck('title')
                    ->filter()
                    ->implode(', ');
                $parts[] = $pendingTitles !== ''
                    ? "សូមបញ្ចប់ ឬដាក់ស្នើកម្រងសំណួរ/កិច្ចការ ({$pendingTitles}) ជាមុនសិន។ (Please submit or pass the required quiz/assignment first.)"
                    : 'សូមបញ្ចប់ ឬដាក់ស្នើកម្រងសំណួរ/កិច្ចការដែលត្រូវការជាមុនសិន។ (Please submit or pass the required quiz/assignment first.)';
            }
            if (!$watchSatisfied) {
                $parts[] = "សូមទស្សនាវីដេអូយ៉ាងតិច 90% (យ៉ាងតិច {$requiredSeconds} វិនាទី) មុននឹងបញ្ចប់មេរៀន។ (Please watch at least 90% of the video before completing.)";
            }
            $reason = implode(' ', $parts);
        }

        return [
            'has_video' => $hasVideo,
            'duration_seconds' => $durationSeconds,
            'watched_seconds' => $watchedSeconds,
            'watched_percent' => max(0, min(100, $watchedPercent)),
            'watch_required_percent' => self::WATCH_REQUIRED_PERCENT,
            'required_seconds' => $requiredSeconds,
            'watch_satisfied' => $watchSatisfied,
            'assessments' => $assessments,
            'assessments_satisfied' => $assessmentsSatisfied,
            'can_complete' => $canComplete,
            'reason_key' => $reasonKey,
            'reason' => $reason,
        ];
    }

    /**
     * Published quizzes/assignments linked to this lesson (explicit lesson_id, module scope, or lesson type fallback).
     */
    public function linkedAssessments(User $user, Course $course, Lesson $lesson): array
    {
        try {
            if (!Schema::hasTable('quizzes')) {
                return [];
            }

            // Work the student cannot open must not hold the lesson back.
            $quizzes = $this->linkedQuizzes($course, $lesson)->filter(fn (Quiz $quiz) => LessonWorkService::canOpen($user, $course, $quiz))->values();
            if ($quizzes->isEmpty()) {
                return [];
            }

            $quizIds = $quizzes->pluck('id')->all();

            $attemptsByQuiz = Schema::hasTable('quiz_attempts')
                ? QuizAttempt::where('user_id', $user->id)
                    ->whereIn('quiz_id', $quizIds)
                    ->get()
                    ->groupBy('quiz_id')
                : collect();

            $submissionsByQuiz = Schema::hasTable('assignment_submissions')
                ? AssignmentSubmission::where('user_id', $user->id)
                    ->whereIn('quiz_id', $quizIds)
                    ->get()
                    ->groupBy('quiz_id')
                : collect();

            return $quizzes->map(function (Quiz $quiz) use ($attemptsByQuiz, $submissionsByQuiz) {
                $type = strtolower((string) ($quiz->type ?? 'practice'));
                $isAssignment = in_array($type, ['assignment', 'homework', 'project'], true);
                $passingScore = $quiz->passing_score !== null ? (float) $quiz->passing_score : 50.0;

                if ($isAssignment) {
                    $satisfied = $submissionsByQuiz->get($quiz->id, collect())->contains(function ($s) use ($passingScore) {
                        if (!empty($s->submitted_at)) {
                            return true;
                        }
                        if (in_array(strtolower((string) ($s->status ?? '')), ['submitted', 'graded', 'completed', 'passed'], true)) {
                            return true;
                        }
                        return $s->score !== null && (float) $s->score >= $passingScore;
                    });
                } else {
                    $satisfied = $attemptsByQuiz->get($quiz->id, collect())->contains(function ($a) use ($passingScore) {
                        if (!empty($a->submitted_at)) {
                            return true;
                        }
                        if (!empty($a->passed)) {
                            return true;
                        }
                        return $a->score !== null && (float) $a->score >= $passingScore;
                    });
                }

                return [
                    'id' => (int) $quiz->id,
                    'quiz_id' => (int) $quiz->id,
                    'title' => $quiz->title,
                    'type' => $type,
                    'is_assignment' => $isAssignment,
                    'passing_score' => $passingScore,
                    'satisfied' => $satisfied,
                    'href' => $isAssignment ? "/student/assignments/{$quiz->id}" : "/student/quiz/{$quiz->id}",
                ];
            })->values()->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    protected function linkedQuizzes(Course $course, Lesson $lesson): Collection
    {
        $hasLessonCol = $this->quizzesHaveLessonId();
        $lessonType = strtolower((string) ($lesson->type ?? ''));
        $base = Quiz::where('course_id', $course->id)->where('status', 'published')->withCount('questions');

        $quizzes = (clone $base)
            ->where(function ($q) use ($lesson, $hasLessonCol) {
                $hasCondition = false;

                if ($hasLessonCol) {
                    $q->where('lesson_id', $lesson->id);
                    $hasCondition = true;
                }

                if ($lesson->module_id) {
                    if ($hasLessonCol) {
                        $q->orWhere(function ($mq) use ($lesson) {
                            $mq->whereNull('lesson_id')->where('module_id', $lesson->module_id);
                        });
                    } elseif ($hasCondition) {
                        $q->orWhere('module_id', $lesson->module_id);
                    } else {
                        $q->where('module_id', $lesson->module_id);
                    }
                    $hasCondition = true;
                }

                if (!$hasCondition) {
                    $q->whereRaw('1 = 0');
                }
            })
            ->orderBy('id')
            ->get();

        if ($quizzes->isEmpty() && in_array($lessonType, ['quiz', 'assignment'], true)) {
            $fallback = (clone $base)->where('type', $lessonType === 'assignment' ? 'assignment' : '!=', 'assignment');

            if ($hasLessonCol) {
                $fallback->whereNull('lesson_id');
            }
            if ($lesson->module_id) {
                $fallback->whereNull('module_id');
            }

            $quizzes = $fallback->orderBy('id')->get();
        }

        return $quizzes;
    }

    protected function quizzesHaveLessonId(): bool
    {
        if ($this->quizzesHaveLessonId === null) {
            try {
                $this->quizzesHaveLessonId = Schema::hasColumn('quizzes', 'lesson_id');
            } catch (\Throwable $e) {
                $this->quizzesHaveLessonId = false;
            }
        }

        return $this->quizzesHaveLessonId;
    }
}
