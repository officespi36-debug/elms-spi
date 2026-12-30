<?php

namespace App\Services;

use App\Database\CachedMySqlConnection;
use App\Models\CourseGradeRule;
use App\Models\Deadline;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The finished "My Results" page of one student, kept until something it shows has changed.
 *
 * Working it out takes about ten queries (1.4 s on production). Here one query returns a checksum of
 * everything of the student the page is made from: the values themselves and not only their dates,
 * because attendance has no dates and two changes can fall in one second. The shared tables (courses,
 * quizzes, grade rules, ...) carry their own versions, and the time counts where the page depends on it.
 */
class ResultsPageCache
{
    private const SECONDS = 6 * 3600;

    /** The shared tables the page reads. */
    private const SHARED = ['course_grade_rules', 'courses', 'deadlines', 'lessons', 'modules', 'questions', 'quizzes', 'semesters'];

    /**
     * @param  array<string, scalar|null>  $choice  what the student chose; each choice is kept for itself
     * @param  Closure(): array<string, mixed>  $build  plain arrays only: the cache does not restore objects
     * @return array<string, mixed>
     */
    public function remember(User $student, array $choice, Closure $build): array
    {
        $connection = DB::connection();
        if (! $connection instanceof CachedMySqlConnection) {
            return $build();
        }
        QuizSittingService::ready();
        CourseGradeRule::ready();

        try {
            // Read before the page is built: a change that happens meanwhile makes the kept page old.
            $stamp = md5(json_encode([$connection->sharedVersions(self::SHARED), $student->major_id, $this->closedDeadlines(), $this->checksum($student)]));
        } catch (\Throwable $e) {
            report($e);

            return $build();
        }
        $key = "student_results_page_v2_{$student->id}_".md5(json_encode($choice));
        $kept = Cache::get($key);
        if (is_array($kept) && $kept['stamp'] === $stamp) {
            return $kept['page'];
        }
        $page = $build();
        Cache::put($key, ['stamp' => $stamp, 'page' => $page], self::SECONDS);

        return $page;
    }

    /** A quiz can no longer be repeated once its closing date has passed. */
    private function closedDeadlines(): int
    {
        return Deadline::where('linked_type', 'quiz')->where('auto_lock', true)->get(['id', 'due_at', 'auto_lock'])
            ->filter(fn (Deadline $deadline) => StudentAssignmentService::closed($deadline))->count();
    }

    /** @return array<string, mixed> */
    private function checksum(User $student): array
    {
        $sum = fn (array $columns) => "CONCAT(COUNT(*), ':', COALESCE(SUM(CRC32(CONCAT_WS('|', "
            .implode(', ', array_map(fn ($column) => "COALESCE({$column}, '~')", $columns)).'))), 0))';
        $parts = [
            'enrolled' => [$sum(['id', 'course_id', 'status', 'semester', 'enrolled_at', 'created_at']), 'enrollments WHERE student_id = ?'],
            'attempts' => [$sum(['id', 'quiz_id', 'score', 'passed', 'attempt_number', 'started_at', 'submitted_at', 'feedback', 'updated_at']), 'quiz_attempts WHERE user_id = ?'],
            'marks' => [$sum(['a.id', 'a.points_earned', 'a.is_correct']), 'quiz_attempt_answers a JOIN quiz_attempts t ON t.id = a.attempt_id WHERE t.user_id = ?'],
            'work' => [$sum(['id', 'quiz_id', 'score', 'status', 'feedback', 'submitted_at', 'graded_at', 'updated_at']), 'assignment_submissions WHERE user_id = ?'],
            'sittings' => [$sum(['id', 'quiz_id', 'extra_tries', 'started_at', 'ends_at']), 'quiz_sittings WHERE user_id = ?'],
            'lessons' => [$sum(['lesson_id', 'completed_at']), 'lesson_progress WHERE user_id = ?'],
            'attendance' => [$sum(['r.id', 'r.status', 's.course_id']), 'attendance_records r JOIN attendance_sessions s ON s.id = r.session_id WHERE r.student_id = ?'],
            'certificates' => [$sum(['id', 'course_id', 'status', 'certificate_number', 'verification_code']), 'certificates WHERE student_id = ?'],
            'official' => [$sum(['id', 'gpa', 'total_credits']), 'academic_records WHERE user_id = ?'],
            // A try whose time ran out has to be handed in, which building the page does.
            'time_over' => ['COUNT(*)', 'quiz_sittings WHERE user_id = ? AND started_at IS NOT NULL AND ends_at < ?'],
        ];
        $sql = collect($parts)->map(fn ($part, $name) => "(SELECT {$part[0]} FROM {$part[1]}) AS {$name}")->implode(', ');

        return (array) DB::selectOne("SELECT {$sql}", [...array_fill(0, count($parts), $student->id), QuizSittingService::overBefore()]);
    }
}
