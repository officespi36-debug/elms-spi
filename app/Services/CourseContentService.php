<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\CourseVideo;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Module;
use App\Support\VideoLink;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** What a teacher puts into a course: modules, lessons and files. Students read the same rows. */
class CourseContentService
{
    /** Files are kept in the database (see StoredFiles), so they stay small. Videos are linked, not uploaded. */
    public const MAX_FILE_KB = 20 * 1024;

    public const MAX_FILES = 3;

    public const FILE_TYPES = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'csv', 'txt', 'zip', 'jpg', 'jpeg', 'png', 'webp', 'mp3', 'c', 'cpp', 'java', 'py', 'sql'];

    public const STORED = 'db:';

    /** Everything the course editor shows. */
    public function forEditor(Course $course): array
    {
        $modules = $course->modules()->orderBy('order')->orderBy('id')->get(['id', 'title', 'kh_title', 'order']);
        $lessons = Lesson::whereIn('module_id', $modules->pluck('id'))->orderBy('order')->orderBy('id')
            ->get(['id', 'module_id', 'title', 'kh_title', 'type', 'video_url', 'content', 'duration_seconds', 'downloadable']);
        $lessonIds = $lessons->pluck('id');
        $linkedVideos = CourseVideo::whereIn('lesson_id', $lessonIds)->orderBy('id')->get(['lesson_id', 'cloudinary_url', 'video_path'])->keyBy('lesson_id');
        $finished = DB::table('lesson_progress')->whereIn('lesson_id', $lessonIds)->whereNotNull('completed_at')
            ->groupBy('lesson_id')->selectRaw('lesson_id, count(*) as total')->pluck('total', 'lesson_id');
        $files = CourseMaterial::where('course_id', $course->id)->orderBy('id')->get()->map(fn ($file) => $this->file($file));

        return [
            'id' => $course->id,
            'title' => $course->title,
            'title_kh' => $course->title_kh ?: $course->title,
            'status' => $course->status,
            'modules' => $modules->map(fn (Module $module) => [
                'id' => $module->id,
                'title' => $module->title,
                'kh_title' => $module->kh_title,
                'lessons' => $lessons->where('module_id', $module->id)->values()->map(fn (Lesson $lesson) => [
                    'id' => $lesson->id,
                    'title' => $lesson->title,
                    'kh_title' => $lesson->kh_title,
                    'video_url' => $lesson->video_url ?: ($linkedVideos->get($lesson->id)?->cloudinary_url ?: $linkedVideos->get($lesson->id)?->video_path),
                    'content' => $lesson->content,
                    'seconds' => (int) $lesson->duration_seconds,
                    'finished' => (int) ($finished[$lesson->id] ?? 0),
                    'downloadable' => (bool) $lesson->downloadable,
                    'files' => $files->where('lesson_id', $lesson->id)->values(),
                ]),
            ]),
            'files' => $files->whereNull('lesson_id')->values(),
        ];
    }

    public function file(CourseMaterial $file): array
    {
        return [
            'id' => $file->id,
            'lesson_id' => $file->lesson_id,
            'title' => $file->title,
            'ext' => strtoupper(self::extension($file)),
            'size' => $file->file_size,
            'downloads' => (int) $file->download_count,
            'missing' => !$this->isAvailable($file),
        ];
    }

    public static function extension(CourseMaterial $file): string
    {
        $ext = pathinfo((string) ($file->file_name ?: $file->file_path), PATHINFO_EXTENSION);

        return $ext !== '' ? $ext : ($file->type === 'note_download' ? 'file' : (string) ($file->type ?: 'file'));
    }

    /** Earlier uploads went to the server's disk, which every release empties. */
    public function isAvailable(CourseMaterial $file): bool
    {
        $path = (string) ($file->file_path ?: $file->file_url);
        if (str_starts_with($path, self::STORED)) {
            return true;
        }
        if (preg_match('#^https?://#', $path)) {
            // These addresses were made up by an earlier version when no file was chosen.
            return !preg_match('#^https://res\.cloudinary\.com/(spielms|demo)/#', $path);
        }

        return $this->fileExists($path);
    }

    public function fileExists(?string $path): bool
    {
        $path = (string) $path;
        if (str_starts_with($path, self::STORED)) {
            return true;
        }

        return $path !== '' && (Storage::disk('public')->exists(ltrim(preg_replace('#^/?storage/#', '', $path), '/')) || is_file(public_path(ltrim($path, '/'))));
    }

    /** @param array{title: string, kh_title?: ?string, video_url?: ?string, content?: ?string, minutes?: mixed} $data */
    public function fillLesson(Lesson $lesson, array $data): void
    {
        $address = trim((string) ($data['video_url'] ?? ''));
        $video = VideoLink::parse($address);
        $before = trim((string) $lesson->video_url);
        $seconds = isset($data['minutes']) ? (int) round(((float) $data['minutes']) * 60) : 0;

        $lesson->fill([
            'title' => $data['title'],
            'kh_title' => $data['kh_title'] ?? null,
            'content' => $data['content'] ?? null,
            'type' => $address !== '' ? 'video' : ($lesson->type && $lesson->type !== 'video' ? $lesson->type : 'notes'),
        ]);

        if (isset($data['downloadable'])) {
            $lesson->downloadable = (bool) $data['downloadable'];
        }

        // An address that was there before may stay even if it follows older rules.
        if ($address === $before && $address !== '') {
            $lesson->duration_seconds = $seconds ?: (int) $lesson->duration_seconds;

            return;
        }
        $lesson->fill([
            'video_url' => $video['url'] ?? null,
            'video_provider' => $video['provider'] ?? null,
            'preview_url' => null,
            // 0: the player reports the length the first time somebody plays it.
            'duration_seconds' => $seconds,
        ]);
        if ($lesson->exists) {
            CourseVideo::where('lesson_id', $lesson->id)->delete();
        }
    }

    /** @param UploadedFile[] $files */
    public function addFiles(Course $course, ?int $lessonId, array $files): void
    {
        StoredFiles::ready();
        foreach ($files as $upload) {
            $name = mb_substr($upload->getClientOriginalName(), 0, 200);
            $ext = strtolower($upload->getClientOriginalExtension());
            DB::transaction(function () use ($course, $lessonId, $upload, $name, $ext) {
                $file = CourseMaterial::create([
                    'course_id' => $course->id,
                    'lesson_id' => $lessonId,
                    'title' => pathinfo($name, PATHINFO_FILENAME) ?: $name,
                    'type' => match (true) {
                        $ext === 'pdf' => 'pdf',
                        in_array($ext, ['ppt', 'pptx'], true) => 'slide',
                        default => 'note_download',
                    },
                    'file_name' => $name,
                    'file_size' => self::size((int) $upload->getSize()),
                    'download_count' => 0,
                    'status' => 'ready',
                ]);
                $slot = "material:{$file->id}";
                StoredFiles::put($slot, $upload, self::mime($upload));
                $file->update(['file_path' => self::STORED . $slot, 'file_url' => "/api/student/content/mat-{$file->id}/download?inline=1"]);
            });
        }
    }

    /** Only types that are safe to open in the page are named; read from the bytes, not from the name. */
    public static function mime(UploadedFile $file): string
    {
        $start = (string) file_get_contents($file->getRealPath(), false, null, 0, 5);

        return $start === '%PDF-' ? 'application/pdf' : (StoredFiles::imageType($file) ?? 'application/octet-stream');
    }

    public static function size(int $bytes): string
    {
        return $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB';
    }

    /** The place in StoredFiles, or null for a file kept elsewhere. */
    public static function slot(?string $path): ?string
    {
        return str_starts_with((string) $path, self::STORED) ? substr($path, strlen(self::STORED)) : null;
    }

    /** @param Collection<int, CourseMaterial> $files */
    public function removeFiles(Collection $files): void
    {
        foreach ($files as $file) {
            if ($slot = self::slot($file->file_path)) {
                StoredFiles::ready();
                StoredFiles::delete($slot);
            }
            $file->delete();
        }
    }

    /** With their files: the database would otherwise turn those into files of the whole course. */
    public function removeLessons(Collection $lessonIds): void
    {
        $this->removeFiles(CourseMaterial::whereIn('lesson_id', $lessonIds)->get());
        CourseVideo::whereIn('lesson_id', $lessonIds)->delete();
        Lesson::whereIn('id', $lessonIds)->get()->each->delete();
    }

    /**
     * Puts the rows in the given order with one statement.
     *
     * @param class-string $model
     * @param int[] $ids
     */
    public function reorder(string $model, string $parentColumn, int $parentId, array $ids): void
    {
        $known = $model::where($parentColumn, $parentId)->orderBy('order')->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();
        $ids = array_values(array_unique(array_intersect(array_map('intval', $ids), $known)));
        // Rows added meanwhile keep their place at the end.
        $ids = [...$ids, ...array_diff($known, $ids)];
        if (!$ids) {
            return;
        }
        $cases = implode(' ', array_map(fn ($id, $at) => 'when ' . (int) $id . ' then ' . ($at + 1), $ids, array_keys($ids)));
        $model::where($parentColumn, $parentId)->whereIn('id', $ids)->update(['order' => DB::raw("case id {$cases} end")]);
        Cache::forget('browse_catalog_state_v1');
    }

    /** Students see the change at once instead of when the saved copies run out. */
    public function changed(Course|int $course): void
    {
        $courseId = $course instanceof Course ? $course->id : $course;
        $lessonIds = Lesson::where('course_id', $courseId)->orWhereIn('module_id', Module::where('course_id', $courseId)->select('id'))->pluck('id');
        foreach ($lessonIds as $id) {
            Cache::forget("course_{$courseId}_lesson_{$id}_resources_v4");
        }
        foreach (Enrollment::where('course_id', $courseId)->pluck('student_id') as $student) {
            Cache::forget("course_{$courseId}_user_{$student}_curriculum_v11");
            Cache::forget("student_course_overview_{$student}_{$courseId}_v1");
            Cache::forget("student_learning_content_{$student}_v1");
            Cache::forget("student_dashboard_payload_{$student}");
        }
    }
}
