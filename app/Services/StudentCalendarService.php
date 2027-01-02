<?php

namespace App\Services;

use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Deadline;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Semester;
use App\Models\User;
use App\Support\LocalTime;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * One student's calendar: published classes and exams, quiz and assignment dates, and the dates of the term.
 * Every time is Cambodia time, written "2026-12-28T08:00"; a weekly class is one item with many dates.
 */
class StudentCalendarService
{
    private const KEEP_SECONDS = 120;

    /** @return list<array<string, mixed>> */
    public static function items(User $user): array
    {
        return Cache::remember(self::key($user->id), self::KEEP_SECONDS, fn () => self::read($user));
    }

    public static function forget(int $userId): void
    {
        Cache::forget(self::key($userId));
    }

    private static function key(int $userId): string
    {
        return "student_calendar_{$userId}_".TimetableService::version();
    }

    /** @return list<array<string, mixed>> */
    private static function read(User $user): array
    {
        $now = Carbon::now(LocalTime::TIMEZONE);
        $from = $now->copy()->subMonths(4)->startOfMonth();
        $to = $now->copy()->addMonths(9)->endOfMonth();
        $courses = Course::whereIn('id', Enrollment::where('student_id', $user->id)->whereIn('status', ['active', 'completed'])->select('course_id'))
            ->where('status', 'published')->get(['id', 'title', 'title_kh', 'major_id'])->keyBy('id');

        return collect()
            ->concat(self::classes($user, $courses, $from, $to))
            ->concat(self::work($user, $courses, $from, $to))
            ->concat(self::term($from, $to))
            ->sortBy(fn ($item) => $item['starts'][0])->values()->all();
    }

    private static function classes(User $user, Collection $courses, Carbon $from, Carbon $to): Collection
    {
        return TimetableService::published()
            ->where(fn ($q) => $q->whereIn('course_id', $courses->keys())
                // A meeting for a whole major has no course.
                ->when($user->major_id, fn ($q) => $q->orWhere(fn ($q) => $q->whereNull('course_id')->whereIn('major_id', \App\Support\Programs::peers((int) $user->major_id)))))
            ->where('start_at', '<=', $to->copy()->utc())
            ->where(fn ($q) => $q->where('end_at', '>=', $from->copy()->utc())->orWhere('repeat_until', '>=', $from->format('Y-m-d')))
            ->with('teacher:id,name,name_kh')->get()
            ->map(function ($class) use ($courses, $from, $to) {
                $dates = TimetableService::occurrences($class, $from, $to);
                $course = $courses->get($class->course_id);
                $online = $class->location_type !== 'room';

                return $dates ? self::item($class->type === 'exam' ? 'exam' : 'class', "class-{$class->id}", $class->title === $course?->title_kh ? $course->title : $class->title, $course, array_column($dates, 0), [
                    // A class without a title of its own carries the course's name, which has two languages.
                    'title_km' => $class->title === $course?->title ? $course->title_kh : $class->title,
                    'minutes' => (int) $dates[0][0]->diffInMinutes($dates[0][1]),
                    'sort' => $class->type,
                    'teacher' => $class->teacher?->name,
                    'teacher_km' => $class->teacher?->name_kh ?: $class->teacher?->name,
                    'room' => $online ? null : $class->room_number,
                    'online' => $online,
                    'link' => $online && preg_match('~^https?://~i', (string) $class->meeting_link) ? $class->meeting_link : null,
                    'note' => $class->description,
                    'until' => count($dates) > 1 ? $class->repeat_until?->format('Y-m-d') : null,
                    'href' => $course ? "/student/courses/{$course->id}/overview" : null,
                ]) : null;
            })->filter();
    }

    /** Quizzes and assignments: the same ones, with the same due date, as on their own pages. */
    private static function work(User $user, Collection $courses, Carbon $from, Carbon $to): Collection
    {
        if ($courses->isEmpty()) {
            return collect();
        }
        QuizSittingService::ready();
        $quizzes = Quiz::whereIn('course_id', $courses->keys())->where('status', 'published')->where('title', '!=', 'General Question Bank Vault')
            ->get(['id', 'course_id', 'title', 'type', 'opens_at'])
            // An assignment of another program cannot be opened.
            ->filter(fn ($quiz) => $quiz->type !== 'assignment' || \App\Support\Programs::opens((int) $user->major_id, (int) $courses[$quiz->course_id]->major_id))
            ->keyBy('id');
        $deadlines = Deadline::whereIn('course_id', $courses->keys())->oldest('id')->get(['id', 'course_id', 'linked_type', 'linked_id', 'title', 'due_at', 'status']);
        $due = $deadlines->where('linked_type', 'quiz')->whereNotNull('linked_id')->keyBy('linked_id');
        $taken = $quizzes->isEmpty() ? collect() : QuizAttempt::where('user_id', $user->id)->whereIn('quiz_id', $quizzes->keys())->whereNotNull('submitted_at')->pluck('quiz_id')->flip();
        $sent = $quizzes->isEmpty() ? collect() : AssignmentSubmission::where('user_id', $user->id)->whereIn('quiz_id', $quizzes->keys())->oldest('id')->get()->keyBy('quiz_id');
        $within = fn (?Carbon $date) => $date && $date->between($from, $to);
        $items = collect();

        foreach ($quizzes as $quiz) {
            $assignment = $quiz->type === 'assignment';
            $kind = $assignment ? 'assignment' : 'quiz';
            $more = [
                'done' => $assignment ? in_array(StudentAssignmentService::state($sent->get($quiz->id)), ['submitted', 'graded'], true) : $taken->has($quiz->id),
                'href' => $assignment ? "/student/assignments/{$quiz->id}" : "/student/quiz/{$quiz->id}",
            ];
            $ends = LocalTime::fromUtc($due->get($quiz->id)?->due_at);
            $opens = $assignment ? null : LocalTime::fromUtc($quiz->opens_at);
            if ($within($ends)) {
                $items->push(self::item($kind, "due-{$quiz->id}", $quiz->title, $courses[$quiz->course_id], [$ends], ['sort' => 'due'] + $more));
            }
            if ($within($opens)) {
                $items->push(self::item($kind, "opens-{$quiz->id}", $quiz->title, $courses[$quiz->course_id], [$opens], ['sort' => 'opens'] + $more));
            }
        }

        // Dates a teacher set without tying them to a quiz or an assignment.
        foreach ($deadlines->reject(fn ($d) => $d->linked_type === 'quiz' && $d->linked_id)->where('status', '!=', 'closed') as $deadline) {
            $ends = LocalTime::fromUtc($deadline->due_at);
            if ($within($ends)) {
                $items->push(self::item('assignment', "date-{$deadline->id}", $deadline->title, $courses[$deadline->course_id], [$ends], [
                    'sort' => 'due', 'href' => "/student/courses/{$deadline->course_id}/overview",
                ]));
            }
        }

        return $items;
    }

    public static function term(Carbon $from, Carbon $to): Collection
    {
        $names = [
            'start_date' => ['term', 'ចាប់ផ្តើមឆមាស', 'Semester starts'],
            'enrollment_close' => ['term', 'ថ្ងៃចុងក្រោយនៃការចុះឈ្មោះ', 'Enrollment closes'],
            'midterm_exam' => ['exam', 'ប្រឡងពាក់កណ្តាលឆមាស', 'Midterm exam'],
            'final_exam' => ['exam', 'ប្រឡងបញ្ចប់ឆមាស', 'Final exam'],
            'end_date' => ['term', 'បញ្ចប់ឆមាស', 'Semester ends'],
        ];
        $items = collect();
        foreach (Semester::where('start_date', '<=', $to->format('Y-m-d'))->where('end_date', '>=', $from->format('Y-m-d'))->get() as $semester) {
            foreach ($names as $field => [$kind, $km, $en]) {
                // The exam dates are typed freely, so what is not a date is left out.
                $date = preg_match('/\d{4}-\d{2}-\d{2}/', (string) $semester->{$field}, $match) ? $match[0] : null;
                if ($date && $date >= $from->format('Y-m-d') && $date <= $to->format('Y-m-d')) {
                    $items->push(self::item($kind, "term-{$semester->id}-{$field}", $en, null, [$date], ['title_km' => $km, 'sort' => 'day', 'note' => $semester->name]));
                }
            }
        }

        return $items;
    }

    /** @param list<Carbon|string> $starts */
    public static function item(string $kind, string $key, string $title, ?Course $course, array $starts, array $more): array
    {
        return array_merge([
            'key' => $key, 'kind' => $kind, 'title' => $title, 'title_km' => null,
            'course' => $course?->title, 'course_km' => $course?->title_kh ?: $course?->title,
            'starts' => array_map(fn ($date) => is_string($date) ? $date : $date->format('Y-m-d\TH:i'), $starts),
            'minutes' => 0, 'sort' => '', 'teacher' => null, 'teacher_km' => null, 'room' => null, 'online' => false, 'link' => null,
            'note' => null, 'until' => null, 'done' => false, 'href' => null,
        ], $more);
    }

    /** @param list<array<string, mixed>> $items A calendar file that Google Calendar, Apple Calendar and Outlook can read. */
    public static function file(array $items, bool $km): string
    {
        $utc = fn (string $local) => Carbon::parse($local, LocalTime::TIMEZONE)->utc()->format('Ymd\THis\Z');
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//E-LMS//Calendar//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'X-WR-CALNAME:E-LMS', 'X-WR-TIMEZONE:'.LocalTime::TIMEZONE];
        $words = ['due' => $km ? 'ផុតកំណត់' : 'Due', 'opens' => $km ? 'បើក' : 'Opens', 'exam' => $km ? 'ប្រឡង' : 'Exam'];

        foreach ($items as $item) {
            $title = ($km ? $item['title_km'] : null) ?: $item['title'];
            $title = isset($words[$item['sort']]) ? "{$words[$item['sort']]}: {$title}" : $title;
            $start = $item['starts'][0];
            array_push($lines, 'BEGIN:VEVENT', "UID:{$item['key']}@spilms.tech", 'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'), 'SUMMARY:'.self::escape($title));
            if (strlen($start) === 10) {
                array_push($lines, 'DTSTART;VALUE=DATE:'.str_replace('-', '', $start), 'DTEND;VALUE=DATE:'.Carbon::parse($start)->addDay()->format('Ymd'));
            } else {
                array_push($lines, "DTSTART:{$utc($start)}", 'DTEND:'.Carbon::parse($start, LocalTime::TIMEZONE)->addMinutes($item['minutes'])->utc()->format('Ymd\THis\Z'));
                if (count($item['starts']) > 1) {
                    $lines[] = 'RRULE:FREQ=WEEKLY;COUNT='.count($item['starts']);
                }
            }
            $place = $item['room'] ?: ($item['link'] ?: ($item['online'] ? 'Online' : null));
            if ($place) {
                $lines[] = 'LOCATION:'.self::escape($place);
            }
            $about = array_filter([$km ? $item['course_km'] : $item['course'], $km ? $item['teacher_km'] : $item['teacher'], $item['link'], $item['note']]);
            if ($about) {
                $lines[] = 'DESCRIPTION:'.self::escape(implode("\n", $about));
            }
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map(self::fold(...), $lines))."\r\n";
    }

    private static function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\;', '\,', '\n', '\n', '\n'], $text);
    }

    /** A line may hold 75 bytes; a Khmer letter takes three and must not be cut in two. */
    private static function fold(string $line): string
    {
        $parts = [];
        while (strlen($line) > 73) {
            $part = mb_strcut($line, 0, 73, 'UTF-8');
            $parts[] = $part;
            $line = substr($line, strlen($part));
        }

        return implode("\r\n ", [...$parts, $line]);
    }
}
