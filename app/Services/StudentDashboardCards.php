<?php

namespace App\Services;

use App\Models\AssignmentSubmission;
use App\Models\Deadline;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\TeacherSchedule;
use App\Models\User;
use App\Support\LocalTime;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * The Student Dashboard cards that need their own data: work not handed in yet, the next
 * deadlines, today's classes and the lesson worth reviewing. One query per table, because
 * every query costs a round-trip to the remote database.
 */
class StudentDashboardCards
{
    /** A last score under this is worth a review. */
    private const REVIEW_BELOW = 80;

    /** The sidebar shows this count on every page without a query of its own. */
    public static function pendingCacheKey(int $userId): string
    {
        return "student.{$userId}.pending_assignments";
    }

    /** @param Collection<int, Enrollment> $enrollments with `course` loaded */
    public function build(User $user, Collection $enrollments): array
    {
        $cards = ['pendingAssignments' => 0, 'deadlines' => [], 'todaySchedule' => [], 'review' => null];
        $courses = $enrollments->pluck('course')->filter()->keyBy('id');

        try {
            $cards['todaySchedule'] = $this->todaySchedule($user, $enrollments);
        } catch (\Throwable $e) {
            Log::warning('Dashboard schedule card failed: ' . $e->getMessage());
        }

        if ($courses->isEmpty()) {
            return $cards;
        }

        try {
            $quizzes = Quiz::whereIn('course_id', $courses->keys())
                ->where(fn ($q) => $q->where('status', 'published')->orWhereNull('status'))
                ->get(['id', 'course_id', 'lesson_id', 'title', 'type'])
                ->keyBy('id');
            // Students can only open assignments of their own major (AssignmentController), so others are left out.
            $closed = $quizzes->filter(fn ($quiz) => $quiz->type === 'assignment'
                && $user->major_id
                && (int) $courses[$quiz->course_id]->major_id !== (int) $user->major_id);
            $handedIn = AssignmentSubmission::where('user_id', $user->id)
                ->whereIn('quiz_id', $quizzes->keys())
                ->where('status', '!=', 'draft')
                ->pluck('quiz_id')->flip();
            // Newest first, so the first row of each quiz is its latest result.
            $latest = QuizAttempt::where('user_id', $user->id)
                ->whereIn('quiz_id', $quizzes->keys())
                ->whereNotNull('submitted_at')
                ->orderByDesc('submitted_at')->orderByDesc('id')
                ->get(['id', 'quiz_id', 'score'])
                ->unique('quiz_id')->keyBy('quiz_id');

            $cards['pendingAssignments'] = $quizzes
                ->filter(fn ($quiz) => $quiz->type === 'assignment' && !$handedIn->has($quiz->id) && !$closed->has($quiz->id))
                ->count();
            $cards['review'] = $this->review($quizzes, $latest, $courses);
            $cards['deadlines'] = $this->deadlines($enrollments, $quizzes, $handedIn->union($latest)->union($closed), $courses);
        } catch (\Throwable $e) {
            Log::warning('Dashboard work cards failed: ' . $e->getMessage());
        }

        Cache::put(self::pendingCacheKey($user->id), $cards['pendingAssignments'], 600);

        return $cards;
    }

    /** The next three deadlines. $settled: quizzes handed in, taken, or closed to this student, by id. */
    private function deadlines(Collection $enrollments, Collection $quizzes, Collection $settled, Collection $courses): array
    {
        $activeIds = $enrollments->where('status', 'active')->pluck('course_id');
        if ($activeIds->isEmpty()) {
            return [];
        }
        $today = now(LocalTime::TIMEZONE)->startOfDay();

        return Deadline::whereIn('course_id', $activeIds)
            ->where('due_at', '>=', now())
            ->where(fn ($q) => $q->whereNull('status')->orWhereIn('status', ['active', 'extended']))
            ->orderBy('due_at')
            ->get(['id', 'course_id', 'linked_type', 'linked_id', 'title', 'due_at'])
            ->reject(fn ($d) => $d->linked_type === 'quiz' && $settled->has($d->linked_id))
            ->unique(fn ($d) => implode('|', [$d->course_id, $d->linked_type, $d->linked_id, $d->title]))
            ->take(3)
            ->map(function ($d) use ($quizzes, $courses, $today) {
                $due = LocalTime::fromUtc($d->due_at);
                $quiz = $d->linked_type === 'quiz' ? $quizzes->get($d->linked_id) : null;
                $isQuiz = $quiz ? $quiz->type !== 'assignment' : false;

                return [
                    'id'        => $d->id,
                    'kind'      => $isQuiz ? 'quiz' : 'assignment',
                    'title'     => $d->title,
                    'course'    => $courses[$d->course_id]->title,
                    'course_km' => $courses[$d->course_id]->title_kh ?: $courses[$d->course_id]->title,
                    'days'      => (int) $today->diffInDays($due->copy()->startOfDay()),
                    'time'      => $due->format('H:i'),
                    'href'      => !$quiz ? '/student/assignments' : ($isQuiz ? "/student/quiz/{$quiz->id}" : "/student/assignments/{$quiz->id}"),
                ];
            })
            ->values()->all();
    }

    /** Today's classes in Cambodia time, the same ones the Calendar page lists. */
    private function todaySchedule(User $user, Collection $enrollments): array
    {
        $courseIds = $enrollments->pluck('course_id');
        if ($courseIds->isEmpty() && !$user->major_id) {
            return [];
        }
        $start = now(LocalTime::TIMEZONE)->startOfDay();

        return TeacherSchedule::with('course:id,title,title_kh')
            ->where(function ($q) use ($courseIds, $user) {
                $q->whereIn('course_id', $courseIds);
                if ($user->major_id) {
                    $q->orWhere('major_id', $user->major_id);
                }
            })
            ->whereIn('type', ['live_class', 'qa_session', 'office_hour', 'exam'])
            ->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', ['cancelled', 'deleted']))
            ->whereBetween('start_at', [$start->copy()->utc(), $start->copy()->endOfDay()->utc()])
            ->orderBy('start_at')
            ->get(['id', 'course_id', 'title', 'start_at', 'end_at', 'location_type', 'room_number'])
            ->unique(fn ($s) => $s->course_id . '|' . $s->title . '|' . $s->start_at)
            ->take(4)
            ->map(fn ($s) => [
                'id'       => $s->id,
                'title'    => $s->course?->title ?: $s->title,
                'title_km' => $s->course?->title_kh ?: ($s->course?->title ?: $s->title),
                'start'    => LocalTime::fromUtc($s->start_at)->format('H:i'),
                'end'      => LocalTime::fromUtc($s->end_at)?->format('H:i'),
                'room'     => $s->room_number,
                'online'   => !in_array($s->location_type, ['campus', 'offline', 'room'], true),
            ])
            ->values()->all();
    }

    /** The quiz whose latest score is the lowest, when that score asks for a review. */
    private function review(Collection $quizzes, Collection $latest, Collection $courses): ?array
    {
        $attempt = $latest
            ->filter(fn ($a) => $a->score !== null && (float) $a->score < self::REVIEW_BELOW)
            ->sortBy(fn ($a) => (float) $a->score)
            ->first();
        if (!$attempt) {
            return null;
        }
        $quiz = $quizzes[$attempt->quiz_id];
        $course = $courses[$quiz->course_id];

        return [
            'attempt_id' => $attempt->id,
            'course_id'  => $course->id,
            'title'      => $quiz->title,
            'course'     => $course->title,
            'course_km'  => $course->title_kh ?: $course->title,
            'score'      => (int) round((float) $attempt->score),
            'href'       => $quiz->lesson_id
                ? "/student/my-courses/{$course->id}/lessons/{$quiz->lesson_id}"
                : "/student/courses/{$course->id}/overview",
        ];
    }
}
