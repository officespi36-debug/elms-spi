<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\CourseVideo;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonResource;
use App\Models\LibraryItem;
use App\Models\StudentContentState;
use App\Models\User;
use App\Services\CourseContentService;
use App\Services\LibraryService;
use App\Services\StoredFiles;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class StudentContentApiController extends Controller
{
    /** GET /api/student/content: everything in the student's Digital Library. */
    public function index(Request $request): JsonResponse
    {
        return response()->json(LibraryService::forStudent($request->user()));
    }

    /** The cover picture of a library item. */
    public function cover(Request $request, LibraryItem $item): Response
    {
        abort_unless($item->cover_version && $this->resolveAuthorizedItem($request->user(), "lib-{$item->id}"), 404);

        return StoredFiles::picture($item->coverSlot());
    }

    /**
     * POST /api/student/content/{contentKey}/view
     */
    public function markViewed(Request $request, string $contentKey): JsonResponse
    {
        $user = $request->user();
        $resolved = $this->resolveAuthorizedItem($user, $contentKey);
        if (!$resolved) {
            abort(403, 'អ្នកមិនមានសិទ្ធិចូលមើលឯកសារនេះទេ។');
        }

        $viewedAt = now();
        if (Schema::hasTable('student_content_states')) {
            try {
                $state = StudentContentState::firstOrNew([
                    'user_id'     => $user->id,
                    'content_key' => $contentKey,
                ]);
                if (!$state->viewed_at) {
                    $state->viewed_at = $viewedAt;
                    $state->save();
                } else {
                    $viewedAt = $state->viewed_at;
                }
            } catch (\Illuminate\Database\QueryException $e) {
                StudentContentState::where('user_id', $user->id)
                    ->where('content_key', $contentKey)
                    ->whereNull('viewed_at')
                    ->update(['viewed_at' => $viewedAt]);
            }
        }

        return response()->json([
            'ok'       => true,
            'id'       => $contentKey,
            'isNew'    => false,
            'viewedAt' => $viewedAt->toIso8601String(),
        ]);
    }

    /**
     * POST /api/student/content/{contentKey}/bookmark
     */
    public function toggleBookmark(Request $request, string $contentKey): JsonResponse
    {
        $user = $request->user();
        $resolved = $this->resolveAuthorizedItem($user, $contentKey);
        if (!$resolved) {
            abort(403, 'អ្នកមិនមានសិទ្ធិរក្សាទុកឯកសារនេះទេ។');
        }

        $isBookmarked = true;
        if (Schema::hasTable('student_content_states')) {
            try {
                $state = StudentContentState::firstOrNew([
                    'user_id'     => $user->id,
                    'content_key' => $contentKey,
                ]);
                $state->is_bookmarked = !((bool) $state->is_bookmarked);
                $state->save();
                $isBookmarked = (bool) $state->is_bookmarked;
            } catch (\Illuminate\Database\QueryException $e) {
                $existing = StudentContentState::where('user_id', $user->id)
                    ->where('content_key', $contentKey)
                    ->first();
                if ($existing) {
                    $existing->is_bookmarked = !((bool) $existing->is_bookmarked);
                    $existing->save();
                    $isBookmarked = (bool) $existing->is_bookmarked;
                }
            }
        }

        return response()->json([
            'ok'           => true,
            'id'           => $contentKey,
            'isBookmarked' => $isBookmarked,
        ]);
    }

    /**
     * GET /api/student/content/{contentKey}/download
     * Protected download/preview endpoint — verifies student enrollment and marks item as viewed.
     */
    public function download(Request $request, string $contentKey): Response
    {
        LibraryService::ready();
        $user = $request->user();
        $resolved = $this->resolveAuthorizedItem($user, $contentKey);
        if (!$resolved) {
            abort(403, 'អ្នកមិនមានសិទ្ធិទាញយកឯកសារនេះទេ។');
        }

        $inline = $request->boolean('inline');
        abort_if(!$inline && !($resolved['downloadable'] ?? true), 403, 'ឯកសារនេះអាចអានបាន តែមិនអាចទាញយកទេ។ (This file can be read but not downloaded.)');

        // Record view automatically on download or inline preview
        if (Schema::hasTable('student_content_states')) {
            try {
                $state = StudentContentState::firstOrNew([
                    'user_id'     => $user->id,
                    'content_key' => $contentKey,
                ]);
                $state->viewed_at ??= now();
                if (!$inline) {
                    $state->downloaded_at = now();
                }
                $state->save();
            } catch (\Throwable $e) {
                // Non-blocking
            }
        }

        $storagePath = $resolved['storage_path'] ?? null;
        $externalUrl = $resolved['external_url'] ?? null;
        $downloadName = $resolved['file_name'] ?: ($resolved['title'] ?: 'document');
        $extension = CourseContentService::slot($storagePath) ? '' : pathinfo((string) $storagePath, PATHINFO_EXTENSION);
        if ($extension !== '' && !str_ends_with(mb_strtolower($downloadName), '.' . mb_strtolower($extension))) {
            $downloadName .= '.' . $extension;
        }
        // Not allowed in a file name.
        $downloadName = str_replace(['/', '\\'], '-', $downloadName);

        // Increment download_count for CourseMaterial downloads (non-inline)
        if (!$inline && !empty($resolved['material_id'])) {
            try {
                CourseMaterial::where('id', $resolved['material_id'])->increment('download_count');
            } catch (\Throwable $e) {
                // Non-blocking
            }
        }

        if (!$inline && !empty($resolved['library_id'])) {
            LibraryItem::whereKey($resolved['library_id'])->increment('downloads');
        }

        if ($slot = CourseContentService::slot($storagePath)) {
            return StoredFiles::stream($slot, $downloadName, $inline);
        }

        if ($storagePath) {
            $rawPath = (string) $storagePath;
            $cleanPath = ltrim(preg_replace('#^/?storage/#', '', $rawPath), '/');
            if (Storage::disk('public')->exists($cleanPath)) {
                return $inline
                    ? Storage::disk('public')->response($cleanPath)
                    : Storage::disk('public')->download($cleanPath, $downloadName);
            }
            if (Storage::disk('local')->exists($cleanPath)) {
                return $inline
                    ? Storage::disk('local')->response($cleanPath)
                    : Storage::disk('local')->download($cleanPath, $downloadName);
            }
            $absAppPath = storage_path('app/' . ltrim($rawPath, '/'));
            if (is_file($absAppPath)) {
                return $inline
                    ? response()->file($absAppPath)
                    : response()->download($absAppPath, $downloadName);
            }
            $absPublicPath = public_path(ltrim($rawPath, '/'));
            if (is_file($absPublicPath)) {
                return $inline
                    ? response()->file($absPublicPath)
                    : response()->download($absPublicPath, $downloadName);
            }
        }

        if ($externalUrl && (str_starts_with($externalUrl, 'http://') || str_starts_with($externalUrl, 'https://'))) {
            return redirect()->away($externalUrl);
        }

        // On-the-fly real PDF generated from Database course & lesson content when seeded/ephemeral disk file is absent
        return $this->generateDatabasePdfResponse($resolved, $inline);
    }

    private function generateDatabasePdfResponse(array $resolved, bool $inline): Response
    {
        $course = Course::with([
            'teacher:id,name,name_kh',
            'major:id,name,name_kh',
            'modules' => fn ($q) => $q->orderBy('order'),
            'modules.lessons' => fn ($q) => $q->orderBy('order')->orderBy('id'),
            'lessons' => fn ($q) => $q->orderBy('order')->orderBy('id'),
        ])->find($resolved['course_id']);

        $lesson = !empty($resolved['lesson_id']) ? Lesson::find($resolved['lesson_id']) : null;
        $title = (string) ($resolved['title'] ?: ($course?->title ?: 'Course Study Material'));
        $courseTitle = $course?->title ?: 'SPILMS Course';
        $courseCode = $course?->code ?: '';
        $teacherName = $course?->teacher?->name ?: 'Instructor';
        $description = trim((string) ($lesson?->summary ?: $course?->description ?: 'Official course syllabus, outline, and study guide from Saint Paul Institute E-LMS.'));

        $lessonTitles = [];
        if ($course) {
            foreach ($course->lessons as $l) {
                $lessonTitles[$l->id] = $l->title;
            }
            foreach ($course->modules as $m) {
                foreach ($m->lessons as $l) {
                    $lessonTitles[$l->id] = $l->title;
                }
            }
        }

        $safeFileName = preg_replace('/[^A-Za-z0-9_\-]/', '_', pathinfo((string) ($resolved['file_name'] ?: $title), PATHINFO_FILENAME));
        $pdfFilename = ($safeFileName ?: 'study_material') . '.pdf';

        $esc = fn (string $s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        $lessonsHtml = '';
        $idx = 1;
        foreach ($lessonTitles as $lt) {
            $lessonsHtml .= '<li><strong>Unit ' . $idx++ . ':</strong> ' . $esc($lt) . '</li>';
        }
        if ($lessonsHtml === '') {
            $lessonsHtml = '<li>Course overview and core study materials</li>';
        }

        $lessonNotesHtml = '';
        if ($lesson && !empty($lesson->content)) {
            $plain = trim(strip_tags((string) $lesson->content));
            if ($plain !== '') {
                $lessonNotesHtml = '<div class="section"><h2>Lesson Notes</h2><p>' . nl2br($esc(mb_substr($plain, 0, 2000))) . '</p></div>';
            }
        }

        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>'
            . 'body{font-family:DejaVu Sans,sans-serif;color:#1e293b;margin:36px;font-size:12px;line-height:1.6;}'
            . '.header{border-bottom:3px solid #7045F5;padding-bottom:14px;margin-bottom:20px;}'
            . '.brand{font-size:10px;font-weight:bold;color:#7045F5;letter-spacing:1.2px;text-transform:uppercase;}'
            . 'h1{font-size:20px;margin:6px 0 4px;color:#0f172a;}'
            . '.meta{font-size:11px;color:#475569;}'
            . '.section{margin-top:18px;}'
            . 'h2{font-size:13px;color:#4c1d95;border-left:3px solid #7045F5;padding-left:8px;margin-bottom:8px;}'
            . 'ul{margin:6px 0;padding-left:18px;}'
            . 'li{margin-bottom:5px;}'
            . '.footer{margin-top:32px;padding-top:10px;border-top:1px solid #e2e8f0;font-size:10px;color:#64748b;}'
            . '</style></head><body>'
            . '<div class="header">'
            . '<div class="brand">SPILMS · Saint Paul Institute E-Learning</div>'
            . '<h1>' . $esc($title) . '</h1>'
            . '<div class="meta">Course: ' . $esc($courseTitle) . ($courseCode ? ' (' . $esc($courseCode) . ')' : '') . ' &nbsp;|&nbsp; Instructor: ' . $esc($teacherName) . '</div>'
            . '</div>'
            . '<div class="section"><h2>Overview</h2><p>' . nl2br($esc($description)) . '</p></div>'
            . '<div class="section"><h2>Course Syllabus &amp; Lessons</h2><ul>' . $lessonsHtml . '</ul></div>'
            . $lessonNotesHtml
            . '<div class="footer">Generated from SPILMS official course database · https://spilms.tech</div>'
            . '</body></html>';

        try {
            $pdfBytes = Pdf::loadHTML($html)->setPaper('a4')->output();
            $disposition = $inline ? 'inline' : 'attachment';

            return response($pdfBytes, 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "{$disposition}; filename=\"{$pdfFilename}\"",
                'Cache-Control'       => 'private, max-age=300',
            ]);
        } catch (\Throwable $e) {
            $fallbackText = "SPILMS Study Material\nTitle: {$title}\nCourse: {$courseTitle}\nInstructor: {$teacherName}\n\n{$description}\n";
            return response($fallbackText, 200, [
                'Content-Type'        => 'text/plain; charset=UTF-8',
                'Content-Disposition' => ($inline ? 'inline' : 'attachment') . '; filename="' . ($safeFileName ?: 'study_material') . '.txt"',
            ]);
        }
    }

    /**
     * The file behind $contentKey, or null when this student may not have it: a course they do not take,
     * or a library item that is a draft or kept for another program.
     */
    private function resolveAuthorizedItem(?User $user, string $contentKey): ?array
    {
        if (!$user || !preg_match('/^(lib|mat|res|vid|les|lfile)-(\d+)$/', $contentKey, $m)) {
            return null;
        }

        $prefix = $m[1];
        $id = (int) $m[2];

        if ($prefix === 'lib') {
            $item = LibraryItem::openTo(LibraryService::programsOf($user))->find($id);

            return $item ? [
                'library_id'   => $item->id,
                'title'        => $item->title,
                'file_name'    => $item->file_name,
                'downloadable' => $item->downloadable,
                'storage_path' => $item->file_name ? CourseContentService::STORED . $item->fileSlot() : null,
                'external_url' => $item->url,
            ] : null;
        }

        $enrolledIds = Enrollment::where('student_id', $user->id)
            ->whereIn('status', ['active', 'completed'])
            ->pluck('course_id')
            ->map(fn ($cid) => (int) $cid)
            ->all();

        if (empty($enrolledIds)) {
            return null;
        }

        if ($prefix === 'mat') {
            $mat = CourseMaterial::find($id);
            if (!$mat || !in_array((int) $mat->course_id, $enrolledIds, true)) {
                return null;
            }
            return [
                'course_id'    => (int) $mat->course_id,
                'lesson_id'    => $mat->lesson_id ? (int) $mat->lesson_id : null,
                'material_id'  => (int) $mat->id,
                'title'        => $mat->title,
                'file_name'    => $mat->file_name,
                // Some rows keep a file of this site in file_url ("/storage/...").
                'storage_path' => $mat->file_path ?: (str_starts_with((string) $mat->file_url, '/storage/') ? $mat->file_url : null),
                'external_url' => $mat->file_url,
            ];
        }

        if ($prefix === 'res') {
            $res = LessonResource::with('lesson.module')->find($id);
            $cid = (int) ($res?->lesson?->course_id ?: $res?->lesson?->module?->course_id ?: 0);
            if (!$res || !in_array($cid, $enrolledIds, true)) {
                return null;
            }
            return [
                'course_id'    => $cid,
                'lesson_id'    => (int) $res->lesson_id,
                'title'        => $res->title,
                'file_name'    => $res->original_name,
                'storage_path' => $res->disk_path,
                'external_url' => null,
            ];
        }

        if ($prefix === 'lfile') {
            $les = Lesson::with('module')->find($id);
            $cid = (int) ($les?->course_id ?: $les?->module?->course_id ?: 0);
            if (!$les || !in_array($cid, $enrolledIds, true)) {
                return null;
            }
            return [
                'course_id'    => $cid,
                'lesson_id'    => (int) $les->id,
                'title'        => $les->kh_title ?: $les->title,
                'file_name'    => $les->file_path ? basename($les->file_path) : ($les->title ?: 'document'),
                'downloadable' => (bool) $les->downloadable,
                'storage_path' => $les->file_path,
                'external_url' => $les->file_url,
            ];
        }

        if ($prefix === 'vid') {
            $vid = CourseVideo::find($id);
            if (!$vid || !in_array((int) $vid->course_id, $enrolledIds, true)) {
                return null;
            }
            return [
                'course_id'    => (int) $vid->course_id,
                'title'        => $vid->title,
                'file_name'    => $vid->title ? ($vid->title . '.mp4') : 'video.mp4',
                'storage_path' => $vid->video_path,
                'external_url' => $vid->cloudinary_url,
            ];
        }

        if ($prefix === 'les') {
            $les = Lesson::with('module')->find($id);
            $cid = (int) ($les?->course_id ?: $les?->module?->course_id ?: 0);
            if (!$les || !in_array($cid, $enrolledIds, true)) {
                return null;
            }
            $isLocal = $les->video_url && !str_starts_with($les->video_url, 'http://') && !str_starts_with($les->video_url, 'https://');
            return [
                'course_id'    => $cid,
                'title'        => $les->title,
                'file_name'    => $les->title ? ($les->title . '.mp4') : 'lesson-video.mp4',
                'downloadable' => (bool) $les->downloadable,
                'storage_path' => $isLocal ? $les->video_url : null,
                'external_url' => $isLocal ? null : $les->video_url,
            ];
        }

        return null;
    }
}
