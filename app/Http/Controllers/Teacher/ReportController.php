<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\CourseResultService;
use App\Support\LocalTime;
use Illuminate\Http\Request;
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

        return Inertia::render('Teacher/Reports/Index', [
            'courses' => $courses->map(fn ($c) => ['id' => $c->id, 'title' => $c->title, 'title_km' => $c->title_kh, 'students' => (int) ($students[$c->id] ?? 0)])->values(),
            'courseId' => $course?->id,
            'rows' => $course ? $this->results->forCourse($course) : [],
            'modules' => $course ? $this->results->modules($course) : [],
            'hard' => $course ? $this->results->hardQuestions($course) : [],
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
        // A cell that starts like a formula would run in Excel.
        $safe = fn ($value) => is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;

        return response()->streamDownload(function () use ($rows, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel needs it to read Khmer
            fputcsv($out, ['Student ID', 'Student', 'Khmer name', 'Lessons done', 'Lessons', 'Progress (%)', 'Quizzes done', 'Quizzes', 'Quiz average (%)', 'Assignments handed in', 'Assignments', 'Assignment average (%)', 'Average (%)', 'Waiting for marking', 'Attendance (%)', 'Absent', 'Certificate', 'Last active (Cambodia time)'], escape: '');
            foreach ($rows as $r) {
                fputcsv($out, array_map($safe, [
                    $r['student_code'], $r['student'], $r['student_km'], $r['lessons']['done'], $r['lessons']['total'], $r['lessons']['percent'],
                    $r['quizzes']['done'], $r['quizzes']['total'], $r['quizzes']['average'], $r['assignments']['done'], $r['assignments']['total'], $r['assignments']['average'],
                    $r['average'], $r['waiting'], $r['attendance']['rate'], $r['attendance']['absent'], $r['certificate']['number'] ?? null,
                    $r['last_active'] ? LocalTime::fromUtc(new \DateTime($r['last_active']))->format('Y-m-d H:i') : null,
                ]), escape: '');
            }
            fclose($out);
        }, 'course-report-'.$course->id.'-'.now(LocalTime::TIMEZONE)->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
