<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\Lesson;
use App\Models\Module;
use App\Services\CourseContentService;
use App\Support\VideoLink;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LessonController extends Controller
{
    public function __construct(private CourseContentService $content)
    {
    }

    public function store(Request $request, Module $module)
    {
        $data = $this->validated($request);
        $lesson = new Lesson([
            'module_id' => $module->id,
            'course_id' => $module->course_id,
            'order' => (int) $module->lessons()->max('order') + 1,
            'is_free_preview' => false,
            'downloadable' => true,
        ]);

        return $this->save($request, $lesson, $data, 'បានបន្ថែមមេរៀន។');
    }

    public function update(Request $request, Lesson $lesson)
    {
        return $this->save($request, $lesson, $this->validated($request, $lesson), 'បានរក្សាទុកមេរៀន។');
    }

    private function save(Request $request, Lesson $lesson, array $data, string $done)
    {
        $courseId = (int) ($lesson->course_id ?: $lesson->module?->course_id);
        $course = Course::findOrFail($courseId);
        $this->content->fillLesson($lesson, $data);
        $lesson->save();
        $this->content->addFiles($course, $lesson->id, $request->file('files', []));
        $this->content->changed($course);

        return back()->with('success', $done);
    }

    private function validated(Request $request, ?Lesson $lesson = null): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'kh_title' => 'nullable|string|max:255',
            'video_url' => ['nullable', 'string', 'max:255', function ($field, $value, $fail) use ($lesson) {
                if (trim($value) !== trim((string) $lesson?->video_url) && !VideoLink::parse($value)) {
                    $fail('សូមដាក់តំណ YouTube, Vimeo ឬឯកសារ .mp4 (https)។ (Please use a YouTube, Vimeo or .mp4 link.)');
                }
            }],
            'content' => 'nullable|string|max:20000',
            'minutes' => 'nullable|numeric|min:0|max:600',
            'downloadable' => 'sometimes|boolean',
        ] + ContentController::fileRules(), [
            'title.required' => 'សូមបំពេញចំណងជើងមេរៀន។ (Please enter a title.)',
        ] + ContentController::fileMessages());

        $hasFiles = $request->hasFile('files') || ($lesson && CourseMaterial::where('lesson_id', $lesson->id)->exists());
        if (!trim((string) ($data['video_url'] ?? '')) && !trim((string) ($data['content'] ?? '')) && !$hasFiles) {
            throw ValidationException::withMessages(['content' => 'សូមដាក់វីដេអូ អត្ថបទ ឬឯកសារយ៉ាងតិចមួយ។ (Add a video, a text or a file.)']);
        }

        return $data;
    }

    public function destroy(Lesson $lesson)
    {
        $courseId = (int) ($lesson->course_id ?: $lesson->module?->course_id);
        $this->content->removeLessons(collect([$lesson->id]));
        $this->content->changed($courseId);

        return back()->with('success', 'បានលុបមេរៀន។');
    }

    public function reorder(Request $request, Module $module)
    {
        $data = $request->validate(['lessons' => 'required|array', 'lessons.*' => 'integer']);
        $this->content->reorder(Lesson::class, 'module_id', $module->id, $data['lessons']);
        $this->content->changed((int) $module->course_id);

        return back();
    }

    /**
     * Official Teacher/Admin endpoint to upload or set a lesson video thumbnail.
     */
    public function updateThumbnail(Request $request, Lesson $lesson)
    {
        $user = $request->user();
        $course = $lesson->course;

        $isOwnerOrAdmin = in_array($user->role, ['admin', 'super_admin'], true)
            || ($course && (int) $course->teacher_id === (int) $user->id);

        if (!$isOwnerOrAdmin) {
            abort(403, 'Unauthorized');
        }

        $thumbnailValue = null;
        if ($request->boolean('remove')) {
            $thumbnailValue = null;
        } elseif ($request->hasFile('thumbnail_file')) {
            $request->validate([
                'thumbnail_file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            ]);
            $file = $request->file('thumbnail_file');
            $mime = $file->getMimeType() ?: 'image/jpeg';
            $thumbnailValue = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($file->getRealPath()));
        } elseif ($request->filled('thumbnail_data')) {
            $dataUri = trim((string) $request->input('thumbnail_data'));
            if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,[A-Za-z0-9+\/=]+$/', $dataUri)) {
                return response()->json(['ok' => false, 'error' => 'Invalid image data format.'], 422);
            }
            $thumbnailValue = $dataUri;
        } elseif ($request->filled('thumbnail_url')) {
            $request->validate(['thumbnail_url' => ['required', 'url', 'max:1000']]);
            $thumbnailValue = trim((string) $request->input('thumbnail_url'));
        }

        $lesson->thumbnail = $thumbnailValue;
        $lesson->save();

        if ($request->expectsJson() && !$request->header('X-Inertia')) {
            return response()->json(['ok' => true, 'thumbnail' => $lesson->thumbnail]);
        }

        return back()->with('success', 'Lesson thumbnail updated successfully.');
    }
}
