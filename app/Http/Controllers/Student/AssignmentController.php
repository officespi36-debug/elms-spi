<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\CourseMaterial;
use App\Models\Deadline;
use App\Models\LessonResource;
use App\Models\Quiz;
use App\Services\AssessmentService;
use App\Services\DashboardAnalyticsService;
use App\Support\LocalTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;

class AssignmentController extends Controller
{
    public function index(Request $request)
    {
        $data = app(AssessmentService::class)->getAssessmentsData(
            $request->user(),
            (string) $request->query('status', 'all'),
            (string) $request->query('course', 'all'),
            (string) $request->query('date_range', 'all'),
            (string) $request->query('search', ''),
            max(1, (int) $request->query('page', 1))
        );

        return Inertia::render('Student/Assignments/Index', [
            'analytics' => $data,
            'filters' => [
                'status' => (string) $request->query('status', 'all'),
                'course' => (string) $request->query('course', 'all'),
                'date_range' => (string) $request->query('date_range', 'all'),
                'search' => (string) $request->query('search', ''),
                'sort' => (string) $request->query('sort', 'due_date'),
            ],
        ]);
    }

    public function show(Request $request, Quiz $assignment)
    {
        $this->authorizeAssignment($request, $assignment);

        $payload = $this->detailPayload($request, $assignment);

        return Inertia::render('Student/Assignments/Show', [
            'assignment' => $payload,
        ]);
    }

    public function submit(Request $request, Quiz $assignment)
    {
        $this->authorizeAssignment($request, $assignment);

        $validated = $request->validate([
            'answer' => ['nullable', 'string', 'max:50000'],
            'link_url' => ['nullable', 'url', 'max:2048'],
            'teacher_message' => ['nullable', 'string', 'max:2000'],
            'action' => ['nullable', 'string', 'in:draft,submit'],
            'file' => ['nullable', 'file', 'max:10240', 'mimes:pdf,zip,doc,docx,cpp,c,h,txt'],
        ]);

        $user = $request->user();
        $existing = AssignmentSubmission::where('user_id', $user->id)
            ->where('quiz_id', $assignment->id)
            ->first();

        $filePath = $existing?->file_path;
        $fileName = $existing?->file_name;
        $fileSize = $existing?->file_size;

        if ($request->hasFile('file')) {
            $uploaded = $request->file('file');
            $safeBase = Str::slug(pathinfo($uploaded->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'assignment';
            $storedName = $user->id . '_' . $assignment->id . '_' . time() . '_' . $safeBase . '.' . strtolower($uploaded->getClientOriginalExtension() ?: 'bin');
            $destination = public_path('uploads/assignments');
            if (!is_dir($destination)) {
                mkdir($destination, 0755, true);
            }
            $uploaded->move($destination, $storedName);

            $filePath = '/uploads/assignments/' . $storedName;
            $fileName = $uploaded->getClientOriginalName();
            $bytes = (int) $uploaded->getSize();
            $fileSize = $bytes >= 1048576
                ? round($bytes / 1048576, 1) . ' MB'
                : max(1, (int) round($bytes / 1024)) . ' KB';
        }

        $answer = array_key_exists('answer', $validated)
            ? trim((string) $validated['answer'])
            : ($existing?->notes ?? '');

        $isDraft = ($validated['action'] ?? 'submit') === 'draft';

        $submission = AssignmentSubmission::updateOrCreate(
            ['user_id' => $user->id, 'quiz_id' => $assignment->id],
            [
                'course_id' => $assignment->course_id,
                'title' => $assignment->title,
                'notes' => $answer,
                'link_url' => $validated['link_url'] ?? $existing?->link_url,
                'teacher_message' => $validated['teacher_message'] ?? $existing?->teacher_message,
                'file_path' => $filePath,
                'file_name' => $fileName,
                'file_size' => $fileSize,
                'status' => $isDraft ? 'draft' : 'submitted',
                'score' => null,
                'feedback' => null,
                'submitted_at' => $isDraft ? null : now(),
                'graded_at' => $isDraft ? null : null,
            ]
        );

        app(DashboardAnalyticsService::class)->invalidateUserCache($user->id);

        if ($request->wantsJson() && !$request->header('X-Inertia')) {
            return response()->json([
                'success' => true,
                'message' => 'កិច្ចការត្រូវបានដាក់ស្នើដោយជោគជ័យ',
                'submission' => $submission,
            ]);
        }

        return back()->with('success', 'កិច្ចការត្រូវបានដាក់ស្នើដោយជោគជ័យ');
    }

    public function apiIndex(Request $request)
    {
        $data = app(AssessmentService::class)->getAssessmentsData(
            $request->user(),
            (string) $request->query('status', 'all'),
            (string) $request->query('course', 'all'),
            (string) $request->query('date_range', 'all'),
            (string) $request->query('search', ''),
            max(1, (int) $request->query('page', 1))
        );

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function apiSummary(Request $request)
    {
        $data = app(AssessmentService::class)->getAssessmentsData($request->user());

        return response()->json([
            'success' => true,
            'summary' => $data['summary'] ?? [],
        ]);
    }

    public function apiShow(Request $request, Quiz $assignment)
    {
        $this->authorizeAssignment($request, $assignment);

        return response()->json([
            'success' => true,
            'data' => $this->detailPayload($request, $assignment),
        ]);
    }

    public function apiSubmit(Request $request, Quiz $assignment)
    {
        return $this->submit($request, $assignment);
    }

    private function authorizeAssignment(Request $request, Quiz $assignment): void
    {
        $assignment->loadMissing(['course']);
        $user = $request->user();

        abort_unless(strtolower((string) $assignment->type) === 'assignment', 404);
        abort_unless(!empty($assignment->course_id), 404);

        if (!empty($user->major_id)) {
            abort_unless((int) ($assignment->course?->major_id ?? 0) === (int) $user->major_id, 403);
        }

        $enrolled = \App\Models\Enrollment::where('student_id', $user->id)
            ->where('course_id', $assignment->course_id)
            ->whereIn('status', ['active', 'completed'])
            ->exists();
        abort_unless($enrolled, 403);
    }

    private function detailPayload(Request $request, Quiz $assignment): array
    {
        $assignment->loadMissing([
            'course.teacher',
            'module',
            'questions',
            'lesson.resources',
        ]);

        $submission = AssignmentSubmission::where('user_id', $request->user()->id)
            ->where('quiz_id', $assignment->id)
            ->first();

        $deadline = Deadline::where('course_id', $assignment->course_id)
            ->where(function ($query) use ($assignment) {
                $query->where(function ($linked) use ($assignment) {
                    $linked->where('linked_type', 'quiz')->where('linked_id', $assignment->id);
                })->orWhere(function ($fallback) use ($assignment) {
                    $fallback->whereNull('linked_type')->where('linked_id', $assignment->id);
                });
            })
            ->first();

        $resources = [];
        if (Schema::hasTable('lesson_resources') && $assignment->lesson) {
            foreach ($assignment->lesson->resources as $resource) {
                $name = $resource->original_name ?: $resource->title;
                $resources[] = [
                    'id' => $resource->id,
                    'name' => $name,
                    'type' => strtoupper(pathinfo($name, PATHINFO_EXTENSION) ?: 'FILE'),
                    'size' => $resource->formatted_size,
                    'url' => $resource->disk_path ? asset($resource->disk_path) : null,
                    'download_url' => "/student/lessons/{$assignment->lesson_id}/resources/{$resource->id}",
                ];
            }
        }
        if (Schema::hasTable('course_materials') && $assignment->lesson_id) {
            foreach (CourseMaterial::where('course_id', $assignment->course_id)
                ->where(function ($query) use ($assignment) {
                    $query->where('lesson_id', $assignment->lesson_id)->orWhereNull('lesson_id');
                })->get() as $material) {
                $resources[] = [
                    'id' => 'm-' . $material->id,
                    'name' => $material->file_name ?: $material->title,
                    'type' => strtoupper((string) ($material->type ?: pathinfo((string) ($material->file_name ?: $material->file_path), PATHINFO_EXTENSION) ?: 'FILE')),
                    'size' => $material->file_size,
                    'url' => $material->file_url ?: $material->file_path,
                    'download_url' => $material->file_url ?: $material->file_path,
                ];
            }
        }

        $dueAt = LocalTime::fromUtc($deadline?->due_at);
        $statusType = 'pending';
        if ($submission) {
            $statusType = match ($submission->status) {
                'draft' => 'draft',
                'returned' => 'returned',
                'graded' => 'graded',
                default => ($submission->graded_at !== null || $submission->score !== null) ? 'graded' : 'submitted',
            };
        } elseif ($dueAt && $dueAt->isPast()) {
            $statusType = 'overdue';
        }

        $points = (int) $assignment->questions->sum('points');
        if ($points <= 0) {
            $points = 100;
        }

        $canSubmit = $statusType !== 'graded'
            && (!$deadline || !$deadline->auto_lock || !$dueAt || !$dueAt->isPast());

        return [
            'id' => $assignment->id,
            'title' => $assignment->title,
            'course' => $assignment->course?->title ?? $assignment->course?->title_kh ?? 'Course',
            'teacher' => $assignment->course?->teacher?->name_kh
                ?? $assignment->course?->teacher?->name
                ?? '-',
            'instructions' => $deadline?->message_kh
                ?: $assignment->module?->description_kh
                ?: $assignment->module?->description
                ?: $assignment->course?->description_kh
                ?: $assignment->course?->description
                ?: 'សូមអានសេចក្តីណែនាំ ហើយដាក់ចម្លើយរបស់អ្នក។',
            'points' => $points,
            'due_at' => $dueAt?->toIso8601String(),
            'due_date' => $dueAt?->format('M j, Y g:i A') ?? 'មិនកំណត់',
            'status_type' => $statusType,
            'can_submit' => $canSubmit,
            'allow_resubmit' => $statusType === 'submitted' && (!$dueAt || $dueAt->isFuture()),
            'resources' => $resources,
            'submission' => $submission ? [
                'id' => $submission->id,
                'answer' => $submission->notes,
                'link_url' => $submission->link_url,
                'teacher_message' => $submission->teacher_message,
                'file_name' => $submission->file_name,
                'file_path' => $submission->file_path,
                'file_size' => $submission->file_size,
                'submitted_at' => $submission->submitted_at?->toIso8601String(),
                'submitted_on' => $submission->submitted_at?->format('M j, Y g:i A'),
                'status' => $submission->status,
                'score' => $submission->score !== null ? (int) round((float) $submission->score) : null,
                'feedback' => $submission->feedback,
                'graded_at' => $submission->graded_at?->toIso8601String(),
            ] : null,
        ];
    }
}
