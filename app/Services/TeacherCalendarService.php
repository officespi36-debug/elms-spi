<?php

namespace App\Services;

use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Deadline;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Support\LocalTime;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * A teacher's calendar: the classes they teach, when the work of their courses is due and how much of it
 * has come in, and the dates of the term. The items have the shape of StudentCalendarService, and a few fields more.
 */
class TeacherCalendarService
{
    private const KEEP_SECONDS = 60;

    /** @return list<array<string, mixed>> */
    public static function items(User $teacher): array
    {
        return Cache::remember("teacher_calendar_{$teacher->id}_".TimetableService::version(), self::KEEP_SECONDS, function () use ($teacher) {
            $now = Carbon::now(LocalTime::TIMEZONE);
            $from = $now->copy()->subMonths(4)->startOfMonth();
            $to = $now->copy()->addMonths(9)->endOfMonth();
            $courses = Course::where('teacher_id', $teacher->id)->get(['id', 'title', 'title_kh', 'major_id'])->keyBy('id');

            return collect()
                ->concat(self::classes($teacher, $courses, $from, $to))
                ->concat(self::work($courses, $from, $to))
                ->concat(StudentCalendarService::term($from, $to))
                ->sortBy(fn ($item) => $item['starts'][0])->values()->all();
        });
    }

    private static function classes(User $teacher, Collection $courses, Carbon $from, Carbon $to): Collection
    {
        return TimetableService::published()->where('teacher_id', $teacher->id)
            ->where('start_at', '<=', $to->copy()->utc())
            ->where(fn ($q) => $q->where('end_at', '>=', $from->copy()->utc())->orWhere('repeat_until', '>=', $from->format('Y-m-d')))
            ->get()
            ->map(function ($class) use ($courses, $from, $to) {
                $dates = TimetableService::occurrences($class, $from, $to);
                if (! $dates) {
                    return null;
                }
                $course = $courses->get($class->course_id);
                $online = $class->location_type !== 'room';
                $first = LocalTime::fromUtc($class->start_at);

                return StudentCalendarService::item($class->type === 'exam' ? 'exam' : 'class', "class-{$class->id}", $class->title === $course?->title_kh ? $course->title : $class->title, $course, array_column($dates, 0), [
                    'title_km' => $class->title === $course?->title ? $course->title_kh : $class->title,
                    'minutes' => (int) $dates[0][0]->diffInMinutes($dates[0][1]),
                    'sort' => $class->type,
                    'room' => $online ? null : $class->room_number,
                    'online' => $online,
                    'link' => $online && preg_match('~^https?://~i', (string) $class->meeting_link) ? $class->meeting_link : null,
                    'note' => $class->description,
                    'until' => count($dates) > 1 ? $class->repeat_until?->format('Y-m-d') : null,
                    // Classes from the school's timetable are changed by the administration only.
                    'edit' => $class->created_by ? null : [
                        'id' => $class->id, 'type' => $class->type, 'title' => $class->title, 'course_id' => $class->course_id, 'course' => $course?->title, 'course_kh' => $course?->title_kh,
                        'date' => $first->format('Y-m-d'), 'start' => $first->format('H:i'), 'end' => LocalTime::fromUtc($class->end_at)->format('H:i'),
                        'until' => $class->repeat_rule === 'weekly' ? $class->repeat_until?->format('Y-m-d') : null,
                        'place' => $online ? 'online' : 'room', 'room' => $class->room_number, 'link' => $class->meeting_link, 'note' => $class->description, 'published' => true,
                    ],
                    'course_id' => $class->course_id,
                ]);
            })->filter();
    }

    private static function work(Collection $courses, Carbon $from, Carbon $to): Collection
    {
        if ($courses->isEmpty()) {
            return collect();
        }
        QuizSittingService::ready();
        $quizzes = Quiz::whereIn('course_id', $courses->keys())->where('status', 'published')->where('title', '!=', 'General Question Bank Vault')->get(['id', 'course_id', 'title', 'type', 'opens_at'])->keyBy('id');
        $deadlines = Deadline::whereIn('course_id', $courses->keys())->whereBetween('due_at', [$from->copy()->utc(), $to->copy()->utc()])->oldest('id')->get();
        $due = $deadlines->where('linked_type', 'quiz')->whereNotNull('linked_id')->keyBy('linked_id');
        $received = self::received($quizzes->only($due->keys()->all()));
        $items = collect();

        foreach ($quizzes as $quiz) {
            $assignment = $quiz->type === 'assignment';
            $kind = $assignment ? 'assignment' : 'quiz';
            $more = ['href' => '/teacher/assessment?tab='.($assignment ? 'assignments' : 'quizzes'), 'course_id' => $quiz->course_id];
            if ($deadline = $due->get($quiz->id)) {
                $items->push(StudentCalendarService::item($kind, "due-{$quiz->id}", $quiz->title, $courses[$quiz->course_id], [LocalTime::fromUtc($deadline->due_at)], [
                    'sort' => 'due', 'deadline_id' => $deadline->id, 'received' => $received->get($quiz->id, 0),
                ] + $more));
            }
            $opens = $assignment ? null : LocalTime::fromUtc($quiz->opens_at);
            if ($opens?->between($from, $to)) {
                $items->push(StudentCalendarService::item($kind, "opens-{$quiz->id}", $quiz->title, $courses[$quiz->course_id], [$opens], ['sort' => 'opens'] + $more));
            }
        }

        // Dates set without a quiz or an assignment: nothing can be handed in, but they can be moved or removed.
        foreach ($deadlines->reject(fn ($d) => $d->linked_type === 'quiz' && $d->linked_id)->where('status', '!=', 'closed') as $deadline) {
            $items->push(StudentCalendarService::item('assignment', "date-{$deadline->id}", $deadline->title, $courses[$deadline->course_id], [LocalTime::fromUtc($deadline->due_at)], [
                'sort' => 'due', 'deadline_id' => $deadline->id, 'loose' => true, 'course_id' => $deadline->course_id, 'received' => null,
            ]));
        }

        return $items;
    }

    /** @return Collection<int, int> quiz id => how many students handed in */
    private static function received(Collection $quizzes): Collection
    {
        [$assignments, $tests] = $quizzes->partition(fn ($quiz) => $quiz->type === 'assignment');
        $count = fn ($query, $ids) => $ids->isEmpty() ? collect() : $query->whereIn('quiz_id', $ids)->selectRaw('quiz_id, count(distinct user_id) as total')->groupBy('quiz_id')->pluck('total', 'quiz_id')->map(fn ($n) => (int) $n);

        return $count(AssignmentSubmission::whereNotIn('status', ['draft', 'returned']), $assignments->pluck('id'))
            ->union($count(QuizAttempt::whereNotNull('submitted_at'), $tests->pluck('id')));
    }

    /** Who should hand in this work, and who has not. */
    public static function missing(Deadline $deadline): array
    {
        $quiz = $deadline->linked_type === 'quiz' && $deadline->linked_id ? Quiz::with('course:id,major_id')->find($deadline->linked_id) : null;
        if (! $quiz) {
            return ['students' => 0, 'missing' => collect()];
        }
        $assignment = $quiz->type === 'assignment';
        $major = $assignment ? $quiz->course?->major_id : null;
        $students = User::whereIn('id', Enrollment::where('course_id', $quiz->course_id)->whereIn('status', ['active', 'completed'])->select('student_id'))
            // An assignment cannot be opened by a student of another program.
            ->when($assignment, fn ($q) => $q->where(fn ($q) => $q->whereNull('major_id')->orWhereIn('major_id', \App\Support\Programs::peers((int) $major))))
            ->orderBy('name')->get(['id', 'name', 'name_kh', 'student_code']);
        $done = ($assignment
            ? AssignmentSubmission::where('quiz_id', $quiz->id)->whereNotIn('status', ['draft', 'returned'])
            : QuizAttempt::where('quiz_id', $quiz->id)->whereNotNull('submitted_at'))->pluck('user_id')->flip();

        return ['students' => $students->count(), 'missing' => $students->reject(fn ($student) => $done->has($student->id))->values()];
    }

    /** @return Collection<int, Deadline> Work of the last two weeks' reminders that this student still has to hand in. */
    public static function remindersFor(User $student): Collection
    {
        TimetableService::remindersReady();
        $deadlines = Deadline::where('deadlines.linked_type', 'quiz')->where('deadlines.reminded_at', '>=', now()->subDays(14))
            ->join('quizzes', 'quizzes.id', '=', 'deadlines.linked_id')->where('quizzes.status', 'published')
            ->join('courses', 'courses.id', '=', 'quizzes.course_id')->where('courses.status', 'published')
            ->whereIn('quizzes.course_id', Enrollment::where('student_id', $student->id)->whereIn('status', ['active', 'completed'])->select('course_id'))
            ->get(['deadlines.*', 'quizzes.title as title', 'quizzes.type as quiz_type', 'courses.major_id as course_major']);
        if ($deadlines->isEmpty()) {
            return $deadlines;
        }
        $ids = $deadlines->pluck('linked_id');
        $sent = AssignmentSubmission::where('user_id', $student->id)->whereIn('quiz_id', $ids)->whereNotIn('status', ['draft', 'returned'])->pluck('quiz_id')
            ->concat(QuizAttempt::where('user_id', $student->id)->whereIn('quiz_id', $ids)->whereNotNull('submitted_at')->pluck('quiz_id'))->flip();

        return $deadlines->reject(fn ($d) => $sent->has($d->linked_id)
            || ($d->quiz_type === 'assignment' && ! \App\Support\Programs::opens((int) $student->major_id, (int) $d->course_major)));
    }
}
