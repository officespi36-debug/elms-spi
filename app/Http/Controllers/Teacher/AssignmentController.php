<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Deadline;
use App\Models\Quiz;
use App\Services\DashboardAnalyticsService;
use App\Services\TeacherAssignmentService;
use App\Services\TeacherInboxService;
use App\Support\LocalTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Assignments and grading. The own.course middleware has checked that the records are the teacher's. */
class AssignmentController extends Controller
{
    public function store(Request $request, Course $course)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'module_id' => ['nullable', Rule::exists('modules', 'id')->where('course_id', $course->id)],
            'due_date' => ['required', 'date_format:Y-m-d'],
            'due_time' => ['required', 'date_format:H:i'],
            'instructions' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($data, $course, $request) {
            $assignment = $course->quizzes()->create([
                'module_id' => $data['module_id'] ?? null,
                'title' => $data['title'],
                'type' => 'assignment',
                'passing_score' => 50,
                'max_attempts' => 1,
                'status' => 'published',
            ]);
            // Students read the due date and the instructions from here.
            Deadline::create([
                'teacher_id' => $request->user()->id,
                'course_id' => $course->id,
                'linked_type' => 'quiz',
                'linked_id' => $assignment->id,
                'title' => $data['title'],
                'deadline_type' => 'soft',
                'due_at' => LocalTime::toUtc($data['due_date'], $data['due_time']),
                'auto_lock' => false,
                'message_kh' => $data['instructions'] ?? null,
                'status' => 'active',
            ]);
        });

        return back()->with('success', 'បានបង្កើតកិច្ចការ (Assignment created)');
    }

    public function submissions(Quiz $quiz)
    {
        abort_unless($quiz->type === 'assignment', 404);

        $rows = AssignmentSubmission::where('quiz_id', $quiz->id)->where('status', '!=', 'draft')
            ->with('user:id,name,student_code')->latest('submitted_at')->get()
            ->map(fn ($row) => TeacherAssignmentService::submission($row))
            ->sortByDesc(fn ($row) => $row['state'] === 'waiting')->values();

        return response()->json(['submissions' => $rows]);
    }

    public function grade(Request $request, AssignmentSubmission $submission)
    {
        $data = $request->validate([
            'score' => ['required', 'numeric', 'min:0', 'max:100'],
            'feedback' => ['nullable', 'string', 'max:5000'],
            'submitted_at' => ['present', 'nullable', 'string'],
        ]);

        $row = DB::transaction(function () use ($submission, $data) {
            $row = AssignmentSubmission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            // The student may have sent a newer version, or taken it back to a draft, in the meantime.
            if ($row->status === 'draft' || $row->submitted_at?->toIso8601String() !== $data['submitted_at']) {
                return null;
            }
            $row->update([
                'score' => $data['score'],
                'feedback' => $data['feedback'] ?? null,
                'status' => 'graded',
                'graded_at' => now(),
            ]);

            return $row;
        });
        if (! $row) {
            return response()->json(['message' => 'changed'], 409);
        }

        app(DashboardAnalyticsService::class)->invalidateUserCache($row->user_id);
        Cache::forget("student_notif_payload_{$row->user_id}");
        Cache::forget("student.{$row->user_id}.notifications");
        TeacherInboxService::forget($request->user()->id);

        return response()->json(['submission' => TeacherAssignmentService::submission($row->load('user:id,name,student_code'))]);
    }
}
