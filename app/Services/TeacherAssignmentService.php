<?php

namespace App\Services;

use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Deadline;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Support\LocalTime;

/** The assignments of a teacher's own courses, and the work students handed in. */
class TeacherAssignmentService
{
    /** @return list<array<string, mixed>> Work waiting for a grade first, then the newest. */
    public static function for(int $teacherId): array
    {
        $courseIds = Course::where('teacher_id', $teacherId)->pluck('id');
        $assignments = Quiz::whereIn('course_id', $courseIds)->where('type', 'assignment')
            ->with(['course:id,title', 'module:id,title'])->latest()->get();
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
        $deadlines = Deadline::where('linked_type', 'quiz')->whereIn('linked_id', $ids)->get()->keyBy('linked_id');

        return $assignments->map(fn (Quiz $quiz) => [
            'id' => $quiz->id,
            'title' => $quiz->title,
            'course_id' => $quiz->course_id,
            'course' => $quiz->course?->title,
            'module' => $quiz->module?->title,
            'status' => $quiz->status,
            'instructions' => $deadlines->get($quiz->id)?->message_kh,
            'due_at' => LocalTime::fromUtc($deadlines->get($quiz->id)?->due_at)?->toIso8601String(),
            'received' => (int) ($received[$quiz->id] ?? 0),
            'waiting' => (int) ($waiting[$quiz->id] ?? 0),
            'students' => (int) ($students[$quiz->course_id] ?? 0),
        ])->sortByDesc(fn ($row) => $row['waiting'] > 0)->values()->all();
    }

    /** @return array<string, mixed> */
    public static function submission(AssignmentSubmission $row): array
    {
        $isWaiting = $row->status === 'submitted' && $row->score === null && $row->graded_at === null;

        return [
            'id' => $row->id,
            'student' => $row->user?->name,
            'student_code' => $row->user?->student_code,
            'state' => $isWaiting ? 'waiting' : ($row->status === 'returned' ? 'returned' : 'graded'),
            'answer' => $row->notes,
            'message' => $row->teacher_message,
            'link_url' => preg_match('#^https?://#i', (string) $row->link_url) ? $row->link_url : null,
            'file' => $row->file_path ? [
                'name' => $row->file_name ?: basename($row->file_path),
                'size' => $row->file_size,
                // Uploads do not survive a new release of the site, so the file may be gone.
                'url' => is_file(public_path(ltrim($row->file_path, '/'))) ? $row->file_path : null,
            ] : null,
            'score' => $row->score === null ? null : (float) $row->score,
            'feedback' => $row->feedback,
            'submitted_at' => $row->submitted_at?->toIso8601String(),
            'graded_at' => $row->graded_at?->toIso8601String(),
        ];
    }
}
