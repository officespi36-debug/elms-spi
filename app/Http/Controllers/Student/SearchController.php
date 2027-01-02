<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LibraryItem;
use App\Models\Quiz;
use App\Services\LibraryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/** The search box in the student's top bar: courses, and what is inside the courses they are enrolled in. */
class SearchController extends Controller
{
    private const EACH = 5;

    public function __invoke(Request $request): JsonResponse
    {
        $q = trim((string) ($request->validate(['q' => 'required|string|max:100'])['q']));
        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $user = $request->user();
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $mine = Enrollment::where('student_id', $user->id)->whereIn('status', ['active', 'completed'])->pluck('course_id')->unique()->values();
        $of = fn (?Course $course) => ['note_en' => $course?->title ?? '', 'note_km' => $course?->title_kh ?: ($course?->title ?? '')];

        $courses = Course::where('status', 'published')
            ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('title_kh', 'like', $like)->orWhere('code', 'like', $like))
            ->orderBy('title')->take(20)->get(['id', 'title', 'title_kh', 'code'])
            ->sortByDesc(fn ($course) => $mine->contains($course->id))->take(self::EACH)
            ->map(fn ($course) => [
                'key' => "course:{$course->id}",
                'type' => 'course',
                'title_en' => $course->title,
                'title_km' => $course->title_kh ?: $course->title,
                'note_en' => $mine->contains($course->id) ? 'Enrolled' : 'Not enrolled yet',
                'note_km' => $mine->contains($course->id) ? 'បានចុះឈ្មោះ' : 'មិនទាន់ចុះឈ្មោះ',
                'href' => "/student/courses/{$course->id}/overview",
            ]);

        $lessons = $mine->isEmpty() ? collect() : Lesson::where(fn ($w) => $w->where('title', 'like', $like)->orWhere('kh_title', 'like', $like))
            ->where(fn ($w) => $w->whereIn('course_id', $mine)->orWhereHas('module', fn ($m) => $m->whereIn('course_id', $mine)))
            ->with(['course:id,title,title_kh', 'module:id,course_id', 'module.course:id,title,title_kh'])
            ->orderBy('id')->take(self::EACH)->get(['id', 'course_id', 'module_id', 'title', 'kh_title'])
            ->map(function ($lesson) use ($of) {
                $course = $lesson->course ?? $lesson->module?->course;

                return ['key' => "lesson:{$lesson->id}", 'type' => 'lesson', 'title_en' => $lesson->title, 'title_km' => $lesson->kh_title ?: $lesson->title,
                    'href' => "/student/my-courses/{$course?->id}/lessons/{$lesson->id}"] + $of($course);
            });

        $tasks = $mine->isEmpty() ? collect() : Quiz::whereIn('course_id', $mine)->where('status', 'published')->where('title', 'like', $like)
            // The page of an assignment is closed to students of another major.
            ->when($user->major_id, fn ($w) => $w->where(fn ($w) => $w->where('type', '!=', 'assignment')->orWhereHas('course', fn ($c) => $c->whereIn('major_id', \App\Support\Programs::peers((int) $user->major_id)))))
            ->with('course:id,title,title_kh')->latest('id')->take(self::EACH)->get(['id', 'course_id', 'type', 'title'])
            ->map(fn ($quiz) => ['key' => "quiz:{$quiz->id}", 'type' => $quiz->type === 'assignment' ? 'assignment' : 'quiz', 'title_en' => $quiz->title, 'title_km' => $quiz->title,
                'href' => $quiz->type === 'assignment' ? "/student/assignments/{$quiz->id}" : "/student/quiz/{$quiz->id}"] + $of($quiz->course));

        $files = $mine->isEmpty() || !Schema::hasTable('course_materials') ? collect() : CourseMaterial::whereIn('course_id', $mine)
            ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('file_name', 'like', $like))
            ->with('course:id,title,title_kh')->latest('id')->take(self::EACH)->get()
            ->map(fn ($file) => ['key' => "file:{$file->id}", 'type' => 'file', 'title_en' => $file->title, 'title_km' => $file->title,
                'href' => "/student/content?open=mat-{$file->id}"] + $of($file->course));

        LibraryService::ready();
        $library = LibraryItem::openTo(LibraryService::programsOf($user))
            ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('title_kh', 'like', $like)->orWhere('author', 'like', $like))
            ->latest('id')->take(self::EACH)->get(['id', 'title', 'title_kh', 'author'])
            ->map(fn ($item) => ['key' => "library:{$item->id}", 'type' => 'file', 'title_en' => $item->title, 'title_km' => $item->title_kh ?: $item->title,
                'note_en' => $item->author ?: 'Digital Library', 'note_km' => $item->author ?: 'បណ្ណាល័យឌីជីថល', 'href' => "/student/content?open=lib-{$item->id}"]);

        return response()->json(['results' => collect()->concat($courses)->concat($lessons)->concat($tasks)->concat($library)->concat($files)->values()]);
    }
}
