<?php

namespace App\Services;

use App\Models\CourseMaterial;
use App\Models\LibraryItem;
use App\Models\StudentContentState;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Digital Library: what administrators put on its shelves, together with the files teachers
 * added to the courses a student takes.
 */
class LibraryService
{
    public const CATEGORIES = ['book', 'research', 'guide', 'document'];

    /** Who may read an item: every student, or the students of its program. */
    public const EVERYONE = 'all';

    public const PROGRAM = 'program';

    /** Kept in the database (see StoredFiles); anything larger is given as a link. */
    public const MAX_FILE_KB = 40 * 1024;

    public const MAX_COVER_KB = 2 * 1024;

    public const FILE_TYPES = ['pdf', 'epub', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'webp'];

    /** One sample page that an earlier version attached to every course. */
    private const SAMPLE = '/files/syllabus.pdf';

    public static function createSchema(): void
    {
        if (! Schema::hasTable('library_items')) {
            Schema::create('library_items', function (Blueprint $table) {
                $table->id();
                $table->string('title', 200);
                $table->string('title_kh', 200)->nullable();
                $table->string('author', 150)->nullable();
                $table->text('description')->nullable();
                $table->string('category', 20);
                $table->foreignId('major_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
                $table->string('access', 10)->default(self::EVERYONE);
                $table->unsignedSmallInteger('year')->nullable();
                $table->string('url', 500)->nullable(); // a link instead of a file
                $table->string('file_name', 200)->nullable();
                $table->unsignedBigInteger('size_bytes')->nullable();
                $table->unsignedInteger('cover_version')->default(0); // 0: no cover picture
                $table->boolean('downloadable')->default(true);
                $table->boolean('published')->default(false)->index();
                $table->unsignedInteger('downloads')->default(0);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
        if (! Schema::hasColumn('student_content_states', 'downloaded_at')) {
            Schema::table('student_content_states', fn (Blueprint $table) => $table->timestamp('downloaded_at')->nullable()->after('viewed_at'));
        }
    }

    /** Call before opening a transaction: creating a table would end the transaction in MySQL. */
    public static function ready(): void
    {
        StoredFiles::ensure('library_items',
            fn () => Schema::hasTable('library_items') && Schema::hasColumn('student_content_states', 'downloaded_at'),
            fn () => self::createSchema());
        StoredFiles::ready();
    }

    // ---- Students

    /** @return array{items: list<array>, programs: list<array>, subjects: list<array>} */
    public static function forStudent(User $student): array
    {
        self::ready();
        $courses = self::coursesOf($student);
        $states = StudentContentState::where('user_id', $student->id)->get()->keyBy('content_key');

        $items = LibraryItem::openTo(self::programsOf($student, $courses))->latest('id')->get()->map(fn (LibraryItem $item) => [
            'key' => "lib-{$item->id}",
            'title' => $item->title,
            'title_kh' => $item->title_kh,
            'author' => $item->author,
            'about' => $item->description,
            'category' => $item->category,
            'program' => $item->major_id,
            'subject' => $item->subject_id,
            'year' => $item->year,
            'name' => $item->file_name,
            'link' => $item->url,
            'size' => $item->size_bytes ? CourseContentService::size($item->size_bytes) : null,
            'cover' => $item->cover_version ? "/api/student/content/lib-{$item->id}/cover?v={$item->cover_version}" : null,
            'downloads' => $item->downloads,
            'downloadable' => $item->downloadable,
            'added' => $item->created_at,
        ])->toBase();
        if ($courses->isNotEmpty()) {
            $items = $items->concat(self::courseFiles($courses));
        }

        $items = $items->map(function (array $item) use ($states) {
            $state = $states->get($item['key']);
            $link = $item['link'] ?? null;
            $file = "/api/student/content/{$item['key']}/download";

            return [
                'format' => $item['format'] ?? self::format($item['name'] ?? null, $link),
                'preview' => $link ?: "{$file}?inline=1",
                'download' => $link || ! ($item['downloadable'] ?? true) ? null : $file,
                'added' => Carbon::parse($item['added'])->toIso8601String(),
                'opened' => (bool) $state?->viewed_at,
                'saved' => (bool) $state?->is_bookmarked,
                'downloaded_at' => $state?->downloaded_at?->toIso8601String(),
                'name' => preg_replace('#^.*[/\\\\]#', '', (string) ($item['name'] ?? '')),
            ] + array_diff_key($item, ['downloadable' => 1]);
        })->sort(self::newestFirst(...))->values();

        return ['items' => $items->all(), ...self::shelves($items->pluck('program'), $items->pluck('subject'))];
    }

    /** Newest day first; files a course received on the same day keep the order of its lessons. */
    private static function newestFirst(array $a, array $b): int
    {
        return substr($b['added'], 0, 10) <=> substr($a['added'], 0, 10)
            ?: ($a['course']['id'] ?? 0) <=> ($b['course']['id'] ?? 0)
            ?: (isset($a['course']) ? strnatcmp($a['key'], $b['key']) : $b['added'] <=> $a['added']);
    }

    /** The active and finished courses of a student, one row each. */
    private static function coursesOf(User $student): Collection
    {
        return DB::table('enrollments as e')->join('courses as c', 'c.id', '=', 'e.course_id')->leftJoin('users as u', 'u.id', '=', 'c.teacher_id')
            ->where('e.student_id', $student->id)->whereIn('e.status', ['active', 'completed'])
            ->get(['c.id', 'c.title', 'c.title_kh', 'c.major_id', 'c.subject_id', 'c.thumbnail', 'u.name as teacher', 'u.name_kh as teacher_kh', 'u.avatar'])->keyBy('id');
    }

    /** Their own program and those of the courses they take. @return list<int> */
    public static function programsOf(User $student, ?Collection $courses = null): array
    {
        $courses ??= self::coursesOf($student);

        return $courses->pluck('major_id')->push($student->major_id)->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /** Files, links and videos that teachers added to these courses. */
    private static function courseFiles(Collection $courses): Collection
    {
        $ids = $courses->keys();
        // Some lessons have no course of their own, only a module.
        $inCourse = fn ($query) => $query->whereIn(DB::raw('COALESCE(l.course_id, m.course_id)'), $ids);
        $describe = fn (int $courseId, array $item) => $item + [
            'title_kh' => null,
            'category' => 'document',
            'program' => $courses[$courseId]->major_id,
            'subject' => $courses[$courseId]->subject_id,
            'course' => ['id' => $courseId, 'title' => $courses[$courseId]->title, 'title_kh' => $courses[$courseId]->title_kh, 'image' => $courses[$courseId]->thumbnail, 'teacher_photo' => $courses[$courseId]->avatar],
            'author' => $courses[$courseId]->teacher,
            'author_kh' => $courses[$courseId]->teacher_kh,
        ];
        $content = app(CourseContentService::class);

        $materials = CourseMaterial::whereIn('course_id', $ids)->with('lesson:id,title,kh_title')->get()
            ->filter(fn (CourseMaterial $file) => $file->file_url !== self::SAMPLE && $content->isAvailable($file))
            ->map(fn (CourseMaterial $file) => $describe($file->course_id, [
                'key' => "mat-{$file->id}",
                'title' => $file->title,
                'lesson' => $file->lesson?->only(['title', 'kh_title']),
                'name' => $file->file_name ?: $file->file_path ?: $file->file_url,
                'link' => $file->file_path ? null : self::address($file->file_url),
                'size' => $file->file_size,
                'downloads' => (int) $file->download_count,
                'added' => $file->created_at,
            ]));

        $resources = $inCourse(DB::table('lesson_resources as r')->join('lessons as l', 'l.id', '=', 'r.lesson_id')->leftJoin('modules as m', 'm.id', '=', 'l.module_id'))
            ->whereNotNull('r.disk_path')
            ->get(['r.*', 'l.title as lesson', 'l.kh_title', DB::raw('COALESCE(l.course_id, m.course_id) as course')])
            ->filter(fn ($file) => $content->fileExists($file->disk_path))
            ->map(fn ($file) => $describe($file->course, [
                'key' => "res-{$file->id}",
                'title' => $file->title,
                'lesson' => ['title' => $file->lesson, 'kh_title' => $file->kh_title],
                'name' => $file->original_name ?: $file->disk_path,
                'size' => $file->size_bytes ? CourseContentService::size($file->size_bytes) : null,
                'added' => $file->created_at,
            ]));

        $lessons = $inCourse(DB::table('lessons as l')->leftJoin('modules as m', 'm.id', '=', 'l.module_id'))
            ->where(fn ($q) => $q->whereNotNull('l.file_path')->orWhereNotNull('l.file_url')->orWhereNotNull('l.video_url'))
            ->get(['l.id', 'l.title', 'l.kh_title', 'l.file_path', 'l.file_url', 'l.video_url', 'l.downloadable', 'l.created_at', DB::raw('COALESCE(l.course_id, m.course_id) as course')]);
        $lessonFiles = $lessons->filter(fn ($l) => self::address($l->file_url) || $content->fileExists($l->file_path))
            ->map(fn ($l) => $describe($l->course, [
                'key' => "lfile-{$l->id}",
                'title' => $l->title,
                'title_kh' => $l->kh_title,
                'name' => $l->file_path ?: $l->file_url,
                'link' => $l->file_path ? null : self::address($l->file_url),
                'downloadable' => (bool) $l->downloadable,
                'added' => $l->created_at,
            ]));

        $videos = DB::table('course_videos')->whereIn('course_id', $ids)->get();
        $courseVideos = $videos->filter(fn ($v) => self::address($v->cloudinary_url) || $content->fileExists($v->video_path))
            ->map(fn ($v) => $describe($v->course_id, [
                'key' => "vid-{$v->id}",
                'title' => $v->title,
                'category' => 'video',
                'format' => 'video',
                'link' => $v->video_path ? null : self::address($v->cloudinary_url),
                'added' => $v->created_at,
            ]));
        $lessonVideos = $lessons->whereNotIn('id', $videos->pluck('lesson_id')->filter())
            ->filter(fn ($l) => self::address($l->video_url) || $content->fileExists($l->video_url))
            ->map(fn ($l) => $describe($l->course, [
                'key' => "les-{$l->id}",
                'title' => $l->title,
                'title_kh' => $l->kh_title,
                'category' => 'video',
                'format' => 'video',
                'link' => self::address($l->video_url),
                'downloadable' => (bool) $l->downloadable,
                'added' => $l->created_at,
            ]));

        return collect()->concat($materials)->concat($resources)->concat($lessonFiles)->concat($courseVideos)->concat($lessonVideos);
    }

    private static function address(?string $value): ?string
    {
        return preg_match('#^https?://#i', (string) $value) ? $value : null;
    }

    public static function format(?string $name, ?string $link = null): string
    {
        $ext = strtolower(pathinfo((string) ($name ?: parse_url((string) $link, PHP_URL_PATH)), PATHINFO_EXTENSION));

        return match (true) {
            $ext === 'pdf' => 'pdf',
            $ext === 'epub' => 'epub',
            in_array($ext, ['doc', 'docx'], true) => 'word',
            in_array($ext, ['ppt', 'pptx'], true) => 'powerpoint',
            in_array($ext, ['xls', 'xlsx', 'csv'], true) => 'excel',
            in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) => 'image',
            $link !== null => 'link',
            default => 'file',
        };
    }

    /** Names of the programs and subjects that have something in the library. */
    private static function shelves(Collection $programs, Collection $subjects): array
    {
        $names = fn (string $table, array $columns, Collection $ids) => DB::table($table)->orderBy('name')->get($columns)->whereIn('id', $ids->filter()->unique())->values()->all();

        return [
            'programs' => $names('majors', ['id', 'name', 'name_kh'], $programs),
            'subjects' => $names('subjects', ['id', 'name', 'name_kh', 'major_id'], $subjects),
        ];
    }

    // ---- Administrators

    public static function save(?LibraryItem $item, array $data, ?UploadedFile $file, ?UploadedFile $cover, bool $withoutCover, User $by): LibraryItem
    {
        self::ready();

        return DB::transaction(function () use ($item, $data, $file, $cover, $withoutCover, $by) {
            $item ??= new LibraryItem(['created_by' => $by->id]);
            $item->fill($data);
            if ($file) {
                $item->fill(['file_name' => mb_substr($file->getClientOriginalName(), 0, 200), 'size_bytes' => (int) $file->getSize()]);
            } elseif ($item->url) {
                $item->fill(['file_name' => null, 'size_bytes' => null]);
            }
            if ($cover) {
                $item->cover_version = max(time(), $item->cover_version + 1);
            } elseif ($withoutCover) {
                $item->cover_version = 0;
            }
            $item->save();

            if ($file) {
                StoredFiles::put($item->fileSlot(), $file, CourseContentService::mime($file));
            } elseif ($item->url) {
                StoredFiles::delete($item->fileSlot());
            }
            if ($cover) {
                StoredFiles::put($item->coverSlot(), $cover, (string) StoredFiles::imageType($cover));
            } elseif ($withoutCover) {
                StoredFiles::delete($item->coverSlot());
            }

            return $item;
        });
    }

    public static function remove(LibraryItem $item): void
    {
        self::ready();
        DB::transaction(function () use ($item) {
            StoredFiles::delete($item->fileSlot());
            StoredFiles::delete($item->coverSlot());
            StudentContentState::where('content_key', "lib-{$item->id}")->delete();
            $item->delete();
        });
    }
}
