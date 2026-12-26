<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\TeacherSchedule;
use App\Services\TimetableService;
use App\Support\LocalTime;
use App\Support\TeacherNames;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Writing the timetable and publishing it to students. */
class CalendarController extends Controller
{
    public function index()
    {
        TimetableService::ready();
        $courses = Course::where('status', 'published')->with('major:id,name')->orderBy('title')->get(['id', 'title', 'title_kh', 'major_id', 'teacher_id']);
        TeacherNames::on($courses);
        $today = Carbon::now(LocalTime::TIMEZONE);
        $classes = TeacherSchedule::with(['course:id,title,title_kh,major_id', 'teacher:id,name'])->whereNotNull('course_id')
            ->whereNotIn('status', ['cancelled', 'deleted'])
            ->where(fn ($q) => $q->where('end_at', '>=', $today->copy()->subMonths(6)->utc())->orWhere('repeat_until', '>=', $today->copy()->subMonths(6)->format('Y-m-d')))
            ->orderBy('start_at')->get();

        return Inertia::render('Admin/Calendar/Index', [
            'classes' => $classes->map(function (TeacherSchedule $class) {
                $start = LocalTime::fromUtc($class->start_at);

                return [
                    'id' => $class->id, 'type' => $class->type, 'title' => $class->title, 'course_id' => $class->course_id,
                    'course' => $class->course?->title, 'course_kh' => $class->course?->title_kh, 'major_id' => $class->course?->major_id, 'teacher' => $class->teacher?->name,
                    'date' => $start->format('Y-m-d'), 'start' => $start->format('H:i'), 'end' => LocalTime::fromUtc($class->end_at)->format('H:i'),
                    'until' => $class->repeat_rule === 'weekly' ? $class->repeat_until?->format('Y-m-d') : null,
                    'place' => $class->location_type === 'room' ? 'room' : 'online', 'room' => $class->room_number, 'link' => $class->meeting_link,
                    'note' => $class->description, 'published' => $class->published_at !== null, 'by_teacher' => $class->created_by === null,
                ];
            }),
            'courses' => $courses->map(fn ($c) => ['id' => $c->id, 'title' => $c->title, 'title_kh' => $c->title_kh, 'major_id' => $c->major_id, 'major' => $c->major?->name, 'teacher' => $c->teacher?->name]),
            'termEnd' => TimetableService::termEnd($today),
        ]);
    }

    public function store(Request $request)
    {
        $class = new TeacherSchedule(['status' => 'upcoming', 'learning_mode' => 'instructor_led', 'timezone' => LocalTime::TIMEZONE]);
        $class->created_by = $request->user()->id;

        return $this->save($request, $class);
    }

    public function update(Request $request, TeacherSchedule $schedule)
    {
        return $this->save($request, $schedule);
    }

    public function destroy(TeacherSchedule $schedule)
    {
        $schedule->delete();
        $this->tell($schedule);

        return back()->with('success', 'បានលុបចេញពីកាលវិភាគ។');
    }

    /** Publishes the drafts named, or takes published classes back. */
    public function publish(Request $request)
    {
        $data = $request->validate(['ids' => ['required', 'array', 'max:500'], 'ids.*' => ['integer'], 'publish' => ['required', 'boolean']]);
        TimetableService::ready();
        $classes = TeacherSchedule::whereIn('id', $data['ids'])
            ->when($data['publish'], fn ($q) => $q->whereNull('published_at'), fn ($q) => $q->whereNotNull('published_at'))->get(['id', 'course_id']);
        TeacherSchedule::whereIn('id', $classes->pluck('id'))->update(['published_at' => $data['publish'] ? now() : null]);
        TimetableService::tell($classes->pluck('course_id'));

        return back()->with('success', $data['publish'] ? "បានផ្សាយ {$classes->count()} ទៅនិស្សិត។" : 'បានដកការផ្សាយ។ និស្សិតមិនឃើញវាទៀតទេ។');
    }

    private function save(Request $request, TeacherSchedule $class)
    {
        $before = $class->course_id;
        TimetableService::fill($request, $class);

        if ($request->boolean('publish')) {
            $class->published_at ??= now();
        }
        $class->save();
        $this->tell($class, $before);

        return back()->with('success', $class->published_at ? 'បានរក្សាទុក និងបង្ហាញទៅនិស្សិត។' : 'បានរក្សាទុកជាព្រាង។ និស្សិតមិនទាន់ឃើញទេ។');
    }

    private function tell(TeacherSchedule $class, ?int $alsoCourse = null): void
    {
        // Nobody was shown a draft.
        if ($class->published_at) {
            TimetableService::tell(collect([$class->course_id, $alsoCourse]));
        }
    }
}
