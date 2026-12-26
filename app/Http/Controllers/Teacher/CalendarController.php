<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Deadline;
use App\Models\Quiz;
use App\Models\TeacherSchedule;
use App\Services\DashboardAnalyticsService;
use App\Services\StudentCalendarService;
use App\Services\TeacherCalendarService;
use App\Services\TimetableService;
use App\Support\LocalTime;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** A teacher's own calendar. Only their own courses, classes and due dates get here (EnsureOwnCourse). */
class CalendarController extends Controller
{
    /** Students are not reminded of the same work more often than this. */
    private const REMIND_HOURS = 12;

    public function index(Request $request)
    {
        $teacher = $request->user();

        return Inertia::render('Teacher/Calendar/Index', [
            'items' => TeacherCalendarService::items($teacher),
            'courses' => Course::where('teacher_id', $teacher->id)->where('status', 'published')->orderBy('title')->get(['id', 'title', 'title_kh'])
                ->map(fn ($course) => ['id' => $course->id, 'title' => $course->title, 'title_kh' => $course->title_kh, 'teacher' => $teacher->name]),
            'termEnd' => TimetableService::termEnd(Carbon::now(LocalTime::TIMEZONE)),
        ]);
    }

    /** The calendar, or one item of it, as a file for Google Calendar, a phone or Outlook. */
    public function export(Request $request)
    {
        $items = collect(TeacherCalendarService::items($request->user()));
        if ($request->filled('item')) {
            $items = $items->where('key', (string) $request->query('item'))->values();
            abort_if($items->isEmpty(), 404);
        }

        return response(StudentCalendarService::file($items->all(), $request->query('lang') !== 'en'), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="spilms-teaching.ics"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function storeSchedule(Request $request)
    {
        // What a teacher plans is shown to the students of the course at once.
        $class = (new TeacherSchedule)->forceFill(['status' => 'upcoming', 'learning_mode' => 'instructor_led', 'timezone' => LocalTime::TIMEZONE, 'published_at' => now()]);
        TimetableService::fill($request, $class, (int) $request->user()->id);
        $class->save();
        TimetableService::tell(collect([$class->course_id]));

        return back()->with('success', 'បានបន្ថែម។ និស្សិតនៃវគ្គនេះឃើញហើយ។');
    }

    public function updateSchedule(Request $request, TeacherSchedule $schedule)
    {
        if ($schedule->created_by) {
            return $this->officeOnly();
        }
        $before = $schedule->course_id;
        TimetableService::fill($request, $schedule, (int) $request->user()->id);
        $schedule->save();
        TimetableService::tell(collect([$before, $schedule->course_id]));

        return back()->with('success', 'បានរក្សាទុក និងបង្ហាញទៅនិស្សិត។');
    }

    public function destroySchedule(TeacherSchedule $schedule)
    {
        if ($schedule->created_by) {
            return $this->officeOnly();
        }
        $schedule->delete();
        TimetableService::tell(collect([$schedule->course_id]));

        return back()->with('success', 'បានលុបចេញពីកាលវិភាគ។');
    }

    /** Classes from the school's timetable are changed by the administration. */
    private function officeOnly()
    {
        return back()->with('error', 'ថ្នាក់នេះមកពីកាលវិភាគសាលា។ សូមទាក់ទងរដ្ឋបាល ដើម្បីកែប្រែ។');
    }

    /** Moves a due date; quizzes, assignments and students' pages all read this one date. */
    public function updateDeadline(Request $request, Deadline $deadline)
    {
        $data = $request->validate(['due_date' => ['required', 'date_format:Y-m-d'], 'due_time' => ['required', 'date_format:H:i']]);
        $due = LocalTime::toUtc($data['due_date'], $data['due_time']);
        $opens = $deadline->linked_type === 'quiz' && $deadline->linked_id ? Quiz::find($deadline->linked_id)?->opens_at : null;
        if ($opens && $due->lte($opens)) {
            throw ValidationException::withMessages(['due_date' => 'ថ្ងៃផុតកំណត់ត្រូវនៅក្រោយថ្ងៃបើក។ (It must be due after it opens.)']);
        }
        $deadline->update(['due_at' => $due]);
        TimetableService::tell(collect([$deadline->course_id]));

        return back()->with('success', 'បានប្តូរថ្ងៃផុតកំណត់។');
    }

    public function destroyDeadline(Deadline $deadline)
    {
        if ($deadline->linked_type === 'quiz' && $deadline->linked_id) {
            return back()->with('error', 'ថ្ងៃនេះជារបស់កិច្ចការ ឬកម្រងសំណួរ។ សូមកែនៅទំព័រវាយតម្លៃ។');
        }
        $deadline->delete();
        TimetableService::tell(collect([$deadline->course_id]));

        return back()->with('success', 'បានលុប។');
    }

    /** Who has not handed in, read when the teacher opens the date. */
    public function students(Deadline $deadline)
    {
        TimetableService::remindersReady();
        ['students' => $students, 'missing' => $missing] = TeacherCalendarService::missing($deadline);
        $reminded = $deadline->fresh()->reminded_at;

        return response()->json([
            'students' => $students,
            'missing' => $missing->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'name_kh' => $s->name_kh, 'code' => $s->student_code]),
            'reminded_at' => $reminded?->toIso8601String(),
            'may_remind' => $missing->isNotEmpty() && ! $reminded?->gt(now()->subHours(self::REMIND_HOURS)),
        ]);
    }

    /** Puts a reminder in the notifications of everyone who has not handed in. */
    public function remindDeadline(Deadline $deadline)
    {
        TimetableService::remindersReady();
        $missing = TeacherCalendarService::missing($deadline)['missing'];
        if ($missing->isEmpty()) {
            return back()->with('error', 'គ្មាននិស្សិតត្រូវរំលឹកទេ។');
        }
        // Two clicks at once count as one.
        $sent = Deadline::whereKey($deadline->id)->where(fn ($q) => $q->whereNull('reminded_at')->orWhere('reminded_at', '<=', now()->subHours(self::REMIND_HOURS)))->update(['reminded_at' => now()]);
        if (! $sent) {
            return back()->with('error', 'អ្នកទើបរំលឹករួច។ អាចរំលឹកម្តងទៀតក្រោយ '.self::REMIND_HOURS.' ម៉ោង។');
        }
        foreach ($missing as $student) {
            app(DashboardAnalyticsService::class)->invalidateUserCache($student->id);
            Cache::forget("student_notif_payload_{$student->id}");
        }

        return back()->with('success', "បានរំលឹកនិស្សិត {$missing->count()} នាក់ តាមការជូនដំណឹង។");
    }
}
