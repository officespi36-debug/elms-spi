<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Semester;
use App\Models\TeacherSchedule;
use App\Support\LocalTime;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The timetable: an administrator writes classes and exams as drafts and publishes them; only then do
 * students see them. Classes a teacher plans on their own calendar are published at once.
 */
class TimetableService
{
    /** An administrator may not plan further than this in one go. */
    public const MAX_WEEKS = 53;

    public static function createSchema(): void
    {
        // published_at last: once it is there, so are the others.
        foreach (['repeat_until' => 'date', 'created_by' => 'unsignedBigInteger', 'published_at' => 'timestamp'] as $column => $type) {
            if (! Schema::hasColumn('teacher_schedules', $column)) {
                Schema::table('teacher_schedules', fn (Blueprint $table) => $table->{$type}($column)->nullable());
                if ($column === 'published_at') {
                    // Students could already see everything written before drafts existed.
                    DB::table('teacher_schedules')->update(['published_at' => now()]);
                }
            }
        }
    }

    public static function ready(): void
    {
        StoredFiles::ensure('timetable', fn () => Schema::hasColumn('teacher_schedules', 'published_at'), fn () => self::createSchema());
    }

    /** What students and teachers may see. */
    public static function published(): Builder
    {
        self::ready();

        return TeacherSchedule::whereNotNull('published_at')->whereNotIn('status', ['cancelled', 'deleted']);
    }

    /**
     * Every time a class takes place between two moments, in Cambodia time.
     *
     * @return list<array{0: Carbon, 1: Carbon}>
     */
    public static function occurrences(TeacherSchedule $class, Carbon $from, Carbon $to): array
    {
        $start = LocalTime::fromUtc($class->start_at);
        $end = LocalTime::fromUtc($class->end_at);
        if (! $start || ! $end) {
            return [];
        }
        $last = $class->repeat_rule === 'weekly' && $class->repeat_until
            ? Carbon::parse($class->repeat_until->format('Y-m-d'), LocalTime::TIMEZONE)->endOfDay()
            : $start;
        $found = [];
        for ($week = 0; $week <= 2 * self::MAX_WEEKS; $week++) {
            $begins = $start->copy()->addWeeks($week);
            if ($begins->gt($last) || $begins->gt($to)) {
                break;
            }
            $ends = $end->copy()->addWeeks($week);
            if ($ends->gte($from)) {
                $found[] = [$begins, $ends];
            }
        }

        return $found;
    }

    /** The first other class, drafts included, that needs the same teacher or the same room at the same time. */
    public static function clash(TeacherSchedule $class): ?array
    {
        $dates = self::occurrences($class, Carbon::parse('2000-01-01'), Carbon::parse('2100-01-01'));
        if (! $dates) {
            return null;
        }
        [$first, $last] = [$dates[0][0], end($dates)[1]];
        $room = self::room($class);
        // Rooms are shared by the whole school, also when the administrator belongs to one faculty.
        $others = TeacherSchedule::withoutGlobalScope('faculty')->with(['course' => fn ($q) => $q->withoutGlobalScope('faculty')->select('id', 'title', 'title_kh')])
            ->when($class->id, fn ($q) => $q->whereKeyNot($class->id))
            ->whereNotIn('status', ['cancelled', 'deleted'])
            ->where('start_at', '<', $last->copy()->utc())
            ->where(fn ($q) => $q->where('end_at', '>', $first->copy()->utc())->orWhere('repeat_until', '>=', $first->format('Y-m-d')))
            ->where(fn ($q) => $q->where('teacher_id', $class->teacher_id)
                ->when($room !== null, fn ($q) => $q->orWhere(fn ($q) => $q->where('location_type', 'room')->whereNotNull('room_number'))))
            ->get();

        foreach ($others as $other) {
            $sameTeacher = (int) $other->teacher_id === (int) $class->teacher_id;
            if (! $sameTeacher && self::room($other) !== $room) {
                continue;
            }
            foreach (self::occurrences($other, $first, $last) as [$begins, $ends]) {
                foreach ($dates as [$start, $end]) {
                    if ($start->lt($ends) && $end->gt($begins)) {
                        return ['with' => $other, 'at' => $begins, 'until' => $ends, 'teacher' => $sameTeacher];
                    }
                }
            }
        }

        return null;
    }

    private static function room(TeacherSchedule $class): ?string
    {
        $room = mb_strtolower(trim((string) $class->room_number));

        return $class->location_type === 'room' && $room !== '' ? $room : null;
    }

    /** The last day of the term a date falls in; weekly classes run until then unless told otherwise. */
    public static function termEnd(Carbon $date): ?string
    {
        $day = $date->format('Y-m-d');

        return Semester::where('start_date', '<=', $day)->where('end_date', '>=', $day)->orderByDesc('is_active')->value('end_date');
    }

    /** A number that changes with every change of a class or deadline, part of the key of the kept calendars. */
    public static function version(): string
    {
        return (string) Cache::get('timetable_version', '0');
    }

    public static function changed(): void
    {
        Cache::forever('timetable_version', bin2hex(random_bytes(6)));
    }

    /** Students of these courses see the change on their next page, not after the kept copies run out. */
    public static function tell(Collection $courseIds): void
    {
        self::changed();
        $dashboards = app(DashboardAnalyticsService::class);
        foreach (Enrollment::withoutGlobalScope('faculty')->whereIn('course_id', $courseIds->filter()->unique())->distinct()->pluck('student_id') as $student) {
            $dashboards->invalidateUserCache((int) $student);
            Cache::forget("student_notif_payload_{$student}");
        }
    }
}
