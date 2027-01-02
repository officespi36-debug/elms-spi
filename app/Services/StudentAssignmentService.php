<?php

namespace App\Services;

use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\Deadline;
use App\Models\Enrollment;
use App\Models\LessonResource;
use App\Models\Quiz;
use App\Models\User;
use App\Support\LocalTime;
use App\Support\TeacherNames;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** A student's assignments: what is still to do, handed in, sent back for changes, and graded. */
class StudentAssignmentService
{
    public const MAX_FILE_KB = 10 * 1024;

    public const FILE_TYPES = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'csv', 'txt', 'zip', 'jpg', 'jpeg', 'png', 'webp', 'c', 'cpp', 'h', 'java', 'py', 'sql', 'html', 'css', 'js', 'php'];

    /** Courses whose assignments the student may open: published, enrolled, of their own program. */
    public static function courseIds(User $user): Collection
    {
        return Course::whereIn('id', Enrollment::where('student_id', $user->id)->whereIn('status', ['active', 'completed'])->pluck('course_id'))
            ->where('status', 'published')
            ->when($user->major_id, fn ($q) => $q->whereIn('major_id', \App\Support\Programs::peers((int) $user->major_id)))
            ->pluck('id');
    }

    /** @return list<array<string, mixed>> Every assignment; the page sorts them into its tabs. */
    public function all(User $user): array
    {
        $assignments = Quiz::whereIn('course_id', self::courseIds($user))->where('type', 'assignment')->where('status', 'published')
            ->with('course:id,title,title_kh,teacher_id')->get();
        if ($assignments->isEmpty()) {
            return [];
        }
        TeacherNames::on($assignments->pluck('course'));
        $ids = $assignments->pluck('id');
        $sent = AssignmentSubmission::where('user_id', $user->id)->whereIn('quiz_id', $ids)->oldest('id')->get()->keyBy('quiz_id');
        $deadlines = Deadline::where('linked_type', 'quiz')->whereIn('linked_id', $ids)->oldest('id')->get()->keyBy('linked_id');

        return $assignments->map(function (Quiz $quiz) use ($sent, $deadlines) {
            $submission = $sent->get($quiz->id);
            $row = $this->base($quiz, $deadlines->get($quiz->id), $submission);

            return $row + [
                'score' => $row['state'] === 'graded' && $submission->score !== null ? (float) $submission->score : null,
                'feedback' => in_array($row['state'], ['graded', 'returned'], true) ? Str::limit((string) $submission->feedback, 180) : null,
            ];
        })->values()->all();
    }

    /** @return array<string, mixed> One assignment with its instructions, the teacher's files and the student's work. */
    public function detail(User $user, Quiz $quiz): array
    {
        $quiz->loadMissing(['course.teacher', 'module']);
        $submission = AssignmentSubmission::where('user_id', $user->id)->where('quiz_id', $quiz->id)->latest('id')->first();
        $deadline = self::deadline($quiz);
        $row = $this->base($quiz, $deadline, $submission);
        $reviewed = in_array($row['state'], ['graded', 'returned'], true);

        return $row + [
            'module' => $quiz->module?->title,
            'module_km' => $quiz->module?->kh_title,
            'instructions' => $deadline?->message_kh,
            'instructions_en' => $deadline?->message_en,
            'locks' => (bool) $deadline?->auto_lock,
            'files' => $this->briefFiles($quiz),
            'types' => self::FILE_TYPES,
            'max_mb' => self::MAX_FILE_KB / 1024,
            'submission' => $submission ? [
                'id' => $submission->id,
                'answer' => $submission->notes,
                'link_url' => $submission->link_url,
                'message' => $submission->teacher_message,
                'file' => self::file($submission),
                'score' => $row['state'] === 'graded' && $submission->score !== null ? (float) $submission->score : null,
                // After a revision is sent, the last comment stays visible until the teacher answers again.
                'feedback' => $submission->feedback,
                'reviewed_at' => $reviewed ? $submission->graded_at?->toIso8601String() : null,
                'saved_at' => $submission->updated_at?->toIso8601String(),
            ] : null,
        ];
    }

    /** todo, draft, submitted, returned or graded. */
    public static function state(?AssignmentSubmission $submission): string
    {
        return match (true) {
            ! $submission => 'todo',
            in_array($submission->status, ['draft', 'returned'], true) => $submission->status,
            $submission->status === 'graded' || $submission->score !== null || $submission->graded_at !== null => 'graded',
            default => 'submitted',
        };
    }

    /** Closed only when the teacher asked for that; otherwise late work is still accepted. */
    public static function closed(?Deadline $deadline): bool
    {
        $due = LocalTime::fromUtc($deadline?->due_at);

        return (bool) $deadline?->auto_lock && $due && $due->isPast();
    }

    public static function deadline(Quiz $quiz): ?Deadline
    {
        return Deadline::where('linked_type', 'quiz')->where('linked_id', $quiz->id)->latest('id')->first();
    }

    /** @return array{name: string, size: ?string, url: ?string}|null */
    public static function file(AssignmentSubmission $submission): ?array
    {
        $path = (string) $submission->file_path;
        if ($path === '') {
            return null;
        }
        $kept = str_starts_with($path, '/assignment-files/');

        return [
            'name' => $submission->file_name ?: basename($path),
            'size' => $submission->file_size,
            // Files sent before they were kept in the database went away with a release of the site.
            'url' => $kept || is_file(public_path(ltrim($path, '/'))) ? $path : null,
        ];
    }

    /** The first web address in the link box, which may also hold several lines or plain text. */
    public static function webLink(?string $url): ?string
    {
        return preg_match('#^\s*(https?://\S+)#im', (string) $url, $found) ? $found[1] : null;
    }

    public static function slot(AssignmentSubmission $submission): string
    {
        return "assignment:{$submission->id}";
    }

    public static function briefSlot(int $quizId): string
    {
        return "assignment-brief:{$quizId}";
    }

    /** @return Collection<int, string> Names of the instruction files, by assignment. */
    public static function briefNames(iterable $quizIds): Collection
    {
        StoredFiles::ready();
        $slots = collect($quizIds)->mapWithKeys(fn ($id) => [self::briefSlot((int) $id) => (int) $id]);

        return DB::table('stored_files')->whereIn('slot', $slots->keys())->where('part', 0)->pluck('name', 'slot')
            ->mapWithKeys(fn ($name, $slot) => [$slots[$slot] => $name]);
    }

    /** @return array<string, mixed> */
    private function base(Quiz $quiz, ?Deadline $deadline, ?AssignmentSubmission $submission): array
    {
        $due = LocalTime::fromUtc($deadline?->due_at);
        $sentAt = $submission?->status === 'draft' ? null : $submission?->submitted_at;
        $state = self::state($submission);
        $closed = self::closed($deadline);

        return [
            'id' => $quiz->id,
            'title' => $quiz->title,
            'course_id' => $quiz->course_id,
            'course' => $quiz->course?->title,
            'course_km' => $quiz->course?->title_kh,
            'teacher' => $quiz->course?->teacher?->name,
            'teacher_km' => $quiz->course?->teacher?->name_kh,
            'teacher_id' => $quiz->course?->teacher?->id,
            'teacher_avatar' => $quiz->course?->teacher?->avatar,
            'due_at' => $due?->toIso8601String(),
            'state' => $state,
            'closed' => $closed,
            // Work the teacher sent back can always be corrected, also after the due date.
            'can_submit' => $state === 'returned' || ($state !== 'graded' && ! $closed),
            'submitted_at' => $sentAt?->toIso8601String(),
            'late' => $sentAt && $due && $sentAt->gt($due),
        ];
    }

    /** @return list<array{name: string, url: string}> */
    private function briefFiles(Quiz $quiz): array
    {
        $files = self::briefNames([$quiz->id])->map(fn ($name) => ['name' => $name, 'url' => "/student/assignments/{$quiz->id}/brief"])->values();
        if ($quiz->lesson_id) {
            $files = $files
                ->concat(LessonResource::where('lesson_id', $quiz->lesson_id)->get()->map(fn ($file) => [
                    'name' => $file->original_name ?: $file->title,
                    'url' => "/student/lessons/{$quiz->lesson_id}/resources/{$file->id}",
                ]))
                ->concat(CourseMaterial::where('lesson_id', $quiz->lesson_id)->get()->map(fn ($file) => [
                    'name' => $file->file_name ?: $file->title,
                    'url' => "/api/student/content/mat-{$file->id}/download",
                ]));
        }

        return $files->all();
    }
}
