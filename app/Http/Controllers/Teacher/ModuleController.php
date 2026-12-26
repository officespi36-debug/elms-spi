<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Module;
use App\Services\CourseContentService;
use Illuminate\Http\Request;

class ModuleController extends Controller
{
    public function __construct(private CourseContentService $content)
    {
    }

    public function index(Course $course)
    {
        return redirect()->route('teacher.courses.workspace', ['course' => $course->id, 'tab' => 'curriculum']);
    }

    public function store(Request $request, Course $course)
    {
        $course->modules()->create($this->names($request) + ['order' => (int) $course->modules()->max('order') + 1]);
        $this->content->changed($course);

        return back()->with('success', 'បានបន្ថែម Module។');
    }

    public function update(Request $request, Module $module)
    {
        $module->update($this->names($request));
        $this->content->changed((int) $module->course_id);

        return back()->with('success', 'បានរក្សាទុក។');
    }

    public function destroy(Module $module)
    {
        $courseId = (int) $module->course_id;
        $this->content->removeLessons($module->lessons()->pluck('id'));
        $module->delete();
        $this->content->changed($courseId);

        return back()->with('success', 'បានលុប Module។');
    }

    public function reorder(Request $request, Course $course)
    {
        $data = $request->validate(['modules' => 'required|array', 'modules.*' => 'integer']);
        $this->content->reorder(Module::class, 'course_id', $course->id, $data['modules']);
        $this->content->changed($course);

        return back();
    }

    private function names(Request $request): array
    {
        return $request->validate(
            ['title' => 'required|string|max:255', 'kh_title' => 'nullable|string|max:255'],
            ['title.required' => 'សូមបំពេញឈ្មោះ Module។ (Please enter a name.)'],
        );
    }
}
