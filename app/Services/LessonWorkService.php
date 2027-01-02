<?php

namespace App\Services;

use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Deadline;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Support\LocalTime;
use Illuminate\Support\Facades\Log;

/** The quizzes and assignments of one course as the student stands with them, shown on the lesson page. */
class LessonWorkService
{
    public function __construct(private QuizSittingService $sittings) {}

    /** @return list<array<string, mixed>> Work of this lesson first, then the rest of the course. */
    public function forLesson(User $user, Course $course, Lesson $lesson): array
    {
        try {
            QuizSittingService::ready();
            $all = Quiz::where('course_id', $course->id)->where('status', 'published')
                ->where('title', '!=', 'General Question Bank Vault')
                ->withCount('questions')->orderBy('id')->get()
                ->filter(fn (Quiz $quiz) => self::canOpen($user, $course, $quiz))->values();
            if ($all->isEmpty()) {
                return [];
            }

            $ids = $all->pluck('id');
            $sent = AssignmentSubmission::where('user_id', $user->id)->whereIn('quiz_id', $ids)->oldest('id')->get()->keyBy('quiz_id');
            $attempts = QuizAttempt::where('user_id', $user->id)->whereIn('quiz_id', $ids)
                ->get(['id', 'quiz_id', 'score', 'passed', 'submitted_at'])->groupBy('quiz_id');
            $deadlines = Deadline::where('linked_type', 'quiz')->whereIn('linked_id', $ids)->oldest('id')->get()->keyBy('linked_id');
            $open = $this->sittings->ofStudent($user);

            return $all->map(function (Quiz $quiz) use ($lesson, $sent, $attempts, $deadlines, $open) {
                $deadline = $deadlines->get($quiz->id);
                $row = [
                    'id' => $quiz->id,
                    'title' => $quiz->title,
                    'here' => $quiz->lesson_id ? (int) $quiz->lesson_id === (int) $lesson->id : $quiz->module_id && (int) $quiz->module_id === (int) $lesson->module_id,
                ];

                if (self::isAssignment($quiz)) {
                    $submission = $sent->get($quiz->id);
                    $state = StudentAssignmentService::state($submission);
                    $closed = StudentAssignmentService::closed($deadline);

                    return $row + [
                        'kind' => 'assignment',
                        'href' => "/student/assignments/{$quiz->id}",
                        'state' => $closed && in_array($state, ['todo', 'draft'], true) ? 'closed' : $state,
                        'due_at' => LocalTime::fromUtc($deadline?->due_at)?->toIso8601String(),
                        'score' => $state === 'graded' && $submission->score !== null ? (float) $submission->score : null,
                    ];
                }

                $mine = $attempts->get($quiz->id, collect());
                $status = QuizSittingService::describe($quiz, $open->get($quiz->id), $mine->count(), $deadline, (int) $quiz->questions_count);
                $best = $mine->whereNotNull('score')->max('score');

                return $row + [
                    'kind' => in_array($quiz->type, ['pre_test', 'post_test'], true) ? $quiz->type : 'quiz',
                    'href' => "/student/quiz/{$quiz->id}",
                    'state' => $status['state'],
                    'due_at' => $status['due']?->toIso8601String(),
                    'opens_at' => $status['opens']?->toIso8601String(),
                    'score' => $best === null ? null : (float) $best,
                    'passed' => $mine->contains('passed', true),
                    'waiting' => $mine->contains(fn ($try) => $try->submitted_at && $try->score === null),
                    'questions' => (int) $quiz->questions_count,
                    'minutes' => (int) $quiz->time_limit_minutes,
                    'used' => $mine->count(),
                    'limit' => $status['limit'],
                ];
            })->sortBy(fn (array $row) => $row['here'] ? 0 : 1)->values()->all();
        } catch (\Throwable $e) {
            Log::error('Lesson work could not be read', ['course' => $course->id, 'error' => $e->getMessage()]);

            return [];
        }
    }

    public static function isAssignment(Quiz $quiz): bool
    {
        return in_array(strtolower((string) $quiz->type), ['assignment', 'homework', 'project'], true);
    }

    /** A quiz without questions cannot be taken, and assignments open only for students of the course's program. */
    public static function canOpen(User $user, Course $course, Quiz $quiz): bool
    {
        return self::isAssignment($quiz)
            ? \App\Support\Programs::opens((int) $user->major_id, (int) $course->major_id)
            : $quiz->questions_count > 0;
    }
}
