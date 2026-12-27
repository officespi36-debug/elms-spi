<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\CourseVideo;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonResource;
use App\Models\StudentContentState;
use App\Models\User;
use App\Services\CourseContentService;
use App\Services\CourseProgressService;
use App\Services\StoredFiles;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class StudentContentApiController extends Controller
{
    private const KH_MONTHS = [
        1  => 'មករា',
        2  => 'កុម្ភៈ',
        3  => 'មីនា',
        4  => 'មេសា',
        5  => 'ឧសភា',
        6  => 'មិថុនា',
        7  => 'កក្កដា',
        8  => 'សីហា',
        9  => 'កញ្ញា',
        10 => 'តុលា',
        11 => 'វិច្ឆិកា',
        12 => 'ធ្នូ',
    ];

    /**
     * GET /api/student/content?course=&type=&q=&sort=
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject' => ['nullable', 'integer', 'min:1'],
            'program' => ['nullable', 'integer', 'min:1'],
            'course' => ['nullable', 'string', 'max:32'],
            'type'   => ['nullable', 'string', 'in:all,book,pdf,word,powerpoint,video,link,bookmarked'],
            'q'      => ['nullable', 'string', 'max:120'],
            'sort'   => ['nullable', 'string', 'in:newest,alpha'],
        ]);

        $payload = $this->buildPayload(
            $request->user(),
            $validated['course'] ?? '',
            $validated['type'] ?? 'all',
            $validated['q'] ?? '',
            $validated['sort'] ?? 'newest',
            (int) ($validated['subject'] ?? 0),
            (int) ($validated['program'] ?? 0)
        );

        return response()->json($payload);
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
        $user = $request->user();
        $resolved = $this->resolveAuthorizedItem($user, $contentKey);
        if (!$resolved) {
            abort(403, 'អ្នកមិនមានសិទ្ធិទាញយកឯកសារនេះទេ។');
        }

        abort_if(!$request->boolean('inline') && !($resolved['downloadable'] ?? true), 403);

        // Record view automatically on download or inline preview
        if (Schema::hasTable('student_content_states')) {
            try {
                $state = StudentContentState::firstOrNew([
                    'user_id'     => $user->id,
                    'content_key' => $contentKey,
                ]);
                if (!$state->viewed_at) {
                    $state->viewed_at = now();
                    $state->save();
                }
            } catch (\Throwable $e) {
                // Non-blocking
            }
        }

        $inline = $request->boolean('inline');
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
     * Build the full structured content payload for both API and initial Inertia render.
     */
    public function buildPayload(
        ?User $user,
        string $courseFilter = '',
        string $typeFilter = 'all',
        string $search = '',
        string $sort = 'newest',
        int $subject = 0,
        int $program = 0
    ): array {
        if (!$user) {
            return [
                'total'         => 0,
                'filteredTotal' => 0,
                'countsByType'  => $this->emptyTypeCounts(),
                'courses'       => [],
                'items'         => [],
            ];
        }

        $progressService = app(CourseProgressService::class);

        $enrollments = Enrollment::where('student_id', $user->id)
            ->whereIn('status', ['active', 'completed'])
            ->whereHas('course')
            ->with([
                'course:id,title,title_kh,code,teacher_id,major_id,subject_id',
                'course.subject:id,name,name_kh',
                'course.major:id,name,name_kh',
                'course.teacher:id,name,name_kh,role',
            ])
            ->get();

        $enrolledCourseIds = $enrollments->pluck('course_id')->unique()->filter()->values()->all();
        $coursesMap = $enrollments->pluck('course')->keyBy('id');

        $courses = $enrollments->map(fn ($enr) => [
            'id'     => (int) $enr->course->id,
            'name'   => $enr->course->title_kh ?: $enr->course->title,
            'nameEn' => $enr->course->title,
            'subject' => $enr->course->subject?->only(['id', 'name', 'name_kh']),
            'program' => $enr->course->major?->only(['id', 'name', 'name_kh']),
            'code'   => $enr->course->code,
        ])->unique('id')->values()->all();

        if (empty($enrolledCourseIds)) {
            return [
                'total'         => 0,
                'filteredTotal' => 0,
                'countsByType'  => $this->emptyTypeCounts(),
                'courses'       => [],
                'items'         => [],
            ];
        }

        // Load student's viewed & bookmarked state in 1 query
        $statesByKey = Schema::hasTable('student_content_states')
            ? StudentContentState::where('user_id', $user->id)->get()->keyBy('content_key')
            : collect();

        $allItems = [];

        // 1. Course Materials (PDF, Word, PowerPoint, Links, etc.)
        if (Schema::hasTable('course_materials')) {
            $materials = CourseMaterial::where('status', 'ready')->whereIn('course_id', $enrolledCourseIds)
                ->with(['lesson:id,title'])
                ->latest()
                ->get();

            foreach ($materials as $m) {
                $course = $coursesMap->get($m->course_id);
                if (!$course) {
                    continue;
                }
                $key = 'mat-' . $m->id;
                $type = $this->detectMaterialType($m->type, $m->file_name, $m->file_url, $m->file_path);
                $state = $statesByKey->get($key);
                $isExternalLink = $type === 'link';
                $protectedBase = "/api/student/content/{$key}/download";

                $allItems[] = [
                    'isBook'       => $this->isBook($m->type, $m->title, $m->file_name),
                    'id'           => $key,
                    'title'        => $m->title,
                    'courseId'     => (int) $course->id,
                    'courseName'   => $course->title_kh ?: $course->title,
                    'lesson'       => $m->lesson?->title ?: '',
                    'teacherName'  => $this->resolveTeacherName($course, $progressService),
                    'type'         => $type,
                    'fileUrl'      => $isExternalLink ? ($m->file_url ?: '#') : ($protectedBase . '?inline=1'),
                    'downloadUrl'  => $isExternalLink ? null : $protectedBase,
                    'fileSize'     => $isExternalLink ? 'តំណភ្ជាប់' : ($m->file_size ?: ($m->slide_count ? "{$m->slide_count} ស្លាយ" : strtoupper($type))),
                    'uploadedAt'   => $m->created_at?->toIso8601String() ?? now()->toIso8601String(),
                    'uploadedAtKh' => $this->formatKhmerDate($m->created_at),
                    'timestamp'    => $m->created_at?->getTimestamp() ?? 0,
                    'isNew'        => !$state || $state->viewed_at === null,
                    'isBookmarked' => (bool) ($state?->is_bookmarked ?? false),
                ];
            }
        }

        // 2. Lesson Resources (uploaded downloadable files attached to lessons)
        $lessons = Lesson::query()
            ->where(function ($lq) use ($enrolledCourseIds) {
                $lq->whereIn('course_id', $enrolledCourseIds)
                    ->orWhere(fn ($q) => $q->whereNull('course_id')
                        ->whereHas('module', fn ($mq) => $mq->whereIn('course_id', $enrolledCourseIds)));
            })
            ->with(['module:id,course_id,title'])
            ->orderBy('order')
            ->orderBy('id')
            ->get();

        $lessonIds = $lessons->pluck('id')->all();
        $lessonsMap = $lessons->keyBy('id');

        if (!empty($lessonIds) && Schema::hasTable('lesson_resources')) {
            $resources = LessonResource::whereIn('lesson_id', $lessonIds)
                ->orderByDesc('created_at')
                ->get();

            foreach ($resources as $r) {
                $lesson = $lessonsMap->get($r->lesson_id);
                $cid = (int) ($lesson?->course_id ?: $lesson?->module?->course_id ?: 0);
                $course = $coursesMap->get($cid);
                if (!$course) {
                    continue;
                }
                $key = 'res-' . $r->id;
                $type = $this->detectMaterialType($r->file_extension, $r->original_name, null, $r->disk_path);
                $state = $statesByKey->get($key);
                $protectedBase = "/api/student/content/{$key}/download";

                $allItems[] = [
                    'isBook'       => $this->isBook($r->title, $r->original_name),
                    'id'           => $key,
                    'title'        => $r->title ?: ($r->original_name ?: 'ឯកសារមេរៀន'),
                    'courseId'     => (int) $course->id,
                    'courseName'   => $course->title_kh ?: $course->title,
                    'lesson'       => $lesson?->title ?: '',
                    'teacherName'  => $this->resolveTeacherName($course, $progressService),
                    'type'         => $type,
                    'fileUrl'      => $protectedBase . '?inline=1',
                    'downloadUrl'  => $protectedBase,
                    'fileSize'     => $r->formatted_size ?: '—',
                    'uploadedAt'   => $r->created_at?->toIso8601String() ?? now()->toIso8601String(),
                    'uploadedAtKh' => $this->formatKhmerDate($r->created_at),
                    'timestamp'    => $r->created_at?->getTimestamp() ?? 0,
                    'isNew'        => !$state || $state->viewed_at === null,
                    'isBookmarked' => (bool) ($state?->is_bookmarked ?? false),
                ];
            }
        }

        // 2b. Direct file attachments on Lessons (lessons.file_path / lessons.file_url)
        foreach ($lessons as $l) {
            if (empty($l->file_path) && empty($l->file_url)) {
                continue;
            }
            $cid = (int) ($l->course_id ?: $l->module?->course_id ?: 0);
            $course = $coursesMap->get($cid);
            if (!$course) {
                continue;
            }
            $key = 'lfile-' . $l->id;
            $type = $this->detectMaterialType($l->type, $l->file_path, $l->file_url, $l->file_path);
            $state = $statesByKey->get($key);
            $isExternalLink = $type === 'link';
            $protectedBase = "/api/student/content/{$key}/download";

            $allItems[] = [
                'isBook'       => $this->isBook($l->title, $l->kh_title, $l->file_path),
                'id'           => $key,
                'title'        => $l->kh_title ?: $l->title,
                'courseId'     => (int) $course->id,
                'courseName'   => $course->title_kh ?: $course->title,
                'lesson'       => $l->module?->title ?: '',
                'teacherName'  => $this->resolveTeacherName($course, $progressService),
                'type'         => $type,
                'fileUrl'      => $isExternalLink ? ($l->file_url ?: '#') : ($protectedBase . '?inline=1'),
                'downloadUrl'  => $isExternalLink || !$l->downloadable ? null : $protectedBase,
                'fileSize'     => $isExternalLink ? 'តំណភ្ជាប់' : strtoupper($type),
                'uploadedAt'   => $l->created_at?->toIso8601String() ?? now()->toIso8601String(),
                'uploadedAtKh' => $this->formatKhmerDate($l->created_at),
                'timestamp'    => $l->created_at?->getTimestamp() ?? 0,
                'isNew'        => !$state || $state->viewed_at === null,
                'isBookmarked' => (bool) ($state?->is_bookmarked ?? false),
            ];
        }

        // 3. Course Videos, then the lessons with a video of their own
        $courseVideos = Schema::hasTable('course_videos')
            ? CourseVideo::where('status', 'ready')->whereIn('course_id', $enrolledCourseIds)->with(['lesson:id,title'])->latest()->get()
            : collect();

        foreach ($courseVideos as $v) {
            $course = $coursesMap->get($v->course_id);
            if (!$course) {
                continue;
            }
            $key = 'vid-' . $v->id;
            $state = $statesByKey->get($key);
            $hasLocalFile = !empty($v->video_path);
            $externalUrl = $v->cloudinary_url ?: null;
            $protectedBase = "/api/student/content/{$key}/download";

            $allItems[] = [
                'id'           => $key,
                'title'        => $v->title ?: ($v->lesson?->title ?: 'វីដេអូមេរៀន'),
                'courseId'     => (int) $course->id,
                'courseName'   => $course->title_kh ?: $course->title,
                'lesson'       => $v->lesson?->title ?: '',
                'teacherName'  => $this->resolveTeacherName($course, $progressService),
                'type'         => 'video',
                'fileUrl'      => $hasLocalFile ? ($protectedBase . '?inline=1') : ($externalUrl ?: ($protectedBase . '?inline=1')),
                'downloadUrl'  => $hasLocalFile || $externalUrl ? $protectedBase : null,
                'fileSize'     => $v->file_size ?: ($v->duration ?: 'វីដេអូ'),
                'uploadedAt'   => $v->created_at?->toIso8601String() ?? now()->toIso8601String(),
                'uploadedAtKh' => $this->formatKhmerDate($v->created_at),
                'timestamp'    => $v->created_at?->getTimestamp() ?? 0,
                'isNew'        => !$state || $state->viewed_at === null,
                'isBookmarked' => (bool) ($state?->is_bookmarked ?? false),
            ];
        }
        $shown = $courseVideos->pluck('lesson_id')->filter()->all();
        foreach ($lessons as $l) {
            if (empty($l->video_url) || in_array($l->id, $shown)) {
                continue;
            }
            $cid = (int) ($l->course_id ?: $l->module?->course_id ?: 0);
            $course = $coursesMap->get($cid);
            if (!$course) {
                continue;
            }
            $key = 'les-' . $l->id;
            $state = $statesByKey->get($key);
            $isExternal = !empty($l->video_url) && (str_contains($l->video_url, 'youtube.com') || str_contains($l->video_url, 'youtu.be') || str_contains($l->video_url, 'vimeo.com'));
            $protectedBase = "/api/student/content/{$key}/download";

            $allItems[] = [
                'id'           => $key,
                'title'        => $l->title,
                'courseId'     => (int) $course->id,
                'courseName'   => $course->title_kh ?: $course->title,
                'lesson'       => $l->module?->title ?: '',
                'teacherName'  => $this->resolveTeacherName($course, $progressService),
                'type'         => 'video',
                'fileUrl'      => $isExternal ? $l->video_url : ($protectedBase . '?inline=1'),
                'downloadUrl'  => $isExternal || !$l->downloadable ? null : ($l->video_url ? $protectedBase : null),
                'fileSize'     => $l->duration_seconds ? $this->formatDuration((int) $l->duration_seconds) : 'វីដេអូ',
                'uploadedAt'   => $l->created_at?->toIso8601String() ?? now()->toIso8601String(),
                'uploadedAtKh' => $this->formatKhmerDate($l->created_at),
                'timestamp'    => $l->created_at?->getTimestamp() ?? 0,
                'isNew'        => !$state || $state->viewed_at === null,
                'isBookmarked' => (bool) ($state?->is_bookmarked ?? false),
            ];
        }

        $total = count($allItems);

        // Compute type counts respecting course + search filters (so chips reflect current scope)
        $scopedForCounts = array_filter($allItems, function (array $item) use ($courseFilter, $search, $coursesMap, $subject, $program) {
            $course = $coursesMap->get($item['courseId']);
            if (!$course || ($subject && $subject !== (int) $course->subject_id)
                || ($program && $program !== (int) $course->major_id)) {
                return false;
            }
            if ($courseFilter !== '' && $courseFilter !== 'all' && (int) $item['courseId'] !== (int) $courseFilter) {
                return false;
            }
            if ($search !== '') {
                $needle = mb_strtolower(trim($search), 'UTF-8');
                $haystack = mb_strtolower(
                    implode(' ', [$item['title'], $item['lesson'], $item['courseName'], $item['teacherName'],
                        $course->title, $course->code, $course->subject?->name, $course->subject?->name_kh,
                        $course->major?->name, $course->major?->name_kh]),
                    'UTF-8'
                );
                if (!str_contains($haystack, $needle)) {
                    return false;
                }
            }
            return true;
        });

        $countsByType = $this->emptyTypeCounts();
        $countsByType['all'] = count($scopedForCounts);
        foreach ($scopedForCounts as $item) {
            if (!empty($item['isBook'])) {
                $countsByType['book']++;
            }
            if (isset($countsByType[$item['type']])) {
                $countsByType[$item['type']]++;
            }
            if (!empty($item['isBookmarked'])) {
                $countsByType['bookmarked']++;
            }
        }

        // Apply type filter
        $filtered = array_values(array_filter($scopedForCounts, function (array $item) use ($typeFilter) {
            if ($typeFilter === '' || $typeFilter === 'all') {
                return true;
            }
            if ($typeFilter === 'book') {
                return !empty($item['isBook']);
            }
            if ($typeFilter === 'bookmarked') {
                return !empty($item['isBookmarked']);
            }
            return $item['type'] === $typeFilter;
        }));

        // Apply sorting
        if ($sort === 'alpha') {
            usort($filtered, fn (array $a, array $b) => strcmp($a['title'], $b['title']));
        } else {
            usort($filtered, fn (array $a, array $b) => ($b['timestamp'] <=> $a['timestamp']) ?: strcmp($a['title'], $b['title']));
        }

        // Strip internal sort timestamp before response
        $items = array_map(function (array $item) {
            unset($item['timestamp']);
            return $item;
        }, $filtered);

        return [
            'total'         => $total,
            'filteredTotal' => count($items),
            'countsByType'  => $countsByType,
            'courses'       => $courses,
            'items'         => $items,
        ];
    }

    /**
     * Verify the student is enrolled in the course that owns $contentKey, and return file metadata.
     */
    private function resolveAuthorizedItem(?User $user, string $contentKey): ?array
    {
        if (!$user || !preg_match('/^(mat|res|vid|les|lfile)-(\d+)$/', $contentKey, $m)) {
            return null;
        }

        $prefix = $m[1];
        $id = (int) $m[2];

        $enrolledIds = Enrollment::where('student_id', $user->id)
            ->whereIn('status', ['active', 'completed'])
            ->pluck('course_id')
            ->map(fn ($cid) => (int) $cid)
            ->all();

        if (empty($enrolledIds)) {
            return null;
        }

        if ($prefix === 'mat') {
            $mat = CourseMaterial::where('status', 'ready')->find($id);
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
            if (!$les->file_path && !$les->file_url) {
                return null;
            }
            return [
                'downloadable' => (bool) $les->downloadable,
                'course_id'    => $cid,
                'lesson_id'    => (int) $les->id,
                'title'        => $les->kh_title ?: $les->title,
                'file_name'    => $les->file_path ? basename($les->file_path) : ($les->title ?: 'document'),
                'storage_path' => $les->file_path,
                'external_url' => $les->file_url,
            ];
        }

        if ($prefix === 'vid') {
            $vid = CourseVideo::where('status', 'ready')->find($id);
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
            if (!$les->video_url) {
                return null;
            }
            return [
                'downloadable' => (bool) $les->downloadable,
                'course_id'    => $cid,
                'title'        => $les->title,
                'file_name'    => $les->title ? ($les->title . '.mp4') : 'lesson-video.mp4',
                'storage_path' => $isLocal ? $les->video_url : null,
                'external_url' => $isLocal ? null : $les->video_url,
            ];
        }

        return null;
    }

    private function isBook(?string ...$fields): bool
    {
        return (bool) preg_match('/(?:^|[^a-z])(?:e-?book|textbook|book|handbook)s?(?:[^a-z]|$)|សៀវភៅ/iu', implode(' ', $fields));
    }

    private function detectMaterialType(?string $rawType, ?string $fileName, ?string $fileUrl, ?string $filePath): string
    {
        $t = strtolower(trim((string) $rawType));
        $name = strtolower(trim((string) ($fileName ?: $fileUrl ?: $filePath ?: '')));

        if ($t === 'pdf' || str_ends_with($name, '.pdf')) {
            return 'pdf';
        }
        if (in_array($t, ['doc', 'docx', 'word'], true) || str_ends_with($name, '.doc') || str_ends_with($name, '.docx')) {
            return 'word';
        }
        if (in_array($t, ['ppt', 'pptx', 'slide', 'slides', 'presentation', 'powerpoint'], true) || str_ends_with($name, '.ppt') || str_ends_with($name, '.pptx')) {
            return 'powerpoint';
        }
        if (in_array($t, ['video', 'mp4', 'webm'], true) || str_ends_with($name, '.mp4') || str_ends_with($name, '.webm')) {
            return 'video';
        }
        if (in_array($t, ['link', 'url', 'external', 'youtube', 'github'], true) || (!empty($fileUrl) && empty($filePath) && str_starts_with((string) $fileUrl, 'http'))) {
            return 'link';
        }

        return 'pdf';
    }

    private function resolveTeacherName($course, CourseProgressService $progressService): string
    {
        if (!$course->teacher) {
            return 'គ្រូបង្រៀន';
        }
        $kh = $progressService->cleanTeacherNameKh($course->teacher, $course);
        return $kh ?: ($course->teacher->name_kh ?: $course->teacher->name ?: 'គ្រូបង្រៀន');
    }

    private function formatKhmerDate(?CarbonInterface $date): string
    {
        if (!$date) {
            return '—';
        }
        $day = $this->toKhmerDigits(str_pad((string) $date->day, 2, '0', STR_PAD_LEFT));
        $month = self::KH_MONTHS[$date->month] ?? $date->format('M');
        $year = $this->toKhmerDigits((string) $date->year);
        return "{$day} {$month} {$year}";
    }

    private function toKhmerDigits(string $value): string
    {
        return strtr($value, [
            '0' => '០', '1' => '១', '2' => '២', '3' => '៣', '4' => '៤',
            '5' => '៥', '6' => '៦', '7' => '៧', '8' => '៨', '9' => '៩',
        ]);
    }

    private function formatDuration(int $seconds): string
    {
        $mins = max(1, (int) round($seconds / 60));
        if ($mins >= 60) {
            $h = intdiv($mins, 60);
            $m = $mins % 60;
            return "{$h}h " . str_pad((string) $m, 2, '0', STR_PAD_LEFT) . 'm';
        }
        return "{$mins}m";
    }

    private function emptyTypeCounts(): array
    {
        return [
            'all'        => 0,
            'book'       => 0,
            'pdf'        => 0,
            'word'       => 0,
            'powerpoint' => 0,
            'video'      => 0,
            'link'       => 0,
            'bookmarked' => 0,
        ];
    }
}
