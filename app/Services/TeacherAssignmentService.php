<?php

namespace App\Services;

use App\Models\AssignmentSubmission;
use App\Models\Deadline;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Support\LocalTime;
use Illuminate\Support\Collection;

/** The assignments of the given courses, and the work students handed in. */
class TeacherAssignmentService
{
    /** @return list<array<string, mixed>> Work waiting for a grade first, then the newest. */
    public static function for(Collection $courseIds, bool $withTeacher = false): array
    {
        $assignments = Quiz::whereIn('course_id', $courseIds)->where('type', 'assignment')
            ->with(['course:id,title,teacher_id', 'module:id,title', ...($withTeacher ? ['course.teacher:id,name'] : [])])->latest()->get();
        if ($assignments->isEmpty()) {
            return [];
        }

        $ids = $assignments->pluck('id');
        $count = fn ($query) => $query->selectRaw('quiz_id, count(*) as total')->groupBy('quiz_id')->pluck('total', 'quiz_id');
        $received = $count(AssignmentSubmission::whereIn('quiz_id', $ids)->where('status', '!=', 'draft'));
        $waiting = $count(AssignmentSubmission::whereIn('quiz_id', $ids)->waiting());
        $students = Enrollment::whereIn('course_id', $assignments->pluck('course_id')->unique())
            ->whereIn('status', ['active', 'completed'])
            ->selectRaw('course_id, count(distinct student_id) as total')->groupBy('course_id')->pluck('total', 'course_id');
        $deadlines = Deadline::where('linked_type', 'quiz')->whereIn('linked_id', $ids)->oldest('id')->get()->keyBy('linked_id');
        $briefs = StudentAssignmentService::briefNames($ids);

        return $assignments->map(fn (Quiz $quiz) => [
            'id' => $quiz->id,
            'title' => $quiz->title,
            'course_id' => $quiz->course_id,
            'course' => $quiz->course?->title,
            'teacher' => $withTeacher ? $quiz->course?->teacher?->name : null,
            'module' => $quiz->module?->title,
            'status' => $quiz->status,
            'module_id' => $quiz->module_id,
            'instructions' => $deadlines->get($quiz->id)?->message_kh,
            'closes' => (bool) $deadlines->get($quiz->id)?->auto_lock,
            'brief' => $briefs->get($quiz->id),
            'due_at' => LocalTime::fromUtc($deadlines->get($quiz->id)?->due_at)?->toIso8601String(),
            'received' => (int) ($received[$quiz->id] ?? 0),
            'waiting' => (int) ($waiting[$quiz->id] ?? 0),
            'students' => (int) ($students[$quiz->course_id] ?? 0),
        ])->sortByDesc(fn ($row) => $row['waiting'] > 0)->values()->all();
    }

    /** @return array<string, mixed> */
    public static function submission(AssignmentSubmission $row): array
    {
        return [
            'id' => $row->id,
            'student' => $row->user?->name,
            'student_code' => $row->user?->student_code,
            'state' => ['submitted' => 'waiting', 'returned' => 'returned'][StudentAssignmentService::state($row)] ?? 'graded',
            'answer' => $row->notes,
            'message' => $row->teacher_message,
            'link_url' => $row->link_url,
            'file' => StudentAssignmentService::file($row),
            'score' => $row->score === null ? null : (float) $row->score,
            'feedback' => $row->feedback,
            'submitted_at' => $row->submitted_at?->toIso8601String(),
            'graded_at' => $row->graded_at?->toIso8601String(),
        ];
    }
}
