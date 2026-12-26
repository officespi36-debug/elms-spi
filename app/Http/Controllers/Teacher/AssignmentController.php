<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Deadline;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Services\DashboardAnalyticsService;
use App\Services\StoredFiles;
use App\Services\StudentAssignmentService;
use App\Services\TeacherAssignmentService;
use App\Services\TeacherInboxService;
use App\Support\LocalTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Assignments and grading, for a teacher and for an administrator. The middleware has checked that the records are theirs. */
class AssignmentController extends Controller
{
    public function store(Request $request, Course $course)
    {
        $data = $this->validated($request, $course->id);
        StoredFiles::ready();

        DB::transaction(function () use ($data, $course, $request) {
            $assignment = $course->quizzes()->create([
                'module_id' => $data['module_id'] ?? null,
                'title' => $data['title'],
                'type' => 'assignment',
                'passing_score' => 50,
                'max_attempts' => 1,
                'status' => 'published',
            ]);
            $this->saveBrief($request, $assignment, $data);
        });
        $this->tellStudents($course->id);

        return back()->with('success', 'បានបង្កើតកិច្ចការ (Assignment created)');
    }

    public function update(Request $request, Quiz $quiz)
    {
        abort_unless($quiz->type === 'assignment', 404);
        $data = $this->validated($request, $quiz->course_id);
        StoredFiles::ready();

        DB::transaction(function () use ($data, $quiz, $request) {
            $quiz->update(['title' => $data['title'], 'module_id' => $data['module_id'] ?? null]);
            $this->saveBrief($request, $quiz, $data);
        });
        $this->tellStudents($quiz->course_id);

        return back()->with('success', 'បានរក្សាទុកការកែប្រែ (Changes saved)');
    }

    /** Students' work is never deleted along with an assignment. */
    public function destroy(Quiz $quiz)
    {
        abort_unless($quiz->type === 'assignment', 404);
        if (AssignmentSubmission::where('quiz_id', $quiz->id)->exists()) {
            return back()->with('error', 'លុបមិនបានទេ ព្រោះមានសិស្សធ្វើកិច្ចការនេះហើយ (Students have already worked on this assignment)');
        }
        StoredFiles::ready();
        DB::transaction(function () use ($quiz) {
            Deadline::where('linked_type', 'quiz')->where('linked_id', $quiz->id)->delete();
            StoredFiles::delete(StudentAssignmentService::briefSlot($quiz->id));
            $quiz->delete();
        });
        $this->tellStudents($quiz->course_id);

        return back()->with('success', 'បានលុបកិច្ចការ (Assignment deleted)');
    }

    public function brief(Quiz $quiz)
    {
        $name = StudentAssignmentService::briefNames([$quiz->id])->get($quiz->id);
        abort_unless($name, 404);

        return StoredFiles::stream(StudentAssignmentService::briefSlot($quiz->id), $name, true);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, int $courseId): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'module_id' => ['nullable', Rule::exists('modules', 'id')->where('course_id', $courseId)],
            'due_date' => ['required', 'date_format:Y-m-d'],
            'due_time' => ['required', 'date_format:H:i'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'closes' => ['nullable', 'boolean'],
            'remove_file' => ['nullable', 'boolean'],
            'file' => ['nullable', 'file', 'max:'.StudentAssignmentService::MAX_FILE_KB, 'extensions:'.implode(',', StudentAssignmentService::FILE_TYPES)],
        ], [
            'file.max' => 'ឯកសារត្រូវតូចជាង 10 MB។ (The file must be smaller than 10 MB.)',
            'file.uploaded' => 'ឯកសារត្រូវតូចជាង 10 MB។ (The file must be smaller than 10 MB.)',
            'file.extensions' => 'ប្រភេទឯកសារនេះប្រើមិនបានទេ។ (This type of file cannot be used.)',
        ]);
    }

    /** Students read the due date, the instructions and the file from here. */
    private function saveBrief(Request $request, Quiz $quiz, array $data): void
    {
        $deadline = StudentAssignmentService::deadline($quiz) ?? new Deadline([
            'teacher_id' => $quiz->course?->teacher_id ?? $request->user()->id,
            'linked_type' => 'quiz',
            'linked_id' => $quiz->id,
            'status' => 'active',
        ]);
        $text = $data['instructions'] ?? null;
        if ($deadline->message_kh !== $text) {
            $deadline->message_en = null; // it translated the old text
        }
        $deadline->fill([
            'course_id' => $quiz->course_id,
            'title' => $data['title'],
            'deadline_type' => ($data['closes'] ?? false) ? 'hard' : 'soft',
            'due_at' => LocalTime::toUtc($data['due_date'], $data['due_time']),
            'auto_lock' => (bool) ($data['closes'] ?? false),
            'message_kh' => $text,
        ])->save();

        $slot = StudentAssignmentService::briefSlot($quiz->id);
        if ($file = $request->file('file')) {
            StoredFiles::put($slot, $file, StoredFiles::imageType($file) ?? ($file->getMimeType() === 'application/pdf' ? 'application/pdf' : 'application/octet-stream'));
        } elseif ($data['remove_file'] ?? false) {
            StoredFiles::delete($slot);
        }
    }

    private function tellStudents(int $courseId): void
    {
        foreach (Enrollment::where('course_id', $courseId)->pluck('student_id') as $student) {
            app(DashboardAnalyticsService::class)->invalidateUserCache($student);
            Cache::forget("student_notif_payload_{$student}");
        }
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

    /** Publishes the score and comment to the student, or sends the work back to be corrected. */
    public function grade(Request $request, AssignmentSubmission $submission)
    {
        $data = $request->validate([
            'action' => ['nullable', 'in:publish,return'],
            'score' => ['required_unless:action,return', 'nullable', 'numeric', 'min:0', 'max:100'],
            'feedback' => ['required_if:action,return', 'nullable', 'string', 'max:5000'],
            'submitted_at' => ['present', 'nullable', 'string'],
        ]);
        $returns = ($data['action'] ?? 'publish') === 'return';

        $row = DB::transaction(function () use ($submission, $data, $returns) {
            $row = AssignmentSubmission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            // The student may have sent a newer version, or taken it back to a draft, in the meantime.
            if ($row->status === 'draft' || $row->submitted_at?->toIso8601String() !== $data['submitted_at']) {
                return null;
            }
            $row->update([
                'score' => $returns ? null : $data['score'],
                'feedback' => $data['feedback'] ?? null,
                'status' => $returns ? 'returned' : 'graded',
                'graded_at' => now(),
            ]);

            // The student may have read the previous answer; this one is new to them.
            DB::table('notification_reads')->where('user_id', $row->user_id)->where('notification_key', "submission:{$row->id}")->delete();

            return $row;
        });
        if (! $row) {
            return response()->json(['message' => 'changed'], 409);
        }

        app(DashboardAnalyticsService::class)->invalidateUserCache($row->user_id);
        Cache::forget("student_notif_payload_{$row->user_id}");
        Cache::forget("student.{$row->user_id}.notifications");
        TeacherInboxService::forget((int) ($row->quiz?->course?->teacher_id ?? $request->user()->id));

        return response()->json(['submission' => TeacherAssignmentService::submission($row->load('user:id,name,student_code'))]);
    }
}
