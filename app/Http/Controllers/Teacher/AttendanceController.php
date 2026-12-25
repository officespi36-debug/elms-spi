<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Attendance of the teacher's own courses. */
class AttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        $courses = $this->courses($request)->orderBy('title')->get(['id', 'title', 'title_kh']);
        $course = $courses->firstWhere('id', $request->integer('course')) ?? $courses->first();

        return Inertia::render('Teacher/Attendance/Index', [
            'courses' => $courses,
            'courseId' => $course?->id,
            'today' => now('Asia/Phnom_Penh')->toDateString(),
            'students' => $course ? $this->students($course->id) : [],
            'sessions' => $course && Schema::hasTable('attendance_records')
                ? AttendanceSession::where('course_id', $course->id)->with('records')
                    ->orderByDesc('held_on')->orderByDesc('period')->limit(100)->get()
                    ->map(fn (AttendanceSession $session) => [
                        'id' => $session->id,
                        'date' => $session->held_on->format('Y-m-d'),
                        'period' => $session->period,
                        'topic' => $session->topic,
                        'summary' => AttendanceRecord::summary($session->records->countBy('status')),
                        'records' => $session->records->map->only(['student_id', 'status', 'note'])->values(),
                    ])
                : [],
        ]);
    }

    /** Saves a class, or corrects it when this course already has one on that day and period. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Phnom_Penh')->toDateString()],
            'period' => ['required', 'integer', 'between:1,6'],
            'topic' => ['nullable', 'string', 'max:150'],
            'records' => ['required', 'array', 'min:1', 'max:500'],
            'records.*.student_id' => ['required', 'integer', 'distinct'],
            'records.*.status' => ['required', Rule::in(AttendanceRecord::STATUSES)],
            'records.*.note' => ['nullable', 'string', 'max:150'],
        ]);
        $course = $this->courses($request)->findOrFail($data['course_id']);

        DB::transaction(function () use ($request, $data, $course) {
            $session = AttendanceSession::where('course_id', $course->id)
                ->whereDate('held_on', $data['date'])->where('period', $data['period'])->first()
                ?? new AttendanceSession(['course_id' => $course->id, 'held_on' => $data['date'], 'period' => $data['period']]);
            $session->fill(['topic' => $data['topic'] ?? null, 'taken_by' => $request->user()->id])->save();

            // Students of this course, and those who were in the class before they left the course.
            $allowed = [...array_column($this->students($course->id), 'id'), ...$session->records()->pluck('student_id')->all()];
            foreach ($data['records'] as $record) {
                if (in_array((int) $record['student_id'], $allowed, true)) {
                    AttendanceRecord::updateOrCreate(
                        ['session_id' => $session->id, 'student_id' => $record['student_id']],
                        ['status' => $record['status'], 'note' => $record['note'] ?? null],
                    );
                }
            }
        });

        return back()->with('success', 'បានរក្សាទុកវត្តមាន (Attendance saved).');
    }

    public function destroy(Request $request, int $session): RedirectResponse
    {
        AttendanceSession::whereIn('course_id', $this->courses($request)->select('id'))->findOrFail($session)->delete();

        return back()->with('success', 'បានលុបវត្តមានថ្នាក់នេះ (Attendance of this class deleted).');
    }

    private function courses(Request $request)
    {
        return Course::where('teacher_id', $request->user()->id);
    }

    /** @return list<array{id: int, name: string, name_kh: ?string, code: ?string}> */
    private function students(int $courseId): array
    {
        return Enrollment::where('course_id', $courseId)->whereIn('status', ['active', 'completed'])
            ->with('student:id,name,name_kh,student_code')->get()
            ->pluck('student')->filter()->unique('id')->sortBy('name')
            ->map(fn ($student) => ['id' => $student->id, 'name' => $student->name, 'name_kh' => $student->name_kh, 'code' => $student->student_code])
            ->values()->all();
    }
}
