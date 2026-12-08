<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CourseMaterial;
use App\Models\CourseVideo;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonResource;
use App\Models\StudentContentState;
use App\Models\User;
use App\Services\CourseProgressService;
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
            'course' => ['nullable', 'string', 'max:32'],
            'type'   => ['nullable', 'string', 'in:all,pdf,word,powerpoint,video,link,bookmarked'],
            'q'      => ['nullable', 'string', 'max:120'],
            'sort'   => ['nullable', 'string', 'in:newest,alpha'],
        ]);

        $payload = $this->buildPayload(
            $request->user(),
            $validated['course'] ?? '',
            $validated['type'] ?? 'all',
            $validated['q'] ?? '',
            $validated['sort'] ?? 'newest'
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

        // Increment download_count for CourseMaterial downloads (non-inline)
        if (!$inline && !empty($resolved['material_id'])) {
            try {
                CourseMaterial::where('id', $resolved['material_id'])->increment('download_count');
            } catch (\Throwable $e) {
                // Non-blocking
            }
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

        abort(404, 'រកមិនឃើញឯកសារនៅលើម៉ាស៊ីនមេទេ។');
    }

    /**
     * Build the full structured content payload for both API and initial Inertia render.
     */
    public function buildPayload(
        ?User $user,
        string $courseFilter = '',
        string $typeFilter = 'all',
        string $search = '',
        string $sort = 'newest'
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
                'course:id,title,title_kh,code,teacher_id',
                'course.teacher:id,name,name_kh,role',
            ])
            ->get();

        $enrolledCourseIds = $enrollments->pluck('course_id')->unique()->filter()->values()->all();
        $coursesMap = $enrollments->pluck('course')->keyBy('id');

        $courses = $enrollments->map(fn ($enr) => [
            'id'     => (int) $enr->course->id,
            'name'   => $enr->course->title_kh ?: $enr->course->title,
            'nameEn' => $enr->course->title,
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
            $materials = CourseMaterial::whereIn('course_id', $enrolledCourseIds)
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
                    'id'           => $key,
                    'title'        => $m->title,
                    'courseId'     => (int) $course->id,
                    'courseName'   => $course->title_kh ?: $course->title,
                    'lesson'       => $m->lesson?->title ?: '',
                    'teacherName'  => $this->resolveTeacherName($course, $progressService),
                    'type'         => $type,
                    'fileUrl'      => $isExternalLink ? ($m->file_url ?: '#') : ($protectedBase . '?inline=1'),
                    'downloadUrl'  => $isExternalLink ? null : $protectedBase,
                    'fileSize'     => $isExternalLink ? 'តំណភ្ជាប់' : ($m->file_size ?: ($m->slide_count ? "{$m->slide_count} ស្លាយ" : '—')),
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
                    ->orWhereHas('module', fn ($mq) => $mq->whereIn('course_id', $enrolledCourseIds));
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
                'id'           => $key,
                'title'        => $l->kh_title ?: $l->title,
                'courseId'     => (int) $course->id,
                'courseName'   => $course->title_kh ?: $course->title,
                'lesson'       => $l->module?->title ?: '',
                'teacherName'  => $this->resolveTeacherName($course, $progressService),
                'type'         => $type,
                'fileUrl'      => $isExternalLink ? ($l->file_url ?: '#') : ($protectedBase . '?inline=1'),
                'downloadUrl'  => $isExternalLink ? null : $protectedBase,
                'fileSize'     => $isExternalLink ? 'តំណភ្ជាប់' : strtoupper($type),
                'uploadedAt'   => $l->created_at?->toIso8601String() ?? now()->toIso8601String(),
                'uploadedAtKh' => $this->formatKhmerDate($l->created_at),
                'timestamp'    => $l->created_at?->getTimestamp() ?? 0,
                'isNew'        => !$state || $state->viewed_at === null,
                'isBookmarked' => (bool) ($state?->is_bookmarked ?? false),
            ];
        }

        // 3. Course Videos (supplemental video materials; falls back to video lessons if CourseVideo is empty)
        $courseVideos = Schema::hasTable('course_videos')
            ? CourseVideo::whereIn('course_id', $enrolledCourseIds)->with(['lesson:id,title'])->latest()->get()
            : collect();

        if ($courseVideos->isNotEmpty()) {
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
        } else {
            foreach ($lessons as $l) {
                if (empty($l->video_url) && $l->type !== 'video') {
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
                    'fileUrl'      => $isExternal ? $l->video_url : ($l->video_url ?: ($protectedBase . '?inline=1')),
                    'downloadUrl'  => $isExternal ? null : ($l->video_url ? $protectedBase : null),
                    'fileSize'     => $l->duration_seconds ? $this->formatDuration((int) $l->duration_seconds) : 'វីដេអូ',
                    'uploadedAt'   => $l->created_at?->toIso8601String() ?? now()->toIso8601String(),
                    'uploadedAtKh' => $this->formatKhmerDate($l->created_at),
                    'timestamp'    => $l->created_at?->getTimestamp() ?? 0,
                    'isNew'        => !$state || $state->viewed_at === null,
                    'isBookmarked' => (bool) ($state?->is_bookmarked ?? false),
                ];
            }
        }

        $total = count($allItems);

        // Compute type counts respecting course + search filters (so chips reflect current scope)
        $scopedForCounts = array_filter($allItems, function (array $item) use ($courseFilter, $search) {
            if ($courseFilter !== '' && $courseFilter !== 'all' && (int) $item['courseId'] !== (int) $courseFilter) {
                return false;
            }
            if ($search !== '') {
                $needle = mb_strtolower(trim($search), 'UTF-8');
                $haystack = mb_strtolower(
                    implode(' ', [$item['title'], $item['lesson'], $item['courseName'], $item['teacherName']]),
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
            $mat = CourseMaterial::find($id);
            if (!$mat || !in_array((int) $mat->course_id, $enrolledIds, true)) {
                return null;
            }
            return [
                'course_id'    => (int) $mat->course_id,
                'material_id'  => (int) $mat->id,
                'title'        => $mat->title,
                'file_name'    => $mat->file_name,
                'storage_path' => $mat->file_path,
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
                'title'        => $les->kh_title ?: $les->title,
                'file_name'    => $les->file_path ? basename($les->file_path) : ($les->title ?: 'document'),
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
                'storage_path' => $isLocal ? $les->video_url : null,
                'external_url' => $isLocal ? null : $les->video_url,
            ];
        }

        return null;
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
            'pdf'        => 0,
            'word'       => 0,
            'powerpoint' => 0,
            'video'      => 0,
            'link'       => 0,
            'bookmarked' => 0,
        ];
    }
}
