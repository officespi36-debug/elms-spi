<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Services\DashboardAnalyticsService;
use App\Services\StoredFiles;
use App\Services\StudentAssignmentService;
use App\Services\TeacherInboxService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AssignmentController extends Controller
{
    public function __construct(private StudentAssignmentService $assignments) {}

    public function index(Request $request)
    {
        return Inertia::render('Student/Assignments/Index', [
            'assignments' => $this->assignments->all($request->user()),
        ]);
    }

    public function show(Request $request, Quiz $assignment)
    {
        return $this->turnedAway($request, $assignment) ?? Inertia::render('Student/Assignments/Show', [
            'assignment' => $this->assignments->detail($request->user(), $assignment),
        ]);
    }

    /** The file the teacher added to the instructions. */
    public function brief(Request $request, Quiz $assignment)
    {
        if ($away = $this->turnedAway($request, $assignment)) {
            return $away;
        }
        $name = StudentAssignmentService::briefNames([$assignment->id])->get($assignment->id);
        abort_unless($name, 404);

        return StoredFiles::stream(StudentAssignmentService::briefSlot($assignment->id), $name, true);
    }

    public function submit(Request $request, Quiz $assignment)
    {
        if ($away = $this->turnedAway($request, $assignment)) {
            return $away;
        }
        $say = fn (string $km, string $en) => $request->input('lang') === 'en' ? $en : $km;
        $size = $say('ឯកសារត្រូវតូចជាង 10 MB។', 'The file must be smaller than 10 MB.');
        $data = $request->validate([
            'answer' => ['nullable', 'string', 'max:15000'],
            'link_url' => ['nullable', 'url:http,https', 'max:2048'],
            'teacher_message' => ['nullable', 'string', 'max:2000'],
            'action' => ['nullable', 'in:draft,submit'],
            'remove_file' => ['nullable', 'boolean'],
            'file' => ['nullable', 'file', 'max:'.StudentAssignmentService::MAX_FILE_KB, 'extensions:'.implode(',', StudentAssignmentService::FILE_TYPES)],
        ], [
            'answer.max' => $say('ចម្លើយវែងពេក។ សូមផ្ញើជាឯកសារវិញ។', 'The answer is too long. Please send it as a file.'),
            'link_url.*' => $say('តំណមិនត្រឹមត្រូវ។ តំណត្រូវចាប់ផ្ដើមដោយ https://', 'This link is not valid. It must start with https://'),
            'teacher_message.max' => $say('សារជូនគ្រូវែងពេក។', 'The message to your teacher is too long.'),
            'file.max' => $size,
            'file.uploaded' => $size,
            'file.extensions' => $say('ប្រភេទឯកសារនេះប្រើមិនបានទេ។', 'This type of file cannot be used.'),
        ]);

        $user = $request->user();
        $isDraft = ($data['action'] ?? 'submit') === 'draft';
        /** @var UploadedFile|null $file */
        $file = $request->file('file');
        $refuse = fn (string $km, string $en) => throw ValidationException::withMessages(['work' => $say($km, $en)]);
        StoredFiles::ready();

        DB::transaction(function () use ($user, $assignment, $data, $isDraft, $file, $refuse) {
            // One request at a time for this student and course, so a double click cannot save the work twice.
            Enrollment::where('student_id', $user->id)->where('course_id', $assignment->course_id)->lockForUpdate()->get();
            $work = AssignmentSubmission::where('user_id', $user->id)->where('quiz_id', $assignment->id)->latest('id')->lockForUpdate()->first();
            $state = StudentAssignmentService::state($work);

            if ($state === 'graded') {
                $refuse('គ្រូបានដាក់ពិន្ទុរួចហើយ។ កិច្ចការនេះកែមិនបានទៀតទេ។', 'This work is already graded and can no longer be changed.');
            }
            if ($state !== 'returned' && StudentAssignmentService::closed(StudentAssignmentService::deadline($assignment))) {
                $refuse('កិច្ចការនេះបានបិទទទួលហើយ ព្រោះហួសថ្ងៃកំណត់។', 'This assignment is closed. The due date has passed.');
            }
            if ($isDraft && $state === 'submitted') {
                $refuse('កិច្ចការនេះបានប្រគល់រួចហើយ។ សូមប្រើ «ផ្ញើការកែប្រែ»។', 'This work is already handed in. Send your changes instead.');
            }

            $work ??= new AssignmentSubmission(['user_id' => $user->id, 'quiz_id' => $assignment->id]);
            $keepsFile = ! $file && $work->file_path && ! ($data['remove_file'] ?? false);
            $work->fill([
                'course_id' => $assignment->course_id,
                'title' => $assignment->title,
                'notes' => trim((string) ($data['answer'] ?? '')) ?: null,
                'link_url' => $data['link_url'] ?? null,
                'teacher_message' => trim((string) ($data['teacher_message'] ?? '')) ?: null,
            ]);
            if (! $isDraft && ! $file && ! $keepsFile && ! $work->notes && ! $work->link_url) {
                $refuse('សូមភ្ជាប់ឯកសារ សរសេរចម្លើយ ឬដាក់តំណ មុនពេលប្រគល់។', 'Add a file, an answer or a link before you hand in.');
            }
            if ($isDraft) {
                // Work that was sent back stays "sent back" while the student corrects it.
                $work->status = $state === 'returned' ? 'returned' : 'draft';
            } else {
                $work->fill(['status' => 'submitted', 'score' => null, 'submitted_at' => now(), 'graded_at' => null]);
            }
            if (! $file && ! $keepsFile) {
                $work->fill(['file_path' => null, 'file_name' => null, 'file_size' => null]);
            }
            $work->save();

            $slot = StudentAssignmentService::slot($work);
            if ($file) {
                StoredFiles::put($slot, $file, StoredFiles::imageType($file) ?? ($file->getMimeType() === 'application/pdf' ? 'application/pdf' : 'application/octet-stream'));
                $bytes = (int) $file->getSize();
                $work->update([
                    'file_path' => "/assignment-files/{$work->id}",
                    'file_name' => mb_substr($file->getClientOriginalName(), 0, 200),
                    'file_size' => $bytes >= 1048576 ? round($bytes / 1048576, 1).' MB' : max(1, (int) round($bytes / 1024)).' KB',
                ]);
            } elseif (! $keepsFile) {
                StoredFiles::delete($slot);
            }
        });

        app(DashboardAnalyticsService::class)->invalidateUserCache($user->id);
        Cache::forget("student_notif_payload_{$user->id}");
        if ($teacher = $assignment->course?->teacher_id) {
            TeacherInboxService::forget($teacher);
        }

        $message = $isDraft
            ? $say('បានរក្សាទុកសេចក្ដីព្រាង។ គ្រូមិនទាន់ឃើញទេ។', 'Draft saved. Your teacher cannot see it yet.')
            : $say('បានប្រគល់កិច្ចការ។ គ្រូនឹងពិនិត្យ ហើយដាក់ពិន្ទុ។', 'Work handed in. Your teacher will review and grade it.');

        return $request->expectsJson() && ! $request->header('X-Inertia')
            ? response()->json(['success' => true, 'message' => $message, 'data' => $this->assignments->detail($user, $assignment)])
            : redirect("/student/assignments/{$assignment->id}")->with('success', $message);
    }

    public function apiIndex(Request $request)
    {
        return response()->json(['success' => true, 'data' => $this->assignments->all($request->user())]);
    }

    public function apiSummary(Request $request)
    {
        $counts = collect($this->assignments->all($request->user()))->countBy('state');

        return response()->json(['success' => true, 'summary' => [
            'to_do' => $counts->get('todo', 0) + $counts->get('draft', 0),
            'submitted' => $counts->get('submitted', 0),
            'returned' => $counts->get('returned', 0),
            'graded' => $counts->get('graded', 0),
        ]]);
    }

    public function apiShow(Request $request, Quiz $assignment)
    {
        return $this->turnedAway($request, $assignment)
            ?? response()->json(['success' => true, 'data' => $this->assignments->detail($request->user(), $assignment)]);
    }

    public function apiSubmit(Request $request, Quiz $assignment)
    {
        return $this->submit($request, $assignment);
    }

    /** The address names a deleted assignment. */
    public static function missing(Request $request)
    {
        abort_if($request->expectsJson() && ! $request->header('X-Inertia'), 404);

        return redirect('/student/assignments?notice=no-assignment');
    }

    /** Null when the student may open it; otherwise the page to go to, with the reason. */
    private function turnedAway(Request $request, Quiz $assignment)
    {
        if ($assignment->type !== 'assignment' || $assignment->status !== 'published') {
            return self::missing($request);
        }
        if (StudentAssignmentService::courseIds($request->user())->contains($assignment->course_id)) {
            return null;
        }
        abort_if($request->expectsJson() && ! $request->header('X-Inertia'), 403);

        return redirect('/student/assignments?notice=assignment-enrol');
    }
}
