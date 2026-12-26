<?php

namespace App\Services;

use App\Models\AssignmentSubmission;
use App\Models\Enrollment;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Everything one student has in enrolments, quiz attempts and handed-in work.
 *
 * The results page needs these rows for several parts. Asked for in one form, each is one query for
 * the whole page (see CachedMySqlConnection::once), and the parts pick what they need from it.
 */
class StudentRecords
{
    /** @param list<string>|null $statuses @return Collection<int, Enrollment> */
    public static function enrollments(User $student, ?array $statuses = ['active', 'completed']): Collection
    {
        $rows = Enrollment::where('student_id', $student->id)->oldest('id')->get();

        return $statuses === null ? $rows : $rows->whereIn('status', $statuses)->values();
    }

    /** @return Collection<int, QuizAttempt> */
    public static function attempts(User $student): Collection
    {
        return QuizAttempt::where('user_id', $student->id)->whereNotNull('submitted_at')->oldest('id')->get();
    }

    /** @return Collection<int, AssignmentSubmission> */
    public static function submissions(User $student): Collection
    {
        return AssignmentSubmission::where('user_id', $student->id)->oldest('id')->get();
    }
}
