<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseGradeRule;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\CourseResultService;
use App\Support\Csv;
use App\Support\LocalTime;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** How the students of the teacher's own courses stand. */
class ReportController extends Controller
{
    public function __construct(private CourseResultService $results) {}

    public function index(Request $request)
    {
        $courses = Course::where('teacher_id', $request->user()->id)->orderBy('title')->get(['id', 'title', 'title_kh']);
        $students = Enrollment::whereIn('course_id', $courses->pluck('id'))->whereIn('status', ['active', 'completed'])
            ->selectRaw('course_id, count(distinct student_id) as total')->groupBy('course_id')->pluck('total', 'course_id');
        // Without a choice: the course with the most students.
        $course = $request->filled('course')
            ? ($courses->firstWhere('id', $request->integer('course')) ?? abort(404))
            : $courses->sortByDesc(fn ($c) => (int) ($students[$c->id] ?? 0))->first();

        CourseGradeRule::ready();

        return Inertia::render('Teacher/Reports/Index', [
            'courses' => $courses->map(fn ($c) => ['id' => $c->id, 'title' => $c->title, 'title_km' => $c->title_kh, 'students' => (int) ($students[$c->id] ?? 0)])->values(),
            'courseId' => $course?->id,
            'rows' => $course ? $this->results->forCourse($course) : [],
            'modules' => $course ? $this->results->modules($course) : [],
            'hard' => $course ? $this->results->hardQuestions($course) : [],
            'weights' => $course ? CourseGradeRule::where('course_id', $course->id)->first([...CourseGradeRule::PARTS, 'pass_mark']) : null,
            'rule' => ['days' => CourseResultService::QUIET_DAYS, 'average' => CourseResultService::LOW_AVERAGE],
        ]);
    }

    /** One student's sheet, with the teacher's own courses only. */
    public function student(Request $request, User $student)
    {
        $course = $request->integer('course') ?: null;
        $rows = $this->results->forStudent($student, $request->user()->id, $course, true);
        abort_if($rows === [], 404);

        return Inertia::render('Reports/ResultSheet', [
            'student' => ['official' => null] + $this->results->person($student),
            'courses' => $rows,
            'printedAt' => now()->toIso8601String(),
            'back' => '/teacher/reports?course='.($course ?? $rows[0]['course_id']),
        ]);
    }

    public function export(Request $request)
    {
        $course = Course::where('teacher_id', $request->user()->id)->findOrFail($request->validate(['course' => 'required|integer'])['course']);
        $rows = $this->results->forCourse($course);

        return Csv::download('course-report-'.$course->id.'-'.now(LocalTime::TIMEZONE)->format('Y-m-d').'.csv',
            ['Student ID', 'Student', 'Khmer name', 'Lessons done', 'Lessons', 'Progress (%)', 'Quizzes done', 'Quizzes', 'Quiz average (%)', 'Assignments handed in', 'Assignments', 'Assignment average (%)', 'Average (%)', 'Result', 'Waiting for marking', 'Attendance (%)', 'Absent', 'Certificate', 'Last active (Cambodia time)'],
            array_map(fn ($r) => [
                $r['student_code'], $r['student'], $r['student_km'], $r['lessons']['done'], $r['lessons']['total'], $r['lessons']['percent'],
                $r['quizzes']['done'], $r['quizzes']['total'], $r['quizzes']['average'], $r['assignments']['done'], $r['assignments']['total'], $r['assignments']['average'],
                $r['average'], match ($r['result']['passed'] ?? null) { true => 'Passed', false => 'Not passed', default => $r['result'] ? 'Not final' : null },
                $r['waiting'], $r['attendance']['rate'], $r['attendance']['absent'], $r['certificate']['number'] ?? null,
                $r['last_active'] ? LocalTime::fromUtc(new \DateTime($r['last_active']))->format('Y-m-d H:i') : null,
            ], $rows));
    }

    /** What each kind of work counts in one course. Without weights the course goes back to the plain average. */
    public function rule(Request $request, Course $course)
    {
        abort_unless((int) $course->teacher_id === (int) $request->user()->id, 404);
        CourseGradeRule::ready();
        if ($request->boolean('remove')) {
            CourseGradeRule::where('course_id', $course->id)->delete();

            return back();
        }
        $data = $request->validate(array_fill_keys(CourseGradeRule::PARTS, 'required|integer|min:0|max:100') + ['pass_mark' => 'required|integer|min:1|max:100']);
        if (array_sum(array_intersect_key($data, array_flip(CourseGradeRule::PARTS))) !== 100) {
            throw ValidationException::withMessages(['total' => 'The parts must add up to 100%.']);
        }
        CourseGradeRule::updateOrCreate(['course_id' => $course->id], $data);

        return back();
    }
}
