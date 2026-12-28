<?php

namespace App\Services;

use App\Models\CourseMaterial;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\LessonResource;
use App\Models\User;
use App\Support\LessonText;
use App\Support\VideoLink;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** What a student may keep on a device to study without internet: lessons of their own courses that the teacher allows. */
class OfflineLearningService
{
    /** @return list<array<string, mixed>> */
    public function courses(User $user): array
    {
        $courses = Enrollment::where('student_id', $user->id)->whereIn('status', ['active', 'completed'])
            ->whereHas('course', fn ($q) => $q->where('status', 'published'))
            ->with('course:id,title,title_kh,code')->latest('id')->get()->pluck('course')->unique('id')->values();
        if ($courses->isEmpty()) {
            return [];
        }

        $lessons = $this->lessonsOf($courses->pluck('id')->all());
        $ids = $lessons->pluck('id')->all();
        $done = LessonProgress::where('user_id', $user->id)->whereIn('lesson_id', $ids)->whereNotNull('completed_at')->pluck('lesson_id')->flip();
        $seconds = LessonProgress::where('user_id', $user->id)->whereIn('lesson_id', $ids)->pluck('seconds_watched', 'lesson_id');
        $files = LessonResource::whereIn('lesson_id', $ids)->selectRaw('lesson_id, count(*) as n, sum(size_bytes) as bytes')->groupBy('lesson_id')->get()->keyBy('lesson_id');
        $materials = CourseMaterial::whereIn('lesson_id', $ids)->selectRaw('lesson_id, count(*) as n')->groupBy('lesson_id')->pluck('n', 'lesson_id');

        return $courses->map(function ($course) use ($lessons, $done, $seconds, $files, $materials) {
            $before = true; // the first lesson is always open; the next one opens when this one is finished

            return [
                'id' => (int) $course->id,
                'title' => ['km' => $course->title_kh ?: $course->title, 'en' => $course->title],
                'code' => $course->code,
                'lessons' => $lessons->where('course', $course->id)->values()->map(function ($l) use (&$before, $done, $seconds, $files, $materials) {
                    $completed = $done->has($l->id);
                    $row = [
                        'id' => (int) $l->id,
                        'title' => ['km' => $l->kh_title ?: $l->title, 'en' => $l->title],
                        'module' => ['km' => $l->module_kh ?: (string) $l->module, 'en' => (string) $l->module],
                        'allowed' => (bool) $l->downloadable,
                        'done' => $completed,
                        'open' => $before || $completed,
                        'video' => $this->video($l->video_url)['kind'] ?? null,
                        'length' => (int) $l->duration_seconds,
                        'watched' => (int) ($seconds[$l->id] ?? 0),
                        'files' => (int) ($files[$l->id]->n ?? 0) + (int) ($materials[$l->id] ?? 0),
                        'changed' => (string) $l->updated_at,
                    ];
                    $before = $completed;

                    return $row;
                })->all(),
            ];
        })->all();
    }

    /** Everything one lesson needs on the device. */
    public function lesson(User $user, Lesson $lesson): array
    {
        $courseId = (int) ($lesson->course_id ?: $lesson->module?->course_id);
        abort_unless(Enrollment::where(['student_id' => $user->id, 'course_id' => $courseId])->whereIn('status', ['active', 'completed'])
            ->whereHas('course', fn ($q) => $q->where('status', 'published'))->exists(), 403, 'អ្នកមិនបានចុះឈ្មោះវគ្គនេះទេ (You are not enrolled in this course)');
        abort_unless($lesson->downloadable, 403, 'គ្រូមិនអនុញ្ញាតឲ្យទាញយកមេរៀននេះទេ (The teacher does not allow this lesson to be saved)');

        $files = LessonResource::where('lesson_id', $lesson->id)->orderBy('sort_order')->orderBy('id')->get()->map(fn ($f) => [
            'id' => "res-{$f->id}", 'title' => $f->title, 'name' => $f->original_name ?: $f->title, 'url' => "/api/student/content/res-{$f->id}/download",
        ])->concat(CourseMaterial::where('lesson_id', $lesson->id)->orderBy('id')->get()->map(fn ($f) => [
            'id' => "mat-{$f->id}", 'title' => $f->title, 'name' => $f->file_name ?: $f->title, 'url' => "/api/student/content/mat-{$f->id}/download",
        ]))->values()->all();

        return [
            'id' => (int) $lesson->id,
            'course_id' => $courseId,
            'text' => LessonText::own($lesson->content),
            'summary' => LessonText::own($lesson->summary),
            'objectives' => LessonText::ownList($lesson->objectives),
            'video' => $this->video($lesson->video_url),
            'files' => $files,
        ];
    }

    /** A video file can be kept on the device. YouTube and Vimeo only play online. */
    private function video(?string $address): ?array
    {
        if (trim((string) $address) === '') {
            return null;
        }
        $video = VideoLink::parse($address);

        return ['kind' => $video && $video['provider'] === 'mp4' ? 'file' : 'online', 'url' => $video['url'] ?? trim((string) $address)];
    }

    /** In the order of the course page. Lessons without a module count only in courses that have no modules with lessons. */
    private function lessonsOf(array $courseIds): Collection
    {
        $rows = DB::table('lessons as l')->leftJoin('modules as m', 'm.id', '=', 'l.module_id')
            ->whereIn(DB::raw('COALESCE(m.course_id, l.course_id)'), $courseIds)
            ->orderBy('m.order')->orderBy('m.id')->orderBy('l.order')->orderBy('l.id')
            ->get(['l.id', 'l.title', 'l.kh_title', 'l.video_url', 'l.duration_seconds', 'l.downloadable', 'l.updated_at', 'm.id as module_id',
                'm.title as module', 'm.kh_title as module_kh', DB::raw('COALESCE(m.course_id, l.course_id) as course')]);

        return $rows->groupBy('course')->flatMap(fn ($of) => ($inModules = $of->whereNotNull('module_id'))->isNotEmpty() ? $inModules : $of)->values();
    }
}
