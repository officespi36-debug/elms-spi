<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Major;
use App\Models\Notification;
use App\Models\User;
use App\Support\Programs;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class EnrollmentService
{
    /** From here on (20:59 in Cambodia) joining a course of another program asks first, so a later enrolment is meant. */
    public const ASKED_SINCE = '2027-01-02 13:59:00';

    /** Why a student cannot join this course by themselves right now, or null when they can. */
    public function closedReason(Course $course): ?string
    {
        $km = app()->getLocale() === 'km';
        if (!($course->is_open ?? true)) {
            return $km ? 'ការចុះឈ្មោះសម្រាប់វគ្គនេះត្រូវបានបិទ។' : 'Enrollment is closed for this course.';
        }
        $full = $course->max_students !== null
            && Enrollment::where('course_id', $course->id)->whereIn('status', ['active', 'completed'])->count() >= (int) $course->max_students;

        return $full ? ($km ? 'វគ្គនេះមានសិស្សពេញចំនួនហើយ។' : 'This course has reached its maximum enrollment.') : null;
    }

    /**
     * Takes students out of courses of other programs that nobody chose for them. The Dashboard once enrolled
     * everybody without a major in every course. Courses that the student, a teacher, the office or a payment
     * chose stay, and so does every course with a finished lesson, a quiz, handed-in work or a certificate.
     * With $ownChoice, courses the student joined but never worked in are left too: a student who has just got a
     * program starts with the courses of that program only.
     * With $before, every older enrolment counts, whoever made it and whatever its status says: only real work
     * (a finished lesson, a handed-in quiz or assignment, a certificate) or a payment keeps the course.
     * The record is only cancelled: the progress is kept and the student can join again from the catalogue.
     *
     * @return int how many enrolments were cancelled
     */
    public function leaveOtherPrograms(?int $studentId = null, bool $ownChoice = false, ?string $before = null): int
    {
        $rows = DB::table('enrollments as e')
            ->join('users as u', 'u.id', '=', 'e.student_id')->join('courses as c', 'c.id', '=', 'e.course_id')
            ->where('u.role', 'student')->whereNotNull('u.major_id')->whereNotNull('c.major_id')
            ->when($before, fn ($q) => $q->whereIn('e.status', ['active', 'completed'])
                ->where(fn ($q) => $q->whereNull('e.enrolled_at')->orWhere('e.enrolled_at', '<', $before))
                ->where(fn ($q) => $q->whereNull('e.source')->orWhere('e.source', '!=', 'payment'))
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('payments as p')->whereColumn('p.student_id', 'e.student_id')->whereColumn('p.course_id', 'e.course_id')->where('p.status', 'paid')))
            ->unless($before, fn ($q) => $q->where('e.status', 'active')->where(fn ($q) => $q
                ->where(fn ($q) => $q->whereNull('e.enrolled_by')->where(fn ($q) => $q->whereIn('e.source', ['system', 'manual'])->orWhereNull('e.source')))
                ->when($ownChoice, fn ($q) => $q->orWhere(fn ($q) => $q->where('e.source', 'self')
                    ->where(fn ($q) => $q->whereNull('e.enrolled_by')->orWhereColumn('e.enrolled_by', 'e.student_id'))))))
            ->when($studentId, fn ($q) => $q->where('e.student_id', $studentId))
            ->get(['e.id', 'e.student_id', 'e.course_id', 'u.major_id as own', 'c.major_id as major'])
            ->filter(fn ($row) => ! in_array((int) $row->major, Programs::peers((int) $row->own), true));
        if ($rows->isEmpty()) {
            return 0;
        }

        $students = $rows->pluck('student_id')->unique()->all();
        $worked = collect()
            ->concat(DB::table('lesson_progress as p')->join('lessons as l', 'l.id', '=', 'p.lesson_id')->leftJoin('modules as m', 'm.id', '=', 'l.module_id')
                ->whereIn('p.user_id', $students)->whereNotNull('p.completed_at')->distinct()
                ->get(['p.user_id as student', DB::raw('COALESCE(l.course_id, m.course_id) as course')]))
            ->concat(DB::table('quiz_attempts as a')->join('quizzes as q', 'q.id', '=', 'a.quiz_id')
                ->whereIn('a.user_id', $students)->whereNotNull('a.submitted_at')->distinct()->get(['a.user_id as student', 'q.course_id as course']))
            ->concat(DB::table('assignment_submissions as s')->join('quizzes as q', 'q.id', '=', 's.quiz_id')
                ->whereIn('s.user_id', $students)->where('s.status', '!=', 'draft')->distinct()->get(['s.user_id as student', 'q.course_id as course']))
            ->concat(DB::table('certificates')->whereIn('student_id', $students)->distinct()->get(['student_id as student', 'course_id as course']))
            ->mapWithKeys(fn ($row) => ["{$row->student}:{$row->course}" => true]);
        $rows = $rows->reject(fn ($row) => $worked->has("{$row->student_id}:{$row->course_id}"));

        foreach ($rows->pluck('id')->chunk(500) as $ids) {
            Enrollment::whereIn('id', $ids)->update(['status' => 'cancelled']);
        }
        foreach ($rows as $row) {
            Cache::forget("student_course_overview_{$row->student_id}_{$row->course_id}_v1");
        }
        foreach ($rows->pluck('student_id')->unique() as $id) {
            Cache::forget("student.{$id}.new_enrollments");
            Cache::forget("student.{$id}.enrolled_count");
            Cache::forget("student_learning_content_{$id}_v1");
            Cache::forget("student.{$id}.continue_recommended");
            app(LearningActivityService::class)->invalidateUserCache((int) $id);
            app(DashboardAnalyticsService::class)->invalidateUserCache((int) $id);
        }

        return $rows->count();
    }

    /**
     * Canonical Enrollment Method across all entry points.
     *
     * Sources:
     * - 'self': Student enrolls themselves (free course, auto-view)
     * - 'teacher': Assigned by Course Instructor (course.teacher_id === actor.id)
     * - 'admin': Assigned by Administrator (actor.role === 'admin')
     * - 'payment': Activated upon successful student payment verification
     * - 'import': Imported from bulk registration/system migration
     */
    public function enroll(
        User $student,
        Course $course,
        string $source = 'self',
        ?User $actor = null,
        ?string $semester = null
    ): Enrollment {
        // 1. Authorization check
        if ($source === 'teacher') {
            if (!$actor || $actor->role !== 'teacher') {
                abort(403, 'Only teachers can perform teacher enrollment.');
            }
            if ((int)$course->teacher_id !== (int)$actor->id) {
                abort(403, 'Teachers can only enroll students into their own courses.');
            }
        } elseif ($source === 'admin') {
            if (!$actor || $actor->role !== 'admin') {
                abort(403, 'Only administrators can perform admin enrollment.');
            }
        }

        return DB::transaction(function () use ($student, $course, $source, $actor, $semester) {
            $existing = Enrollment::where('student_id', $student->id)
                ->where('course_id', $course->id)
                ->first();

            $semesterVal = $semester ?: ($course->semester ?: (app(StudyTermService::class)->current() ?? 'Semester 1'));

            if ($existing) {
                $isFreeSelfReactivation = ($source === 'self' && (float) ($course->price ?? 0) <= 0);
                // Reactivate inactive/withdrawn/pending enrollment when free self-enroll or admin/teacher/payment activation
                if (
                    !in_array($existing->status, ['active', 'completed'], true)
                    && (in_array($source, ['payment', 'admin', 'teacher'], true) || $isFreeSelfReactivation)
                ) {
                    $existing->status = 'active';
                    $existing->enrolled_at = now();
                    $existing->source = $source;
                    if ($actor) {
                        $existing->enrolled_by = $actor->id;
                    }
                    $existing->seen_at = ($source === 'self') ? now() : null;
                    $existing->save();

                    Cache::forget("student.{$student->id}.new_enrollments");
                    Cache::forget("student.{$student->id}.enrolled_count");
                    app(DashboardAnalyticsService::class)->invalidateUserCache($student->id);
                    if ($source !== 'self') {
                        $this->sendNotification($student, $course, $source, $actor, $semesterVal);
                    }
                }
                return $existing;
            }

            // Determine status
            $isPaidSelf = ($course->is_paid && (float)$course->price > 0 && $source === 'self');
            $status = $isPaidSelf ? 'pending_payment' : 'active';

            // Determine enrolled_by
            $enrolledById = null;
            if ($source === 'self') {
                $enrolledById = $student->id;
            } elseif ($actor) {
                $enrolledById = $actor->id;
            }

            // Determine seen_at:
            // Self-enrolled is immediately seen; third-party enrollment (teacher/admin/payment) is unseen (null)
            $seenAt = ($source === 'self') ? now() : null;

            $enrollment = Enrollment::create([
                'student_id'  => $student->id,
                'course_id'   => $course->id,
                'semester'    => $semesterVal,
                'status'      => $status,
                'enrolled_at' => $status === 'active' ? now() : null,
                'enrolled_by' => $enrolledById,
                'source'      => $source,
                'seen_at'     => $seenAt,
            ]);

            Cache::forget("student.{$student->id}.new_enrollments");
            Cache::forget("student.{$student->id}.enrolled_count");
            app(DashboardAnalyticsService::class)->invalidateUserCache($student->id);

            // Send notification for third-party enrollments
            if ($status === 'active' && $source !== 'self') {
                $this->sendNotification($student, $course, $source, $actor, $semesterVal);
            }

            // Notify teacher when student newly self-enrolls into an active course
            if ($status === 'active' && $source === 'self') {
                $teacher = $course->teacher;
                if ($teacher && (int) $teacher->id !== (int) $student->id) {
                    try {
                        $teacher->notify(new \App\Notifications\TeacherStudentJoined($student, $course, $enrollment));
                    } catch (\Throwable $e) {
                        // Non-blocking notification fallback
                    }
                }
            }

            return $enrollment;
        });
    }

    /**
     * Send in-app notification to student using existing notification infrastructure.
     */
    protected function sendNotification(
        User $student,
        Course $course,
        string $source,
        ?User $actor,
        string $semester
    ): void {
        try {
            if (!class_exists(Notification::class)) {
                return;
            }

            $actorName = $actor?->name ?: 'គ្រូឧទ្ទេស/អ្នកគ្រប់គ្រង';
            $courseUrl = "/student/courses/{$course->id}/overview";

            if ($source === 'teacher') {
                $title = 'វគ្គសិក្សាថ្មីត្រូវបានបញ្ចូល (New Course Added)';
                $message = "លោកគ្រូ/អ្នកគ្រូ '{$actorName}' បានចុះឈ្មោះអ្នកចូលរៀនវគ្គ '{$course->title}' ({$semester})។ [url:{$courseUrl}]";
            } elseif ($source === 'admin') {
                $title = 'ការចុះឈ្មោះវគ្គសិក្សាជោគជ័យ (Admin Enrollment)';
                $message = "អ្នកគ្រប់គ្រង '{$actorName}' បានចុះឈ្មោះអ្នកចូលរៀនវគ្គ '{$course->title}' ({$semester})។ [url:{$courseUrl}]";
            } elseif ($source === 'payment') {
                $title = 'ការទូទាត់ជោគជ័យ និងទទួលបានវគ្គសិក្សា (Payment Verified)';
                $message = "ការទូទាត់សម្រាប់វគ្គ '{$course->title}' ទទួលបានជោគជ័យ! អ្នកអាចចាប់ផ្តើមរៀនបានឥឡូវនេះ។ [url:{$courseUrl}]";
            } else {
                $title = 'ការចុះឈ្មោះវគ្គសិក្សាជោគជ័យ (New Course Enrolled)';
                $message = "អ្នកត្រូវបានចុះឈ្មោះចូលរៀនវគ្គ '{$course->title}' ({$semester}) រួចរាល់។ [url:{$courseUrl}]";
            }

            Notification::create([
                'title'   => $title,
                'message' => $message,
                'target'  => "user:{$student->id}",
            ]);

            Cache::forget("student_notif_payload_{$student->id}");
        } catch (\Throwable $e) {
            // Non-blocking notification fallback
        }
    }
}
