<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\LearningActivity;
use App\Models\User;
use App\Models\UserGoal;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class LearningTimeService
{
    private const TRACKED_TYPES = ['lesson', 'document', 'quiz', 'assignment', 'other'];

    public function __construct(private readonly LearningActivityService $legacy)
    {
    }

    public function assertCourseAccess(User $user, ?int $courseId): void
    {
        if ($courseId === null) {
            return;
        }

        $enrolled = Enrollment::query()
            ->where('student_id', $user->id)
            ->where('course_id', $courseId)
            ->whereIn('status', ['active', 'completed'])
            ->exists();

        abort_unless($enrolled, 403, 'Course is not available to this student.');
    }

    public function analytics(User $user, array $filters): array
    {
        $range = strtolower((string) ($filters['range'] ?? $filters['period'] ?? '7d'));
        $granularity = in_array($filters['granularity'] ?? 'daily', ['daily', 'weekly', 'monthly'], true)
            ? $filters['granularity'] : 'daily';
        $courseId = isset($filters['course_id']) ? (int) $filters['course_id'] : null;
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;
        $this->assertCourseAccess($user, $courseId);

        $base = $this->legacy->getStudentLearningActivity(
            $user,
            $range,
            'daily',
            $courseId,
            $from,
            $to
        );
        $rows = $this->mergeDailyRows($user, $base['daily_records'] ?? [], $courseId);
        $totalSeconds = array_sum(array_column($rows, 'seconds'));
        $windowDays = max(1, count($rows));
        $activeRows = array_values(array_filter($rows, fn ($row) => $row['seconds'] > 0));
        $activeDays = count($activeRows);
        $sessions = array_sum(array_column($rows, 'sessions'));
        $peak = collect($activeRows)->sortByDesc('seconds')->first();

        $start = $rows
            ? Carbon::parse($rows[0]['date'], LearningActivityService::TIMEZONE)->startOfDay()
            : Carbon::now(LearningActivityService::TIMEZONE)->startOfDay();
        $end = $rows
            ? Carbon::parse($rows[array_key_last($rows)]['date'], LearningActivityService::TIMEZONE)->startOfDay()
            : $start->copy();
        $previousEnd = $start->copy()->subDay();
        $previousStart = $previousEnd->copy()->subDays($windowDays - 1);
        $previousBase = $this->legacy->getStudentLearningActivity(
            $user,
            'custom',
            'daily',
            $courseId,
            $previousStart->toDateString(),
            $previousEnd->toDateString()
        );
        $previousRows = $this->mergeDailyRows($user, $previousBase['daily_records'] ?? [], $courseId);
        $previousSeconds = array_sum(array_column($previousRows, 'seconds'));
        $previousSessions = array_sum(array_column($previousRows, 'sessions'));

        $averageSeconds = (int) round($totalSeconds / $windowDays);
        $previousAverageSeconds = (int) round($previousSeconds / $windowDays);
        $summary = $base['summary'] ?? [];
        $summary['total_seconds'] = $totalSeconds;
        $summary['total_study_time'] = $this->formatDuration($totalSeconds);
        $summary['daily_average'] = $this->formatDuration($averageSeconds);
        $summary['daily_avg_positive'] = $averageSeconds >= $previousAverageSeconds;
        $summary['daily_avg_trend'] = $this->percentTrend($averageSeconds, $previousAverageSeconds, 'vs prior period');
        $summary['daily_avg_trend_kh'] = $this->percentTrend($averageSeconds, $previousAverageSeconds, 'ធៀបនឹងរយៈពេលមុន');
        $summary['time_trend_positive'] = $totalSeconds >= $previousSeconds;
        $summary['time_trend'] = $this->percentTrend($totalSeconds, $previousSeconds, 'vs prior period');
        $summary['time_trend_kh'] = $this->percentTrend($totalSeconds, $previousSeconds, 'ធៀបនឹងរយៈពេលមុន');
        $summary['total_sessions'] = $sessions;
        $summary['study_sessions'] = $sessions;
        $summary['sessions_positive'] = $sessions >= $previousSessions;
        $summary['sessions_trend'] = $this->countTrend($sessions, $previousSessions, 'vs prior period');
        $summary['sessions_trend_kh'] = $this->countTrend($sessions, $previousSessions, 'ធៀបនឹងរយៈពេលមុន');
        $summary['active_days_count'] = $activeDays;
        $summary['window_days'] = $windowDays;
        $summary['active_days'] = "{$activeDays} / {$windowDays}";
        $summary['active_days_note'] = $this->consistencyLabel($activeDays, $windowDays, false);
        $summary['active_days_note_kh'] = $this->consistencyLabel($activeDays, $windowDays, true);
        $summary['peak_day'] = $this->formatDuration((int) ($peak['seconds'] ?? 0));
        $summary['longest_session'] = $summary['peak_day'];
        $summary['longest_session_date'] = !empty($peak['date'])
            ? Carbon::parse($peak['date'], LearningActivityService::TIMEZONE)->format('M j, Y') : '—';
        $summary['timezone'] = LearningActivityService::TIMEZONE;

        $breakdown = $this->buildBreakdown($rows);
        $base['summary'] = $summary;
        $base['daily_records'] = $rows;
        $base['trend_chart'] = $this->buildTrend($rows, $granularity);
        $base['activity_breakdown'] = $breakdown;
        $base['calendar_heatmap'] = $this->mergeHeatmap($user, $base['calendar_heatmap'] ?? [], $courseId);
        $base['course_progress'] = $this->mergeCourseTime($user, $base['course_progress'] ?? [], $courseId, $start, $end);
        $base['recent_activities'] = $this->mergeRecentActivities($user, $base['recent_activities'] ?? [], $start, $end, $courseId);
        $base['insights'] = $this->buildInsights($user, $rows, $base['course_progress']);

        return $base;
    }

    public function activities(User $user, array $filters, int $perPage = 20): array
    {
        $analytics = $this->analytics($user, $filters);
        $rangeStart = $analytics['daily_records'][0]['date'] ?? Carbon::now(LearningActivityService::TIMEZONE)->toDateString();
        $rangeEnd = $analytics['daily_records'][array_key_last($analytics['daily_records'])]['date'] ?? $rangeStart;
        $courseId = isset($filters['course_id']) ? (int) $filters['course_id'] : null;

        $paginator = LearningActivity::query()
            ->where('user_id', $user->id)
            ->whereBetween('activity_date', [$rangeStart, $rangeEnd])
            ->when($courseId, fn ($query) => $query->where('course_id', $courseId))
            ->with(['course:id,title,title_kh', 'lesson:id,title,kh_title'])
            ->orderByDesc('last_recorded_at')
            ->paginate(min(100, max(1, $perPage)));

        return [
            'items' => $paginator->getCollection()->map(fn (LearningActivity $activity) => $this->activityPayload($activity))->values(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'timezone' => LearningActivityService::TIMEZONE,
        ];
    }

    private function mergeDailyRows(User $user, array $legacyRows, ?int $courseId): array
    {
        $legacyByDate = [];
        foreach ($legacyRows as $row) {
            $legacyByDate[$row['date']] = [
                'lesson' => (int) ($row['breakdown']['lesson'] ?? 0),
                'document' => 0,
                'quiz' => (int) ($row['breakdown']['quiz'] ?? 0),
                'assignment' => 0,
                'other' => (int) ($row['breakdown']['practice'] ?? 0),
                'sessions' => (int) ($row['sessions'] ?? 0),
            ];
        }

        $tracked = $this->trackedByDate($user, $courseId, $legacyRows[0]['date'] ?? null, $legacyRows[array_key_last($legacyRows)]['date'] ?? null);
        $dates = array_unique(array_merge(array_keys($legacyByDate), array_keys($tracked)));
        sort($dates);
        $merged = [];
        foreach ($dates as $date) {
            $legacy = $legacyByDate[$date] ?? array_fill_keys(array_merge(self::TRACKED_TYPES, ['sessions']), 0);
            $new = $tracked[$date] ?? [];
            $categories = [
                'lesson' => max($legacy['lesson'] ?? 0, $new['lesson']['seconds'] ?? 0),
                'document' => (int) ($new['document']['seconds'] ?? 0),
                'quiz' => max($legacy['quiz'] ?? 0, $new['quiz']['seconds'] ?? 0),
                'assignment' => (int) ($new['assignment']['seconds'] ?? 0),
                'other' => max($legacy['other'] ?? 0, $new['other']['seconds'] ?? 0),
            ];
            $total = array_sum($categories);
            if ($total > LearningActivityService::MAX_DAILY_SECONDS) {
                $ratio = LearningActivityService::MAX_DAILY_SECONDS / $total;
                $used = 0;
                foreach ($categories as $key => $seconds) {
                    $categories[$key] = (int) floor($seconds * $ratio);
                    $used += $categories[$key];
                }
                $firstKey = array_key_first($categories);
                $categories[$firstKey] += LearningActivityService::MAX_DAILY_SECONDS - $used;
                $total = LearningActivityService::MAX_DAILY_SECONDS;
            }

            $trackedSessionCount = collect($new)->sum(fn ($item) => $item['sessions'] ?? 0);
            $sessions = max((int) ($legacy['sessions'] ?? 0), $trackedSessionCount);
            $merged[] = [
                'date' => $date,
                'seconds' => $total,
                'sessions' => $sessions,
                'breakdown' => $categories,
            ];
        }

        return $merged;
    }

    private function trackedByDate(User $user, ?int $courseId, ?string $from, ?string $to): array
    {
        if (!Schema::hasTable('learning_activities') || !$from || !$to) {
            return [];
        }

        $rows = LearningActivity::query()
            ->where('user_id', $user->id)
            ->whereBetween('activity_date', [$from, $to])
            ->when($courseId, fn ($query) => $query->where('course_id', $courseId))
            ->selectRaw('activity_date, activity_type, SUM(duration_seconds) AS seconds, COUNT(DISTINCT session_id) AS sessions')
            ->groupBy('activity_date', 'activity_type')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $date = $row->activity_date instanceof Carbon ? $row->activity_date->format('Y-m-d') : (string) $row->activity_date;
            $type = in_array($row->activity_type, self::TRACKED_TYPES, true) ? $row->activity_type : 'other';
            $map[$date][$type] = [
                'seconds' => max(0, (int) $row->seconds),
                'sessions' => max(0, (int) $row->sessions),
            ];
        }

        return $map;
    }

    private function buildBreakdown(array $rows): array
    {
        $seconds = array_fill_keys(self::TRACKED_TYPES, 0);
        foreach ($rows as $row) {
            foreach ($seconds as $key => $_) {
                $seconds[$key] += (int) ($row['breakdown'][$key] ?? 0);
            }
        }
        $labels = [
            'lesson' => ['Lesson Watching', 'មើលមេរៀន', '#8B5CF6', 'bg-purple-500', '▶'],
            'document' => ['Reading Documents', 'អានឯកសារ PDF', '#3B82F6', 'bg-blue-500', '▤'],
            'quiz' => ['Quiz Activities', 'សកម្មភាព Quiz', '#06B6D4', 'bg-cyan-500', '✓'],
            'assignment' => ['Assignments', 'កិច្ចការ', '#F59E0B', 'bg-amber-500', '▣'],
            'other' => ['Other Learning Activities', 'សកម្មភាពសិក្សាផ្សេងៗ', '#10B981', 'bg-emerald-500', '•'],
        ];
        $total = array_sum($seconds);
        $items = [];
        $usedPercent = 0;
        foreach ($labels as $key => [$name, $nameKh, $color, $class, $code]) {
            $percentage = $total > 0 ? (int) round(($seconds[$key] / $total) * 100) : 0;
            if ($key === 'other' && $total > 0) {
                $percentage = max(0, 100 - $usedPercent);
            } else {
                $usedPercent += $percentage;
            }
            $items[] = [
                'id' => count($items) + 1,
                'key' => $key,
                'name' => $name,
                'name_kh' => $nameKh,
                'seconds' => $seconds[$key],
                'percentage' => $percentage,
                'duration' => $this->formatDuration($seconds[$key]),
                'color' => $color,
                'bg_class' => $class,
                'code' => $code,
            ];
        }

        return $items;
    }

    private function buildTrend(array $rows, string $granularity): array
    {
        $buckets = [];
        foreach ($rows as $row) {
            $date = Carbon::parse($row['date'], LearningActivityService::TIMEZONE);
            $key = match ($granularity) {
                'weekly' => $date->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
                'monthly' => $date->copy()->startOfMonth()->toDateString(),
                default => $date->toDateString(),
            };
            if (!isset($buckets[$key])) {
                $buckets[$key] = ['date' => $key, 'seconds' => 0];
            }
            $buckets[$key]['seconds'] += $row['seconds'];
        }

        $points = [];
        foreach ($buckets as $bucket) {
            $date = Carbon::parse($bucket['date'], LearningActivityService::TIMEZONE);
            $points[] = [
                'date' => $date->format('M j'),
                'label' => match ($granularity) {
                    'weekly' => $date->format('M j'),
                    'monthly' => $date->format('M Y'),
                    default => $date->format('M j'),
                },
                'hours' => round($bucket['seconds'] / 3600, 2),
                'seconds' => $bucket['seconds'],
                'duration' => $this->formatDuration($bucket['seconds']),
            ];
        }

        $peak = collect($points)->sortByDesc('seconds')->first();
        $maxHours = collect($points)->max('hours') ?? 0;

        return [
            'granularity' => $granularity,
            'max_hours' => $maxHours > 0 ? max(2, ceil($maxHours * 1.2)) : 4,
            'peak_point' => $peak ? array_merge($peak, ['index' => array_search($peak, $points, true)]) : null,
            'points' => $points,
        ];
    }

    private function mergeHeatmap(User $user, array $calendar, ?int $courseId): array
    {
        $weeks = $calendar['weeks'] ?? [];
        $first = $weeks[0]['cells'][0]['iso_date'] ?? null;
        $lastWeek = $weeks[array_key_last($weeks)] ?? null;
        $last = $lastWeek['cells'][array_key_last($lastWeek['cells'] ?? [])]['iso_date'] ?? null;
        if (!$first || !$last) {
            return $calendar;
        }

        $legacyByDate = [];
        foreach ($weeks as $week) {
            foreach ($week['cells'] ?? [] as $cell) {
                $legacyByDate[$cell['iso_date']] = (int) round(((float) ($cell['hours'] ?? 0)) * 3600);
            }
        }
        $tracked = $this->trackedByDate($user, $courseId, $first, $last);
        foreach ($weeks as &$week) {
            foreach ($week['cells'] as &$cell) {
                $date = $cell['iso_date'];
                $day = $tracked[$date] ?? [];
                $lessonQuizOther = ($day['lesson']['seconds'] ?? 0) + ($day['quiz']['seconds'] ?? 0) + ($day['other']['seconds'] ?? 0);
                $newAdditive = ($day['document']['seconds'] ?? 0) + ($day['assignment']['seconds'] ?? 0);
                $seconds = max($legacyByDate[$date] ?? 0, $lessonQuizOther) + $newAdditive;
                $cell['hours'] = round($seconds / 3600, 2);
                $cell['duration'] = $this->formatDuration($seconds);
                $cell['level'] = match (true) {
                    $seconds <= 0 => 0,
                    $seconds < 3600 => 1,
                    $seconds < 10800 => 2,
                    $seconds < 18000 => 3,
                    default => 4,
                };
                $cell['sessions'] = max((int) ($cell['sessions'] ?? 0), collect($day)->sum(fn ($item) => $item['sessions'] ?? 0));
            }
            unset($cell);
        }
        unset($week);
        $calendar['weeks'] = $weeks;

        return $calendar;
    }

    private function mergeCourseTime(User $user, array $courses, ?int $courseId, Carbon $from, Carbon $to): array
    {
        if (!Schema::hasTable('learning_activities')) {
            return $courses;
        }
        $tracked = LearningActivity::query()
            ->where('user_id', $user->id)
            ->whereBetween('activity_date', [$from->toDateString(), $to->toDateString()])
            ->when($courseId, fn ($query) => $query->where('course_id', $courseId))
            ->selectRaw('course_id, activity_type, SUM(duration_seconds) AS seconds')
            ->groupBy('course_id', 'activity_type')
            ->get()
            ->groupBy('course_id');

        foreach ($courses as &$course) {
            $trackedRows = $tracked->get($course['course_id'], collect());
            if ($trackedRows->isEmpty()) {
                continue;
            }
            $byType = $trackedRows->keyBy('activity_type');
            $lessonQuizOther = (int) ($byType->get('lesson')?->seconds ?? 0)
                + (int) ($byType->get('quiz')?->seconds ?? 0)
                + (int) ($byType->get('other')?->seconds ?? 0);
            $newAdditive = (int) ($byType->get('document')?->seconds ?? 0)
                + (int) ($byType->get('assignment')?->seconds ?? 0);
            $course['learning_seconds'] = max((int) $course['learning_seconds'], $lessonQuizOther) + $newAdditive;
            $course['learning_time'] = $this->formatDuration($course['learning_seconds']);
            $course['all_time_seconds'] = max((int) $course['all_time_seconds'], $lessonQuizOther) + $newAdditive;
            $course['all_time_formatted'] = $this->formatDuration($course['all_time_seconds']);
        }
        unset($course);

        return $courses;
    }

    private function mergeRecentActivities(User $user, array $legacy, Carbon $from, Carbon $to, ?int $courseId): array
    {
        if (!Schema::hasTable('learning_activities')) {
            return $legacy;
        }
        $tracked = LearningActivity::query()
            ->where('user_id', $user->id)
            ->whereBetween('activity_date', [$from->toDateString(), $to->toDateString()])
            ->when($courseId, fn ($query) => $query->where('course_id', $courseId))
            ->with(['course:id,title,title_kh', 'lesson:id,title,kh_title'])
            ->orderByDesc('last_recorded_at')
            ->limit(20)
            ->get()
            ->map(fn (LearningActivity $activity) => $this->activityPayload($activity))
            ->all();
        $items = array_merge($legacy, $tracked);
        usort($items, fn ($a, $b) => ($b['timestamp'] ?? 0) <=> ($a['timestamp'] ?? 0));

        return array_slice($items, 0, 10);
    }

    private function activityPayload(LearningActivity $activity): array
    {
        $typeMap = [
            'lesson' => ['Lesson', 'មេរៀន'],
            'document' => ['Document', 'ឯកសារ'],
            'quiz' => ['Quiz', 'តេស្ត'],
            'assignment' => ['Assignment', 'កិច្ចការ'],
            'other' => ['Other', 'ផ្សេងៗ'],
        ];
        [$type, $typeKh] = $typeMap[$activity->activity_type] ?? $typeMap['other'];
        $course = $activity->course?->title ?? 'Learning activity';
        $lesson = $activity->lesson?->title;
        $timestamp = $activity->last_recorded_at?->timezone(LearningActivityService::TIMEZONE);
        $title = $lesson ?: match ($activity->activity_type) {
            'document' => 'Reading document',
            'quiz' => 'Quiz activity',
            'assignment' => 'Assignment activity',
            default => 'Learning activity',
        };

        return [
            'id' => 'tracked_' . $activity->id,
            'timestamp' => $timestamp?->getTimestamp() ?? 0,
            'course_id' => $activity->course_id,
            'title' => $title,
            'title_kh' => $activity->lesson?->kh_title ?: $title,
            'description' => $type . ' learning session',
            'description_kh' => 'សកម្មភាពសិក្សា' . ' ' . $typeKh,
            'course' => $course,
            'course_kh' => $activity->course?->title_kh ?: $course,
            'type' => $type,
            'duration' => $this->formatDuration((int) $activity->duration_seconds),
            'time' => $timestamp?->format('M j, g:i A') ?? '—',
            'time_kh' => $timestamp?->format('M j, g:i A') ?? '—',
            'progress' => 0,
            'icon' => '',
            'icon_bg' => 'from-indigo-500 to-violet-600',
            'progress_color' => 'bg-indigo-500',
            'href' => $activity->course_id ? "/student/my-courses/{$activity->course_id}/continue" : '/student/progress/learning-time',
        ];
    }

    private function buildInsights(User $user, array $rows, array $courses): array
    {
        $peak = collect($rows)->filter(fn ($row) => $row['seconds'] > 0)->sortByDesc('seconds')->first();
        $goalHours = null;
        if (Schema::hasTable('user_goals')) {
            $goalHours = UserGoal::query()->where('user_id', $user->id)->value('weekly_hours');
        }
        $activeDays = count(array_filter($rows, fn ($row) => $row['seconds'] > 0));
        $consistency = count($rows) > 0 ? (int) round(($activeDays / count($rows)) * 100) : 0;
        $attention = array_values(array_filter($courses, function ($course) {
            if (($course['status'] ?? '') !== 'in_progress' || empty($course['last_accessed_ts'])) {
                return false;
            }
            return $course['last_accessed_ts'] < now()->subDays(14)->timestamp;
        }));

        return [
            'most_active_day' => $peak
                ? Carbon::parse($peak['date'], LearningActivityService::TIMEZONE)->format('l, M j') : null,
            'most_active_day_seconds' => (int) ($peak['seconds'] ?? 0),
            'average_seconds_per_day' => count($rows) > 0
                ? (int) round(array_sum(array_column($rows, 'seconds')) / count($rows)) : 0,
            'weekly_goal_hours' => $goalHours !== null ? (int) $goalHours : null,
            'weekly_goal_progress_percent' => $goalHours ? min(100, (int) round((array_sum(array_column($rows, 'seconds')) / ($goalHours * 3600)) * 100)) : null,
            'consistency_percent' => $consistency,
            'active_days' => $activeDays,
            'window_days' => count($rows),
            'courses_requiring_attention' => array_map(fn ($course) => [
                'course_id' => $course['course_id'],
                'title' => $course['title'],
                'title_kh' => $course['title_kh'] ?? $course['title'],
                'last_accessed' => $course['last_accessed'] ?? '—',
                'href' => $course['href'],
            ], $attention),
        ];
    }

    private function percentTrend(int $current, int $previous, string $suffix): string
    {
        if ($previous === 0) {
            return $current === 0 ? "0% {$suffix}" : ($suffix === 'vs prior period' ? 'New activity' : 'មានសកម្មភាពថ្មី');
        }
        $change = (int) round((($current - $previous) / $previous) * 100);
        return ($change > 0 ? '+' : '') . $change . "% {$suffix}";
    }

    private function countTrend(int $current, int $previous, string $suffix): string
    {
        $change = $current - $previous;
        return ($change > 0 ? '+' : '') . $change . " {$suffix}";
    }

    private function consistencyLabel(int $activeDays, int $days, bool $khmer): string
    {
        if ($activeDays === 0) {
            return $khmer ? 'មិនទាន់មានសកម្មភាព' : 'No activity yet';
        }
        if ($activeDays >= $days) {
            return $khmer ? 'ល្អឥតខ្ចោះ!' : 'Perfect!';
        }
        if ($activeDays >= ceil($days / 2)) {
            return $khmer ? 'ទៀងទាត់ល្អ!' : 'Consistent!';
        }
        return $khmer ? 'កំពុងបង្កើតទម្លាប់' : 'Building habit';
    }

    private function formatDuration(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        return "{$hours}h " . str_pad((string) $minutes, 2, '0', STR_PAD_LEFT) . 'm';
    }
}
