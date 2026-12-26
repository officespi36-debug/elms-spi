<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AttendanceRequest;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Models\Enrollment;
use App\Services\AdminInboxService;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Attendance of the teacher's own courses. */
class AttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        AttendanceService::ready();
        $courses = $this->courses($request)->orderBy('title')->get(['id', 'title', 'title_kh']);
        $course = $courses->firstWhere('id', $request->integer('course')) ?? $courses->first();
        $requests = $course ? AttendanceRequest::where('course_id', $course->id)->orderBy('id')->get()->groupBy('record_id') : collect();
        $settled = $requests->isEmpty() ? [] : AttendanceService::settled($requests->keys());

        return Inertia::render('Teacher/Attendance/Index', [
            'courses' => $courses,
            'courseId' => $course?->id,
            'today' => now('Asia/Phnom_Penh')->toDateString(),
            'students' => $course ? $this->students($course->id) : [],
            'sessions' => $course
                ? AttendanceSession::where('course_id', $course->id)->with('records')
                    ->orderByDesc('held_on')->orderByDesc('period')->limit(100)->get()
                    ->map(fn (AttendanceSession $session) => [
                        'id' => $session->id,
                        'date' => $session->held_on->format('Y-m-d'),
                        'period' => $session->period,
                        'topic' => $session->topic,
                        'summary' => AttendanceRecord::summary($session->records->countBy('status')),
                        'records' => $session->records->map(fn (AttendanceRecord $record) => $record->only(['student_id', 'status', 'note']) + [
                            'settled' => in_array($record->id, $settled, true),
                            'request' => ($asked = $requests->get($record->id)?->firstWhere('status', AttendanceRequest::PENDING)) ? $asked->only(['wanted', 'reason']) : null,
                        ])->values(),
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

        AttendanceService::ready();
        $told = DB::transaction(function () use ($request, $data, $course) {
            $session = AttendanceSession::where('course_id', $course->id)
                ->whereDate('held_on', $data['date'])->where('period', $data['period'])->first()
                ?? new AttendanceSession(['course_id' => $course->id, 'held_on' => $data['date'], 'period' => $data['period']]);
            $session->fill(['topic' => $data['topic'] ?? null, 'taken_by' => $request->user()->id])->save();

            // Students of this course, and those who were in the class before they left the course.
            $allowed = [...array_column($this->students($course->id), 'id'), ...$session->records()->pluck('student_id')->all()];
            $kept = $session->records()->lockForUpdate()->get()->keyBy('student_id');
            $settled = $kept->isEmpty() ? [] : AttendanceService::settled($kept->pluck('id'));
            $changed = [];
            $rows = [];
            foreach ($data['records'] as $row) {
                $student = (int) $row['student_id'];
                if (! in_array($student, $allowed, true)) {
                    continue;
                }
                $record = $kept->get($student) ?? new AttendanceRecord(['session_id' => $session->id, 'student_id' => $student]);
                $record->note = $row['note'] ?? null;
                if (! in_array($record->id, $settled, true)) {
                    $record->status = $row['status'];
                }
                if ($record->isDirty()) {
                    $rows[] = $record->only(['session_id', 'student_id', 'status', 'note']);
                    $changed[] = $student;
                }
            }
            // The whole class in one go: the database is far away.
            if ($rows) {
                AttendanceRecord::upsert($rows, ['session_id', 'student_id'], ['status', 'note']);
            }
            // The teacher gave the student what was asked for, so nobody has to decide it any more.
            AttendanceRequest::whereIn('record_id', $kept->whereIn('student_id', $changed)->pluck('id'))->where('status', AttendanceRequest::PENDING)->with('record')->get()
                ->filter(fn (AttendanceRequest $asked) => $asked->record->status === $asked->wanted)
                ->each(fn (AttendanceRequest $asked) => $asked->update([
                    'status' => AttendanceRequest::APPROVED, 'result' => $asked->wanted,
                    'reviewed_by' => $request->user()->id, 'reviewed_at' => now(),
                ]));

            return $changed;
        });
        AttendanceService::tell($told);
        AdminInboxService::forget();

        return back()->with('success', 'បានរក្សាទុកវត្តមាន (Attendance saved).');
    }

    public function destroy(Request $request, int $session): RedirectResponse
    {
        AttendanceService::ready();
        $class = AttendanceSession::whereIn('course_id', $this->courses($request)->select('id'))->findOrFail($session);
        $records = $class->records()->get(['id', 'student_id']);
        if (AttendanceRequest::whereIn('record_id', $records->pluck('id'))->exists()) {
            return back()->with('error', 'លុបមិនបាន៖ មាននិស្សិតស្នើកែវត្តមានថ្នាក់នេះ។ (A student has asked about this class, so it cannot be deleted.)');
        }
        $class->delete();
        AttendanceService::tell($records->pluck('student_id'));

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
