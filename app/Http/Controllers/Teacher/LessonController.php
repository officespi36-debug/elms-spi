<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Module;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LessonController extends Controller
{
    public function index(Module $module)
    {
        return response()->json($module->lessons);
    }

    public function store(Request $request, Module $module)
    {
        $data = $request->validate([
            'title'     => 'required|string|max:255',
            'type'      => 'required|in:video,pdf,slides,notes',
            'video_url' => 'nullable|string',
            'thumbnail' => 'nullable|string',
            'content'   => 'nullable|string',
            'is_free'   => 'boolean'
        ]);

        $lessonData = [
            'title'     => $data['title'],
            'type'      => $data['type'],
            'video_url' => $data['video_url'] ?? null,
            'thumbnail' => $data['thumbnail'] ?? null,
            'content'   => $data['content'] ?? null,
            'is_free_preview' => $request->boolean('is_free'),
            'order'     => $module->lessons()->max('order') + 1,
            'course_id' => $module->course_id,
            'downloadable' => false,
        ];

        $module->lessons()->create($lessonData);
        return back()->with('success', 'Lesson created successfully');
    }

    public function update(Request $request, Lesson $lesson)
    {
        $data = $request->validate([
            'title'     => 'required|string|max:255',
            'type'      => 'required|in:video,pdf,slides,notes',
            'video_url' => 'nullable|string',
            'thumbnail' => 'nullable|string',
            'content'   => 'nullable|string',
            'is_free'   => 'boolean'
        ]);

        $updateData = [
            'title' => $data['title'],
            'type' => $data['type'],
            'video_url' => $data['video_url'] ?? null,
            'content' => $data['content'] ?? null,
            'is_free_preview' => $request->boolean('is_free'),
        ];
        if (array_key_exists('thumbnail', $data)) {
            $updateData['thumbnail'] = $data['thumbnail'];
        }

        $lesson->update($updateData);

        return back()->with('success', 'Lesson updated successfully');
    }

    public function destroy(Lesson $lesson)
    {
        $lesson->delete();
        return back()->with('success', 'Lesson deleted successfully');
    }

    public function reorder(Request $request, Module $module)
    {
        $request->validate(['lessons' => 'required|array']);
        
        foreach ($request->lessons as $index => $id) {
            Lesson::where('id', $id)->where('module_id', $module->id)
                ->update(['order' => $index]);
        }
        
        return response()->json(['success' => true]);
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
