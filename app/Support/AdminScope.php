<?php

namespace App\Support;

use App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as Query;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Keeps an administrator of one faculty inside that faculty: every Eloquent query of the request sees
 * only its departments, majors, courses, students and teachers. Switched on by the GuardAdmin middleware.
 */
class AdminScope
{
    /** Models that hang on a course through course_id. */
    private const BY_COURSE = [
        Models\Enrollment::class, Models\Payment::class, Models\Module::class, Models\CourseApprovalHistory::class,
        Models\CourseReview::class, Models\CourseVideo::class, Models\CourseMaterial::class, Models\Deadline::class,
        Models\TeacherSchedule::class, Models\DiscussionThread::class, Models\StudentQuestion::class,
        Models\LearningSession::class, Models\LearningActivity::class, Models\AiGeneratedContent::class,
        Models\LabIntegration::class, Models\Certificate::class, Models\CertificateNomination::class, Models\AttendanceRequest::class,
    ];

    /** Models that hang on a quiz. */
    private const BY_QUIZ = [Models\Question::class, Models\QuizAttempt::class, Models\AssignmentSubmission::class];

    /** Models that hang on a person => the column. */
    private const BY_USER = [
        Models\SupportTicket::class => 'student_id',
        Models\ProfileChangeRequest::class => 'user_id',
    ];

    /** Fields a form may send => the model the id must belong to, within the faculty. */
    private const INPUTS = [
        'faculty_id' => Models\Faculty::class,
        'department_id' => Models\Department::class,
        'major_id' => Models\Major::class,
        'subject_id' => Models\Subject::class,
        'course_id' => Models\Course::class,
        'module_id' => Models\Module::class,
        'lesson_id' => Models\Lesson::class,
        'quiz_id' => Models\Quiz::class,
        'student_id' => Models\User::class,
        'teacher_id' => Models\User::class,
        'user_id' => Models\User::class,
    ];

    public static function start(int $facultyId, int $adminId, bool $viewing): void
    {
        // Shared caches hold the whole institution, so a page is drawn from a private, empty one.
        // A change keeps the shared one, because it has to clear the lists others see.
        if ($viewing) {
            Cache::setDefaultDriver('array');
        }

        $departments = fn (): Query => DB::table('departments')->select('id')->where('faculty_id', $facultyId);
        $majors = fn (): Query => DB::table('majors')->select('id')->whereIn('department_id', $departments());
        $courses = fn (): Query => DB::table('courses')->select('id')->whereIn('major_id', $majors());
        $modules = fn (): Query => DB::table('modules')->select('id')->whereIn('course_id', $courses());
        // Some lessons have no course of their own, only a module.
        $lessons = fn (): Query => DB::table('lessons')->select('id')->where(fn ($q) => $q
            ->whereIn('course_id', $courses())
            ->orWhere(fn ($q) => $q->whereNull('course_id')->whereIn('module_id', $modules())));
        $quizzes = fn (): Query => DB::table('quizzes')->select('id')->where(fn ($q) => $q
            ->whereIn('course_id', $courses())
            ->orWhere(fn ($q) => $q->whereNull('course_id')->where(fn ($q) => $q
                ->whereIn('module_id', $modules())->orWhereIn('lesson_id', $lessons()))));
        $people = fn (): Query => DB::table('users')->select('id')->where(fn ($q) => $q
            ->where(fn ($q) => $q->where('role', 'student')->where(fn ($q) => $q
                ->whereIn('major_id', $majors())
                ->orWhereIn('id', DB::table('enrollments')->select('student_id')->whereIn('course_id', $courses()))))
            // Teachers of this faculty, and those without any course yet, who can be given one.
            ->orWhere(fn ($q) => $q->where('role', 'teacher')->where(fn ($q) => $q
                ->whereIn('id', DB::table('courses')->select('teacher_id')->whereNotNull('teacher_id')->whereIn('major_id', $majors()))
                ->orWhereNotIn('id', DB::table('courses')->select('teacher_id')->whereNotNull('teacher_id')))));

        self::limit(Models\Faculty::class, 'id', fn () => [$facultyId]);
        self::limit(Models\Department::class, 'id', $departments);
        self::limit(Models\Major::class, 'id', $majors);
        self::limit(Models\Course::class, 'id', $courses);
        self::limit(Models\Lesson::class, 'id', $lessons);
        self::limit(Models\LessonProgress::class, 'lesson_id', $lessons);
        self::limit(Models\Quiz::class, 'id', $quizzes);
        self::limit(Models\AcademicRecord::class, 'major_id', $majors);
        self::limit(Models\CertificateVerificationLog::class, 'certificate_id',
            fn () => DB::table('certificates')->select('id')->whereIn('course_id', $courses()));
        self::limit(Models\AuthLog::class, 'user_id', fn () => [$adminId]);
        foreach (self::BY_COURSE as $model) {
            self::limit($model, 'course_id', $courses);
        }
        foreach (self::BY_QUIZ as $model) {
            self::limit($model, 'quiz_id', $quizzes);
        }
        foreach (self::BY_USER as $model => $column) {
            self::limit($model, $column, $people);
        }

        Models\Subject::addGlobalScope('faculty', fn (Builder $query) => $query->where(fn ($q) => $q
            ->whereIn('subjects.major_id', $majors())
            ->orWhere(fn ($q) => $q->whereNull('subjects.major_id')->whereIn('subjects.department_id', $departments()))));
        Models\User::addGlobalScope('faculty', fn (Builder $query) => $query->where(fn ($q) => $q
            ->where('users.id', $adminId)->orWhereIn('users.id', $people())));
    }

    /** Whether the records named in the address and the form belong to the faculty. */
    public static function covers(Request $request): bool
    {
        foreach ($request->route()?->parameters() ?? [] as $value) {
            // Read before the limits were on, so look again.
            if ($value instanceof Model && ! $value->newQuery()->whereKey($value->getKey())->exists()) {
                return false;
            }
        }

        $wanted = [];
        if (! $request->isMethodSafe()) {
            self::collect($request->all(), $wanted);
        }
        foreach ($wanted as $model => $ids) {
            $ids = array_values(array_unique($ids));
            if ($model::query()->whereKey($ids)->count() !== count($ids)) {
                return false;
            }
        }

        return true;
    }

    private static function limit(string $model, string $column, \Closure $allowed): void
    {
        $model::addGlobalScope('faculty', function (Builder $query) use ($column, $allowed) {
            $query->whereIn($query->getModel()->qualifyColumn($column), $allowed());
        });
    }

    /** Ids under the known field names, at any depth: course_id, course_ids[], rows[0][student_id]. */
    private static function collect(array $input, array &$wanted): void
    {
        foreach ($input as $field => $value) {
            $model = self::INPUTS[preg_replace('/_ids$/', '_id', (string) $field)] ?? null;
            foreach ($model ? (array) $value : [] as $id) {
                if (is_scalar($id) && ctype_digit((string) $id)) {
                    $wanted[$model][] = (int) $id;
                }
            }
            if (is_array($value)) {
                self::collect($value, $wanted);
            }
        }
    }
}
